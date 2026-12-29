<?php

namespace App\Controller;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\Decklist;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\Common\Collections\Criteria;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ApiController extends BaseController
{

	/**
	 * All the Packs
	 *
	 * Get the description of all the packs as an array of JSON objects.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Pack')]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listPacksAction(Request $request)
	{
		$locale = $request->getLocale();

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array(
            'Access-Control-Allow-Origin' => '*',
            'Content-Language' => $locale
        ));

		$jsonp = $request->query->get('jsonp');

		$em = $this->getDoctrine()->getManager();
		// Same query (and so the same order) as before. Loading all cycles in one go
		// fills in $pack->getCycle() without one query per pack.
		$list_packs = $em->getRepository(\App\Entity\Pack::class)->findAll();
		$em->getRepository(\App\Entity\Cycle::class)->findAll();

		// check the last-modified-since header

		$lastModified = NULL;
		/* @var $pack \App\Entity\Pack */
		foreach($list_packs as $pack) {
			if(!$lastModified || $lastModified < $pack->getDateUpdate()) {
				$lastModified = $pack->getDateUpdate();
			}
		}
		$response->setLastModified($lastModified);
		if ($response->isNotModified($request)) {
			return $response;
		}

		// build the response

		// Cards per pack in one COUNT query, instead of loading every card of every
		// pack (~6000 entities) just to count them.
		$card_counts = array();
		foreach ($em->createQuery('SELECT IDENTITY(c.pack) AS pack_id, COUNT(c.id) AS n FROM App\Entity\Card c GROUP BY c.pack')->getArrayResult() as $row) {
			$card_counts[$row['pack_id']] = (int) $row['n'];
		}

		$packs = array();
		/* @var $pack \App\Entity\Pack */
		foreach($list_packs as $pack) {
			$real = $card_counts[$pack->getId()] ?? 0;
			$max = $pack->getSize();
			$packs[] = array(
					"name" => $pack->getName(),
					"code" => $pack->getCode(),
					"position" => $pack->getPosition(),
					"cycle_position" => $pack->getCycle()->getPosition(),
					"available" => $pack->getDateRelease() ? $pack->getDateRelease()->format('Y-m-d') : '',
					"reprint_packs" => $pack->getReprintPacks(),
					"reprint_type" => $pack->getReprintType(),
					"replaced" => $pack->getReplaced(),
					"chapter" => $pack->getChapter(),
					"known" => intval($real),
					"total" => $max,
					"url" => $this->get('router')->generate('cards_list', array('pack_code' => $pack->getCode()), UrlGeneratorInterface::ABSOLUTE_URL),
					"id" => $pack->getId()
			);
		}

		$content = json_encode($packs);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);
		return $response;
	}

	/**
	 * One Card
	 *
	 * Get the description of a card as a JSON object.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Card')]
	#[OA\Parameter(name: 'card_code', in: 'path', required: true, description: 'The code of the card to get, e.g. \'01001\'', schema: new OA\Schema(type: 'string'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function getCardAction($card_code, Request $request)
	{
		$locale = $request->getLocale();

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array(
			'Access-Control-Allow-Origin' => '*',
			'Content-Language' => $locale
		));
		$jsonp = $request->query->get('jsonp');

		//$card = $this->getDoctrine()->getRepository(\App\Entity\Card::class)->findOneBy(array("code" => $card_code));
		$card = $this->getDoctrine()->getRepository(\App\Entity\Card::class)->findByCode($card_code);
		if (!$card) {
			throw $this->createNotFoundException('No card with code '.$card_code);
		}

		// check the last-modified-since header

		$lastModified = NULL;
		/* @var $card \App\Entity\Card */
		if(!$lastModified || $lastModified < $card->getDateUpdate()) {
			$lastModified = $card->getDateUpdate();
		}
		$response->setLastModified($lastModified);
		if ($response->isNotModified($request)) {
			return $response;
		}

		/* @var $card \App\Entity\Card */
		$card = $this->get('cards_data')->getCardInfo($card, true, "en");

		$content = json_encode($card);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);
		return $response;

	}



	/**
	 * One Faq Entry
	 *
	 * Get the faq entry for a given card
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Faq')]
	#[OA\Parameter(name: 'card_code', in: 'path', required: true, description: 'The code of the card to get the faq for, e.g. \'01001\'', schema: new OA\Schema(type: 'string'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function getFaqAction($card_code, Request $request)
	{

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		$jsonp = $request->query->get('jsonp');

		$card = $this->getDoctrine()->getRepository(\App\Entity\Card::class)->findOneBy(array("code" => $card_code));
		if (!$card) {
			throw $this->createNotFoundException('No card with code '.$card_code);
		}
		$faqs = $this->get('cards_data')->get_faqs($card);
		// check the last-modified-since header

		$lastModified = NULL;
		/* @var $card \App\Entity\Card */
		if(!$lastModified || $lastModified < $card->getDateUpdate()) {
			$lastModified = $card->getDateUpdate();
		}
		$response->setLastModified($lastModified);
		if ($response->isNotModified($request)) {
			return $response;
		}

		$content = json_encode($faqs);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);
		return $response;

	}


	/**
	 * All the Factions
	 *
	 * Get the description of all the factions as an array of JSON objects.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Faction')]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listFactionsAction(Request $request)
	{
		$locale = $request->getLocale();

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array(
            'Access-Control-Allow-Origin' => '*',
            'Content-Language' => $locale
        ));

		$jsonp = $request->query->get('jsonp');

		$list_factions = $this->getDoctrine()->getRepository(\App\Entity\Faction::class)->findAll();

		// check the last-modified-since header

		$lastModified = NULL;

		$response->setLastModified($lastModified);
		if ($response->isNotModified($request)) {
			return $response;
		}

		// build the response

		$factions = array();
		/* @var $card \App\Entity\Card */
		foreach($list_factions as $faction) {
			$factions[] = $faction->serialize();
		}

		$content = json_encode($factions);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);
		return $response;

	}

	/**
	 * All the Taboo Data
	 *
	 * Get the cards for all Taboo lists
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Taboo')]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listTaboosAction(Request $request)
	{
		$locale = $request->getLocale();

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array(
        'Access-Control-Allow-Origin' => '*',
        'Content-Language' => $locale
    ));

		$jsonp = $request->query->get('jsonp');

		$list_taboos = $this->getDoctrine()->getRepository(\App\Entity\Taboo::class)->findBy([], ['id' => 'DESC']);

		// check the last-modified-since header

		$lastModified = NULL;
		/* @var $card \App\Entity\Card */
		foreach($list_taboos as $taboo) {
			if(!$lastModified || $lastModified < $taboo->getDateUpdate()) {
				$lastModified = $taboo->getDateUpdate();
			}
		}
		$response->setLastModified($lastModified);
		if ($response->isNotModified($request)) {
			return $response;
		}

		$content = json_encode($list_taboos);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);
		return $response;

	}


	/**
	 * Returns all the cards. Defaults to player cards only. Set the encounter parameter to 1 if you want encounter cards included.
	 *
	 * Get the description of all the cards as an array of JSON objects.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Card')]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Parameter(name: 'encounter', in: 'query', required: false, description: 'Set this to 1 to also get encounter cards', schema: new OA\Schema(type: 'integer'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listCardsAction(Request $request)
	{
		// ini_set('zlib.output_compression', 1);
		$locale = $request->getLocale();

		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array(
            'Access-Control-Allow-Origin' => '*',
            'Content-Language' => $locale
        ));

		$jsonp = $request->query->get('jsonp');
		$include_encounter = $request->query->get('encounter');

		if ($include_encounter){
			$file = "cards-all-";
		}else {
			$file = "cards-player-";
		}
		$file .= $locale.".json";

		$webdir = $this->getParameter('app.public_dir');
		$file = $webdir."/".$file;

		// Unique cache keys for this specific JSON file
		$mtime_cache_key = 'arkham_file_mtime_' . md5($file);
		$content_cache_key = 'arkham_file_content_' . md5($file);

		$last_modified_timestamp = apcu_fetch($mtime_cache_key);

		if ($last_modified_timestamp === false) {
			if (file_exists($file)) {
				$last_modified_timestamp = filemtime($file);
				// Cache the timestamp in RAM for 60 seconds
				apcu_store($mtime_cache_key, $last_modified_timestamp, 60);
			} else {
				throw $this->createNotFoundException('Data file not found.');
			}
		}

		$date = new \DateTime();
		$lastModified = $date->setTimestamp($last_modified_timestamp);
		$response->setLastModified($lastModified);

		if ($response->isNotModified($request)) {
			// Exits immediately! 0ms execution time, 0 disk operations, 0% CPU.
			return $response;
		}

		$content = apcu_fetch($content_cache_key);

		if ($content === false) {
			$content = file_get_contents($file);
			// Cache the full file content string in RAM for 60 seconds
			apcu_store($content_cache_key, $content, 60);
		}

		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);

		// Check if the client browser supports GZIP compression
		if (strpos($request->headers->get('Accept-Encoding'), 'gzip') !== false && !headers_sent()) {
				// Compress the string output
				$compressedContent = gzencode($response->getContent(), 9);
				$response->setContent($compressedContent);

				// Explicitly set the headers so the client knows it is GZIP encoded
				$response->headers->set('Content-Encoding', 'gzip');
				$response->headers->set('Content-Length', strlen($compressedContent));
		}

		return $response;

	}


	/**
	 * All the Cards from One Pack
	 *
	 * Get the description of all the card from a pack, as an array of JSON objects.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Card')]
	#[OA\Parameter(name: 'pack_code', in: 'path', required: true, description: 'The code of the pack to get the cards from, e.g. \'Core\'', schema: new OA\Schema(type: 'string'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listCardsByPackAction($pack_code, Request $request)
	{
		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		$jsonp = $request->query->get('jsonp');

		$format = $request->getRequestFormat();
		if($format !== 'json') {
			$response->setContent($request->getRequestFormat() . ' format not supported. Only json is supported.');
			return $response;
		}

		$pack = $this->getDoctrine()->getRepository(\App\Entity\Pack::class)->findOneBy(array('code' => $pack_code));
		if(!$pack) die();

		$conditions = $this->get('cards_data')->syntax("e:$pack_code");
		$this->get('cards_data')->validateConditions($conditions);
		$query = $this->get('cards_data')->buildQueryFromConditions($conditions);

		$cards = array();
		$last_modified = null;
		if($query && $rows = $this->get('cards_data')->get_search_rows($conditions, "set", false, true))
		{
			for($rowindex = 0; $rowindex < count($rows); $rowindex++) {
				if(empty($last_modified) || $last_modified < $rows[$rowindex]->getDateUpdate()) $last_modified = $rows[$rowindex]->getDateUpdate();
			}
			$response->setLastModified($last_modified);
			if ($response->isNotModified($request)) {
				return $response;
			}
			for($rowindex = 0; $rowindex < count($rows); $rowindex++) {
				$card = $this->get('cards_data')->getCardInfo($rows[$rowindex], true, "en");
				$cards[] = $card;
			}
		}

		$content = json_encode($cards);
		if(isset($jsonp))
		{
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else
		{
			$response->headers->set('Content-Type', 'application/json');
		}
		$response->setContent($content);

		return $response;
	}


	/**
	 * One Decklist
	 *
	 * Get the description of a decklist as a JSON object.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Decklist')]
	#[OA\Parameter(name: 'decklist_id', in: 'path', required: true, description: 'The numeric identifier of the decklist', schema: new OA\Schema(type: 'integer'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function getDecklistAction($decklist_id, Request $request)
	{
		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		$jsonp = $request->query->get('jsonp');

		$format = $request->getRequestFormat();
		if($format !== 'json') {
			$response->setContent($request->getRequestFormat() . ' format not supported. Only json is supported.');
			return $response;
		}

		/* @var $decklist \App\Entity\Decklist */
		$decklist = $this->getDoctrine()->getRepository(\App\Entity\Decklist::class)->find($decklist_id);
		if(!$decklist) die();

		$response->setLastModified($decklist->getDateUpdate());
		if ($response->isNotModified($request)) {
			return $response;
		}

		$content = json_encode($decklist);

		if (isset($jsonp)) {
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else {
			$response->headers->set('Content-Type', 'application/json');
		}

		$response->setContent($content);
		return $response;

	}

	/**
	 * All the Decklists from One Day
	 *
	 * Get the description of all the decklists published at a given date, as an array of JSON objects.
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Decklist')]
	#[OA\Parameter(name: 'date', in: 'path', required: true, description: 'The date, format \'Y-m-d\'', schema: new OA\Schema(type: 'string'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function listDecklistsByDateAction($date, Request $request)
	{
		$response = new Response();
		$response->setPublic();
		$response->setMaxAge($this->getParameter('cache_expiration'));
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		$jsonp = $request->query->get('jsonp');

		$format = $request->getRequestFormat();
		if($format !== 'json') {
			$response->setContent($request->getRequestFormat() . ' format not supported. Only json is supported.');
			return $response;
		}

		$start = \DateTime::createFromFormat('Y-m-d', $date);
		$start->setTime(0, 0, 0);
		$end = clone $start;
		$end->add(new \DateInterval("P1D"));

		$expr = Criteria::expr();
		$criteria = Criteria::create();
		$criteria->where($expr->gte('dateCreation', $start));
		$criteria->andWhere($expr->lt('dateCreation', $end));

		/* @var $decklists \Doctrine\Common\Collections\ArrayCollection */
		$decklists = $this->getDoctrine()->getRepository(\App\Entity\Decklist::class)->matching($criteria);
		if(!$decklists) die();

		$dateUpdates = $decklists->map(function ($decklist) {
			return $decklist->getDateUpdate();
		})->toArray();

		$response->setLastModified($dateUpdates ? max($dateUpdates) : null);
		if ($response->isNotModified($request)) {
			return $response;
		}

		// the returned results is not an array so convert it, so the json_encode works properly
		$content = json_encode($decklists->toArray());
		if (isset($jsonp)) {
			$content = "$jsonp($content)";
			$response->headers->set('Content-Type', 'application/javascript');
		} else {
			$response->headers->set('Content-Type', 'application/json');
		}

		$response->setContent($content);
		return $response;

	}


	/**
	 * Load One Deck
	 *
	 * Get the description of one public Deck
	 * @param Request $request
	 */
	#[OA\Tag(name: 'Deck')]
	#[OA\Parameter(name: 'deck_id', in: 'path', required: true, description: 'The numeric identifier of the deck', schema: new OA\Schema(type: 'integer'))]
	#[OA\Parameter(name: 'jsonp', in: 'query', required: false, description: 'JSONP callback', schema: new OA\Schema(type: 'string'))]
	#[OA\Response(response: 200, description: 'Success')]
	public function getPublicDeckAction($deck_id, Request $request)
	{
		$response = new Response();
		$response->headers->add(array('Access-Control-Allow-Origin' => '*'));

		/* @var $deck \App\Entity\Deck */
		$deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->find($deck_id);
		// if we have no deck, check deck uuid
		if (!$deck) {
			$deck = $this->getDoctrine()->getRepository(\App\Entity\Deck::class)->findOneBy(["uuid"=> $deck_id]);
		}
		if(!$deck || !$deck->getUser() || (!$deck->getUser()->getIsShareDecks() && !$deck->getShared()) ) {
			throw $this->createAccessDeniedException("Access denied to this object.");
		}

		$response->setLastModified($deck->getDateUpdate());
		if ($response->isNotModified($request)) {
			return $response;
		}

		$deck->setUser(null);

		$content = json_encode($deck);

		$response->headers->set('Content-Type', 'application/json');
		$response->setContent($content);
		return $response;
	}
}
