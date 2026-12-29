<?php

namespace App\Model;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Psr\Log\LoggerInterface;
use App\Entity\User;
use App\Entity\Pack;
use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\Paginator;
use App\Entity\Faction;
use App\Entity\Card;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * The job of this class is to find and return decklists
 * @author alsciende
 * @property integer $maxcount Number of found rows for last request
 *
 */
// a new instance per use, as in the 3.4 config (shared: false)
#[\Symfony\Component\DependencyInjection\Attribute\Autoconfigure(shared: false)]
class DecklistManager
{
	protected $doctrine;
	protected $request_stack;
	protected $router;
	protected $logger;

	protected $faction;
	protected $page = 1;
	protected $start = 0;
	protected $limit = 30;
	protected $maxcount = 0;
	// votes / (days + 7)^1.8: decks without votes score 0, and decks older than a couple of months fade out.
	// POWER's base can't be arithmetic in DQL, so shift dateCreation back 7 days instead of adding 7.
	protected $popularityString = "d.nbVotes / POWER(DATE_DIFF(CURRENT_TIMESTAMP(), DATE_SUB(d.dateCreation, 7, 'day')), 1.8)";
	// The front page spotlight: votes, halved for every year of age, and times 5 in the first year. Newer decks can
	// pass a very popular old one, but a new deck needs more than a vote or two to beat the well liked ones.
	// The 2 is quoted because POWER's base can't be a number in DQL.
	protected $spotlightString = "d.nbVotes * CASE WHEN DATE_DIFF(CURRENT_TIMESTAMP(), d.dateCreation) < 365 THEN 5 ELSE 1 END / POWER('2', (DATE_DIFF(CURRENT_TIMESTAMP(), d.dateCreation) / 365))";

	public function __construct(EntityManagerInterface $doctrine, RequestStack $request_stack, RouterInterface $router, LoggerInterface $logger)
	{
		$this->doctrine = $doctrine;
		$this->request_stack = $request_stack;
		$this->router = $router;
		$this->logger = $logger;
	}

	public function setFaction(?Faction $faction = null)
	{
		$this->faction = $faction;
	}

	public function setLimit($limit)
	{
		$this->limit = $limit;
	}

	public function setPage($page)
	{
		$this->page = max($page, 1);
		$this->start = ($this->page - 1) * $this->limit;
	}

	public function getMaxCount()
	{
		return $this->maxcount;
	}

	/**
	 * creates the basic query builder and initializes it
	 */
	private function getQueryBuilder()
	{
		$qb = $this->doctrine->createQueryBuilder();
		$qb->select('d');
		$qb->from('App\Entity\Decklist', 'd');
		if($this->faction) {
			$qb->join('d.character', 'c');
			$qb->where('c.faction = :faction');
			$qb->setParameter('faction', $this->faction);
		}
		$qb->setFirstResult($this->start);
		$qb->setMaxResults($this->limit);
		$qb->andWhere('d.nextDeck IS NULL');
		return $qb;
	}

	/**
	 * creates the paginator around the query
	 * @param Query $query
	 */
	private function getPaginator(Query $query, $withCount = true)
	{
		$paginator = new Paginator($query, $fetchJoinCollection = FALSE);
		if ($withCount) {
			$this->maxcount = $paginator->count();
		}
		return $paginator;
	}

	public function getEmptyList()
	{
		$this->maxcount = 0;
		return new ArrayCollection([]);
	}

	public function findDecklistsByPopularity($withCount = true)
	{
		$qb = $this->getQueryBuilder();
		$qb->addSelect($this->popularityString.' AS HIDDEN popularity');
		$qb->orderBy('popularity', 'DESC');
		$qb->addOrderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery(), $withCount);
	}

	public function findDecklistsByInvestigator(Card $character, $ignoreEmptyDescriptions = FALSE)
	{
		$relatedCards = [$character->getCode()];

		if ($character->getDuplicates()) {
			foreach ($character->getDuplicates() as $duplicate) {
				$relatedCards[] = $duplicate->getCode();
			}
		}
		if ($character->getDuplicateOf()) {
			$relatedCards[] = $character->getDuplicateOf()->getCode();
		}
		if ($character->getAlternates()) {
			foreach ($character->getAlternates() as $alternate) {
				$relatedCards[] = $alternate->getCode();
			}
		}
		if ($character->getAlternateOf()) {
			$relatedCards[] = $character->getAlternateOf()->getCode();
		}

		$qb = $this->getQueryBuilder();
		$qb->addSelect($this->spotlightString.' AS HIDDEN spotlight');
		$qb->innerJoin('d.character', 'investigator');
		$qb->andWhere('investigator.code IN (:investigator)');
		$qb->setParameter('investigator', $relatedCards);
		if ($ignoreEmptyDescriptions){
			$qb->andWhere('LENGTH(d.descriptionHtml) > 199');
		}
		$qb->orderBy('spotlight', 'DESC');
		$qb->addOrderBy('d.dateCreation', 'DESC');

		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsByAge($ignoreEmptyDescriptions = FALSE, $withCount = true)
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere('LENGTH(d.descriptionMd) > 40');
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery(), $withCount);
	}

	public function findDecklistsByFavorite(User $user)
	{
		$qb = $this->getQueryBuilder();
		$qb->leftJoin('d.favorites', 'u');
		$qb->andWhere('u = :user');
		$qb->setParameter('user', $user);
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsByAuthor(User $user)
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere('d.user = :user');
		$qb->setParameter('user', $user);
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInHallOfFame()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere('d.nbVotes > 10');
		$qb->orderBy('d.nbVotes', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInHotTopic()
	{
		$qb = $this->getQueryBuilder();
		$qb->addSelect('(SELECT count(co) FROM App\Entity\Comment co WHERE co.decklist=d AND DATE_DIFF(CURRENT_TIMESTAMP(), co.dateCreation)<1) AS HIDDEN nbRecentComments');
		$qb->orderBy('nbRecentComments', 'DESC');
		$qb->orderBy('d.nbComments', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInTournaments()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere('d.tournament is not null');
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInSolo()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere("d.tags like '%solo%'");
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInMultiplayer()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere("d.tags like '%multiplayer%'");
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInBeginner()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere("d.tags like '%beginner%'");
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsInTheme()
	{
		$qb = $this->getQueryBuilder();
		$qb->andWhere("d.tags like '%theme%'");
		$qb->orderBy('d.dateCreation', 'DESC');
		return $this->getPaginator($qb->getQuery());
	}

	public function findDecklistsWithComplexSearch($user = false)
	{
		$request = $this->request_stack->getCurrentRequest();

		$cards_code = ($request->query->all()['cards'] ?? null);
		if(!is_array($cards_code)) {
			$cards_code = [];
		}

		$faction_code = \App\Util\LegacyFilter::sanitizeString($request->query->get('faction'));
		if($faction_code) {
			$faction = $this->doctrine->getRepository(\App\Entity\Faction::class)->findOneBy(['code' => $faction_code]);
		}

		$investigator = false;
		$investigator_code = \App\Util\LegacyFilter::sanitizeString($request->query->get('investigator'));
		if($investigator_code) {
			$investigator = $this->doctrine->getRepository(\App\Entity\Card::class)->findOneBy(['code' => $investigator_code]);
		}

		$author_name = \App\Util\LegacyFilter::sanitizeString($request->query->get('author'));

		$decklist_name = \App\Util\LegacyFilter::sanitizeString($request->query->get('name'));

		$sort = $request->query->get('sort');

		$packs = ($request->query->all()['packs'] ?? null);

		$collection = \App\Util\LegacyFilter::sanitizeString($request->query->get('collection'));
		if (!$packs && $collection && $user) {
			// figure out users collection and assign the packs here!
			$owned_packs = $user->getOwnedPacks();
			if ($owned_packs) {
				$packs = explode(',', $owned_packs);
			}
		}

		$qb = $this->getQueryBuilder();
		$joinTables = [];

		if($investigator) {
			$duplicates = [];
			if ($investigator->getDuplicates()) {
				foreach ($investigator->getDuplicates() as $duplicate) {
					$duplicates[] = $duplicate->getCode();
				}
			}
			if ($investigator->getDuplicateOf()) {
				$duplicates[] = $investigator->getDuplicateOf()->getCode();
			}
			if ($investigator->getAlternates()) {
				foreach ($investigator->getAlternates() as $duplicate) {
					$duplicates[] = $duplicate->getCode();
				}
			}
			if ($investigator->getAlternateOf()) {
				$duplicates[] = $investigator->getAlternateOf()->getCode();
			}
			$qb->innerJoin('d.character', "investigator");
			if ($duplicates && count($duplicates) > 0) {
				$qb->andWhere("investigator.code IN (:investigator)");
				$qb->setParameter("investigator", array_merge([$investigator->getCode()], $duplicates));
			} else {
				$qb->andWhere("investigator.code = :investigator");
				$qb->setParameter("investigator", $investigator->getCode());
			}
		}

		$tag = \App\Util\LegacyFilter::sanitizeString($request->query->get('tag'));
		if($tag) {
			switch($tag) {
				case "multiplayer":
					$qb->andWhere("d.tags like '%multiplayer%'");
					break;
				case "theme":
					$qb->andWhere("d.tags like '%theme%'");
					break;
				case "beginner":
					$qb->andWhere("d.tags like '%beginner%'");
					break;
				case "solo":
					$qb->andWhere("d.tags like '%solo%'");
					break;
			}
		}

		$category = \App\Util\LegacyFilter::sanitizeString($request->query->get('category'));
		if($category) {
			switch($category) {
				case "favorites":
					$qb->leftJoin('d.favorites', 'u');
					$qb->andWhere('u = :user');
					$qb->setParameter('user', $user);
					$qb->orderBy('d.dateCreation', 'DESC');
					break;
				case "mine":
					if ($user) {
						$qb->andWhere('d.user = :user');
						$qb->setParameter('user', $user);
						$qb->orderBy('d.dateCreation', 'DESC');
					} else {
						$qb->andWhere('true = false');
					}
					break;
			}
		}

		if(!empty($faction)) {
			$qb->join('d.character', 'a');
			$qb->andWhere('a.faction = :faction');
			//$qb->andWhere('d.faction = :faction');
			$qb->setParameter('faction', $faction);
		}
		if(!empty($author_name)) {
			$qb->innerJoin('d.user', 'u');
			$joinTables[] = 'd.user';
			$qb->andWhere('u.username = :username');
			$qb->setParameter('username', $author_name);
		}
		if(! empty($decklist_name)) {
			$qb->andWhere('d.name like :deckname');
			$qb->setParameter('deckname', "%$decklist_name%");
		}
		if(!empty($cards_code) || !empty($packs)) {
			if (!empty($cards_code) ) {
				// The packs of the cards searched for are allowed too, but only when there
				// is a pack filter: without one, they must not become the filter.
				$hasPackFilter = !empty($packs);
				// not the keys from the URL: $i ends up in the query
				foreach (array_values($cards_code) as $i => $card_code) {
					/* @var $card \App\Entity\Card */
					$card = $this->doctrine->getRepository(\App\Entity\Card::class)->findOneBy(array('code' => $card_code));
					if (!$card) {
						// no such card, so no decklist has it
						$qb->andWhere('1 = 0');
						continue;
					}
					if ($card->getType()->getCode() == "investigator"){
						$qb->innerJoin('d.character', "s$i");
						$qb->andWhere("s$i.code = :card$i");
						$qb->andWhere("s$i.hidden = false");
						$qb->setParameter("card$i", $card_code);
					} else {
						$qb->innerJoin('d.slots', "s$i");
						$qb->andWhere("s$i.card = :card$i");
						$qb->innerJoin("s$i.card", "sc$i");
						$qb->andWhere("sc$i.hidden = false");
						$qb->setParameter("card$i", $card);
					}
					if ($hasPackFilter) {
						$packs[] = $card->getPack()->getId();
					}
				}
			}
			if (!empty($packs)) {
				$sub = $this->doctrine->createQueryBuilder();
				$sub->select("c");
				$sub->from("App\Entity\Card","c");
				$sub->innerJoin('App\Entity\Decklistslot', 's', 'WITH', 's.card = c');
				$sub->where('c.hidden = false');
				$sub->andWhere('s.decklist = d');
				// if a second core set is included ignore check for card quantity
				if (in_array("1-2", $packs)){
					$sub->andWhere($sub->expr()->notIn('c.pack', $packs));
				} else {
					$sub->andWhere($sub->expr()->orX(
						$sub->expr()->notIn('c.pack', $packs),
						$sub->expr()->gt('s.quantity', 'c.quantity')
					));
				}
				//$sub->where('s.quantity >= c.quantity');
				//$qb->expr()->or()
				//$sub->andWhere($sub->expr()->notIn('c.pack', $packs));

				$qb->andWhere($qb->expr()->not($qb->expr()->exists($sub->getDQL())));
			}
		}

		switch($sort) {
			case 'date':
				$qb->orderBy('d.dateCreation', 'DESC');
				break;
			case 'likes':
				$qb->orderBy('d.nbVotes', 'DESC');
				break;
			case 'reputation':
				if(!in_array('d.user', $joinTables)) {
					$qb->innerJoin('d.user', 'u');
				}
				$qb->addSelect('u.reputation AS HIDDEN reputation');
				$qb->orderBy('reputation', 'DESC');
				break;
			case 'popularity':
			default:
				$qb->addSelect($this->popularityString.' AS HIDDEN popularity');
				$qb->orderBy('popularity', 'DESC');
				$qb->addOrderBy('d.dateCreation', 'DESC');
				break;
		}

		return $this->getPaginator($qb->getQuery());
	}

	public function getNumberOfPages()
	{
		return intval(ceil($this->maxcount / $this->limit));
	}

	public function getAllPages()
	{
		$request = $this->request_stack->getCurrentRequest();
		$route = $request->get('_route');
		$route_params = $request->get('_route_params');
		$query = $request->query->all();

		$params = $query + $route_params;

		$number_of_pages = $this->getNumberOfPages();
		$pages = [];
		for ($page = 1; $page <= $number_of_pages; $page ++) {
			$pages[] = array(
				"numero" => $page,
				"url" => $this->router->generate($route, ["page" => $page] + $params),
				"current" => $page == $this->page
			);
		}
		return $pages;
	}

	public function getClosePages()
	{
		$allPages = $this->getAllPages();
		$numero_courant = $this->page - 1;
		$pages = [];
		foreach($allPages as $numero => $page) {
			if($numero === 0
					|| $numero === count($allPages) - 1
					|| abs($numero - $numero_courant) <= 2)
			{
				$pages[] = $page;
			}
		}
		return $pages;
	}

	public function getPreviousUrl()
	{
		if($this->page === 1) return null;

		$request = $this->request_stack->getCurrentRequest();
		$route = $request->get('_route');
		$routeParams = $request->get('_route_params');
		$params = $request->query->all();
		$previous_page = max(1, $this->page - 1);

		return $this->router->generate($route, [ "page" => $previous_page ] + $routeParams + $params);
	}

	public function getNextUrl()
	{
		if($this->page === $this->getNumberOfPages()) return null;

		$request = $this->request_stack->getCurrentRequest();
		$route = $request->get('_route');
		$routeParams = $request->get('_route_params');
		$params = $request->query->all();
		$next_page = min($this->getNumberOfPages(), $this->page + 1);

		return $this->router->generate($route, [ "page" => $next_page ] + $routeParams + $params);
	}

}
