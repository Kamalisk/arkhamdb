<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity()]
#[ORM\Table(name: 'decklist')]
#[ORM\Index(name: 'idx_perf_name_canonical', columns: ['name_canonical'])]
#[ORM\Index(name: 'idx_perf_date', columns: ['date_creation'])]
#[ORM\Index(name: 'idx_perf_votes', columns: ['nb_votes', 'date_creation'])]
#[ORM\Index(name: 'idx_perf_favorites', columns: ['nb_favorites', 'date_creation'])]
#[ORM\Index(name: 'idx_perf_signature', columns: ['signature', 'date_creation'])]
class Decklist extends \App\Model\ExportableDeck implements \JsonSerializable
{
	/**
	 * @return array
	 */
	public function isOctgnable()
	{
		// run through all cards and see if they have an ocgtn ID
		$slots = $this->getSlots();
		$cards = $slots->getContent();
		foreach($slots as $slot){
			if (!$slot->getCard()->getOctgnID()){
				return false;
			}
		}
		return true;
	}
	/**
	 * @return array
	 */
	public function getUpgrades()
	{

		$upgrades = [];
		$previousDeck = $this->getPreviousDeck();
		while ($previousDeck){
			$slots = $previousDeck->getSlots();
			$cards = $slots->getContent();
			$upgrade = [
					'content' => $cards,
					'meta' => $previousDeck->getMeta(),
					'exile_string' => $previousDeck->getExiles(),
					'xp' => $previousDeck->getNextDeck()->getXpSpent(),
					'xp_left' => $previousDeck->getNextDeck()->getXp() - $previousDeck->getNextDeck()->getXpSpent() + $previousDeck->getNextDeck()->getXpAdjustment(),
					'xp_adjustment' => $previousDeck->getNextDeck()->getXpAdjustment(),
					'date_creation' => $previousDeck->getDateCreation()->format('c')
			];
			$upgrades[] = $upgrade;
			$previousDeck = $previousDeck->getPreviousDeck();
		}

		return $upgrades;
	}

	public function jsonSerialize(): mixed
	{
		$array = parent::getArrayExport();

		return $array;
	}

    /**
     * @var integer
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255)]
    private $name;

    /**
     * @var string
     */
    #[ORM\Column(name: 'name_canonical', type: 'string', length: 255)]
    private $nameCanonical;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private $xp;

     /**
     * @var integer
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private $xpSpent;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private $xpAdjustment;


    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_creation', type: 'datetime')]
    #[Gedmo\Timestampable(on: 'create')]
    private $dateCreation;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_update', type: 'datetime')]
    #[Gedmo\Timestampable(on: 'update')]
    private $dateUpdate;

    /**
     * @var string
     */
    #[ORM\Column(name: 'description_md', type: 'text', nullable: true)]
    private $descriptionMd;

    /**
     * @var string
     */
    #[ORM\Column(name: 'description_html', type: 'text', nullable: true)]
    private $descriptionHtml;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $exiles;

    /**
     * @var string
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private $meta;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 32)]
    private $signature;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'nb_votes', type: 'integer')]
    private $nbVotes;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'nb_favorites', type: 'integer')]
    private $nbFavorites;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'nb_comments', type: 'integer')]
    private $nbComments;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'string', length: 8)]
    private $version;

     /**
     * @var \App\Entity\Decklist
     */
    #[ORM\OneToOne(targetEntity: Decklist::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'previous_deck', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private $previousDeck;
    /**
     * @var \App\Entity\Decklist
     */
    #[ORM\OneToOne(targetEntity: Decklist::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'next_deck', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private $nextDeck;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Decklistslot::class, mappedBy: 'decklist', cascade: ['persist', 'remove'])]
    private $slots;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: SideDecklistSlot::class, mappedBy: 'decklist', cascade: ['persist', 'remove'])]
    private $sideSlots;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 4000, nullable: true)]
    private $tags;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'decklist', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['dateCreation' => 'ASC'])]
    private $comments;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Decklist::class, mappedBy: 'precedent')]
    #[ORM\OrderBy(['dateCreation' => 'ASC'])]
    private $successors;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Deck::class, mappedBy: 'parent')]
    private $children;

    /**
     * @var \App\Entity\User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'decklists')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $user;

    /**
     * @var \App\Entity\Card
     */
    #[ORM\ManyToOne(targetEntity: Card::class)]
    #[ORM\JoinColumn(name: 'card_id', referencedColumnName: 'id')]
    private $character;

    /**
     * @var \App\Entity\Taboo
     */
    #[ORM\ManyToOne(targetEntity: Taboo::class)]
    #[ORM\JoinColumn(name: 'taboo_id', referencedColumnName: 'id')]
    private $taboo;

    /**
     * @var \App\Entity\Pack
     */
    #[ORM\ManyToOne(targetEntity: Pack::class)]
    #[ORM\JoinColumn(name: 'last_pack_id', referencedColumnName: 'id')]
    private $lastPack;

    /**
     * @var \App\Entity\Deck
     */
    #[ORM\ManyToOne(targetEntity: Deck::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_deck_id', referencedColumnName: 'id')]
    private $parent;

    /**
     * @var \App\Entity\Decklist
     */
    #[ORM\ManyToOne(targetEntity: Decklist::class, inversedBy: 'successors')]
    #[ORM\JoinColumn(name: 'precedent_decklist_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
    private $precedent;

    /**
     * @var \App\Entity\Tournament
     */
    #[ORM\ManyToOne(targetEntity: Tournament::class, inversedBy: 'decklists')]
    #[ORM\JoinColumn(name: 'tournament_id', referencedColumnName: 'id')]
    private $tournament;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'favorites')]
    #[ORM\JoinTable(name: 'favorite')]
    #[ORM\JoinColumn(name: 'decklist_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $favorites;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'votes')]
    #[ORM\JoinTable(name: 'vote')]
    #[ORM\JoinColumn(name: 'decklist_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $votes;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->slots = new \Doctrine\Common\Collections\ArrayCollection();
        $this->sideSlots = new \Doctrine\Common\Collections\ArrayCollection();
        $this->comments = new \Doctrine\Common\Collections\ArrayCollection();
        $this->successors = new \Doctrine\Common\Collections\ArrayCollection();
        $this->children = new \Doctrine\Common\Collections\ArrayCollection();
        $this->favorites = new \Doctrine\Common\Collections\ArrayCollection();
        $this->votes = new \Doctrine\Common\Collections\ArrayCollection();
    }

    /**
     * Get id
     *
     * @return integer
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set name
     *
     * @param string $name
     *
     * @return Decklist
     */
    public function setName($name)
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Get name
     *
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Set nameCanonical
     *
     * @param string $nameCanonical
     *
     * @return Decklist
     */
    public function setNameCanonical($nameCanonical)
    {
        $this->nameCanonical = $nameCanonical;

        return $this;
    }

    /**
     * Get nameCanonical
     *
     * @return string
     */
    public function getNameCanonical()
    {
        return $this->nameCanonical;
    }

    /**
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return Decklist
     */
    public function setDateCreation($dateCreation)
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    /**
     * Get dateCreation
     *
     * @return \DateTime
     */
    public function getDateCreation()
    {
        return $this->dateCreation;
    }

    /**
     * Set dateUpdate
     *
     * @param \DateTime $dateUpdate
     *
     * @return Decklist
     */
    public function setDateUpdate($dateUpdate)
    {
        $this->dateUpdate = $dateUpdate;

        return $this;
    }

    /**
     * Get dateUpdate
     *
     * @return \DateTime
     */
    public function getDateUpdate()
    {
        return $this->dateUpdate;
    }

    /**
     * Set descriptionMd
     *
     * @param string $descriptionMd
     *
     * @return Decklist
     */
    public function setDescriptionMd($descriptionMd)
    {
        $this->descriptionMd = $descriptionMd;

        return $this;
    }

    /**
     * Get descriptionMd
     *
     * @return string
     */
    public function getDescriptionMd()
    {
        return $this->descriptionMd;
    }

    /**
     * Set descriptionHtml
     *
     * @param string $descriptionHtml
     *
     * @return Decklist
     */
    public function setDescriptionHtml($descriptionHtml)
    {
        $this->descriptionHtml = $descriptionHtml;

        return $this;
    }

    /**
     * Get descriptionHtml
     *
     * @return string
     */
    public function getDescriptionHtml()
    {
        return $this->descriptionHtml;
    }

    /**
     * Set exiles
     *
     * @param string $exiles
     *
     * @return Deck
     */
    public function setExiles($exiles)
    {
        $this->exiles = $exiles;

        return $this;
    }

    /**
     * Get exiles
     *
     * @return string
     */
    public function getExiles()
    {
        return $this->exiles;
    }

    /**
     * Set meta
     *
     * @param string $meta
     *
     * @return Deck
     */
    public function setMeta($meta)
    {
        $this->meta = $meta;

        return $this;
    }

    /**
     * Get meta
     *
     * @return string
     */
    public function getMeta()
    {
        return $this->meta;
    }

    /**
     * Set signature
     *
     * @param string $signature
     *
     * @return Decklist
     */
    public function setSignature($signature)
    {
        $this->signature = $signature;

        return $this;
    }

    /**
     * Get signature
     *
     * @return string
     */
    public function getSignature()
    {
        return $this->signature;
    }

    /**
     * Set nbVotes
     *
     * @param integer $nbVotes
     *
     * @return Decklist
     */
    public function setNbVotes($nbVotes)
    {
        $this->nbVotes = $nbVotes;

        return $this;
    }

    /**
     * Get nbVotes
     *
     * @return integer
     */
    public function getnbVotes()
    {
        return $this->nbVotes;
    }

    /**
     * Set nbFavorites
     *
     * @param integer $nbFavorites
     *
     * @return Decklist
     */
    public function setNbFavorites($nbFavorites)
    {
        $this->nbFavorites = $nbFavorites;

        return $this;
    }

    /**
     * Get nbFavorites
     *
     * @return integer
     */
    public function getNbFavorites()
    {
        return $this->nbFavorites;
    }

    /**
     * Set nbComments
     *
     * @param integer $nbComments
     *
     * @return Decklist
     */
    public function setNbComments($nbComments)
    {
        $this->nbComments = $nbComments;

        return $this;
    }

    /**
     * Get nbComments
     *
     * @return integer
     */
    public function getNbComments()
    {
        return $this->nbComments;
    }


    /**
     * Set tags
     *
     * @param string $tags
     *
     * @return Decklist
     */
    public function setTags($tags)
    {
        $this->tags = $tags;
        return $this;
    }

    /**
     * Get tags
     *
     * @return string
     */
    public function getTags()
    {
        return $this->tags;
    }


    /**
     * Add slot
     *
     * @param \App\Entity\Decklistslot $slot
     *
     * @return Decklist
     */
    public function addSlot(\App\Entity\Decklistslot $slot)
    {
        $this->slots[] = $slot;

        return $this;
    }

    /**
     * Remove slot
     *
     * @param \App\Entity\Decklistslot $slot
     */
    public function removeSlot(\App\Entity\Decklistslot $slot)
    {
        $this->slots->removeElement($slot);
    }

    /**
     * Get slots
     *
     * @return \App\Model\SlotCollectionInterface
     */
    public function getSlots()
    {
        return new \App\Model\SlotCollectionDecorator($this->slots);
    }



    /**
     * Add slot
     *
     * @param \App\Entity\SideDecklistSlot $sideSlot
     *
     * @return Deck
     */
    public function addSideSlot(\App\Entity\SideDecklistSlot $slot)
    {
        $this->sideSlots[] = $slot;

        return $this;
    }

    /**
     * Remove slot
     *
     * @param \App\Entity\SideDecklistSlot $slot
     */
    public function removeSideSlot(\App\Entity\SideDecklistSlot $slot)
    {
        $this->sideSlots->removeElement($slot);
    }

    /**
     * Get slots
     *
     * @return \App\Model\SlotCollectionInterface
     */
    public function getSideSlots()
    {
        return new \App\Model\SlotCollectionDecorator($this->sideSlots);
    }

    /**
     * Add comment
     *
     * @param \App\Entity\Comment $comment
     *
     * @return Decklist
     */
    public function addComment(\App\Entity\Comment $comment)
    {
        $this->comments[] = $comment;

        return $this;
    }

    /**
     * Remove comment
     *
     * @param \App\Entity\Comment $comment
     */
    public function removeComment(\App\Entity\Comment $comment)
    {
        $this->comments->removeElement($comment);
    }

    /**
     * Get comments
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getComments()
    {
        return $this->comments;
    }

    /**
     * Add successor
     *
     * @param \App\Entity\Decklist $successor
     *
     * @return Decklist
     */
    public function addSuccessor(\App\Entity\Decklist $successor)
    {
        $this->successors[] = $successor;

        return $this;
    }

    /**
     * Remove successor
     *
     * @param \App\Entity\Decklist $successor
     */
    public function removeSuccessor(\App\Entity\Decklist $successor)
    {
        $this->successors->removeElement($successor);
    }

    /**
     * Get successors
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getSuccessors()
    {
        return $this->successors;
    }


     /**
     * Set previousDeck
     *
     * @param \App\Entity\Decklist $previousDeck
     *
     * @return Deck
     */
    public function setPreviousDeck(?\App\Entity\Decklist $previousDeck = null)
    {
        $this->previousDeck = $previousDeck;

        return $this;
    }

    /**
     * Get previousDeck
     *
     * @return \App\Entity\Decklist
     */
    public function getPreviousDeck()
    {
        return $this->previousDeck;
    }

    /**
     * Set nextDeck
     *
     * @param \App\Entity\Decklist $nextDeck
     *
     * @return Deck
     */
    public function setNextDeck(?\App\Entity\Decklist $nextDeck = null)
    {
        $this->nextDeck = $nextDeck;

        return $this;
    }

    /**
     * Get nextDeck
     *
     * @return \App\Entity\Decklist
     */
    public function getNextDeck()
    {
        return $this->nextDeck;
    }


    /**
     * Get xp
     *
     * @return integer
     */
    public function getXp()
    {
        return $this->xp;
    }


    /**
     * Set xp
     *
     * @param integer $xp
     *
     * @return Deck
     */
    public function setXp($xp)
    {
        $this->xp = $xp;

        return $this;
    }


        /**
     * Get xpSpent
     *
     * @return integer
     */
    public function getXpSpent()
    {
        return $this->xpSpent;
    }


    /**
     * Set xpSpent
     *
     * @param integer $xpSpent
     *
     * @return Deck
     */
    public function setXpSpent($xpSpent)
    {
        $this->xpSpent = $xpSpent;

        return $this;
    }


    /**
     * Get xpSpent
     *
     * @return integer
     */
    public function getXpAdjustment()
    {
        return $this->xpAdjustment;
    }


    /**
     * Set xpSpent
     *
     * @param integer $xpSpent
     *
     * @return Deck
     */
    public function setXpAdjustment($xpAdjustment)
    {
        $this->xpAdjustment = $xpAdjustment;

        return $this;
    }

    /**
     * Add child
     *
     * @param \App\Entity\Deck $child
     *
     * @return Decklist
     */
    public function addChild(\App\Entity\Deck $child)
    {
        $this->children[] = $child;

        return $this;
    }

    /**
     * Remove child
     *
     * @param \App\Entity\Deck $child
     */
    public function removeChild(\App\Entity\Deck $child)
    {
        $this->children->removeElement($child);
    }

    /**
     * Get children
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getChildren()
    {
        return $this->children;
    }

    /**
     * Set user
     *
     * @param \App\Entity\User $user
     *
     * @return Decklist
     */
    public function setUser(?\App\Entity\User $user = null)
    {
        $this->user = $user;

        return $this;
    }

    /**
     * Get user
     *
     * @return \App\Entity\User
     */
    public function getUser()
    {
        return $this->user;
    }


    /**
     * Set user
     *
     * @param \App\Entity\Taboo $taboo
     *
     * @return Deck
     */
    public function setTaboo(?\App\Entity\Taboo $taboo = null)
    {
        $this->taboo = $taboo;

        return $this;
    }

    /**
     * Get Taboo
     *
     * @return \App\Entity\Taboo
     */
    public function getTaboo()
    {
        return $this->taboo;
    }


    /**
     * Set character
     *
     * @param \App\Entity\card $character
     *
     * @return Decklist
     */
    public function setCharacter(?\App\Entity\card $character = null)
    {
        $this->character = $character;

        return $this;
    }

    /**
     * Get character
     *
     * @return \App\Entity\card
     */
    public function getCharacter()
    {
        return $this->character;
    }

    public function getAlternateFront(){
        $card  = $this->getCharacter();
        $meta = json_decode($this->getMeta(), true);
        if ($meta && isset($meta['alternate_front'])) {
            return $card->getAlternates()->filter(function($alternate) use ($meta) {
                return $alternate->getCode() == $meta['alternate_front'];
            })->first();
        }
        return null;
    }
    public function getAlternateBack() {
        $card  = $this->getCharacter();
        $meta = json_decode($this->getMeta(), true);
        if ($meta && isset($meta['alternate_back'])) {
            return $card->getAlternates()->filter(function($alternate) use ($meta) {
                return $alternate->getCode() == $meta['alternate_back'];
            })->first();
        }
        return null;
    }

    /**
     * Set lastPack
     *
     * @param \App\Entity\Pack $lastPack
     *
     * @return Decklist
     */
    public function setLastPack(?\App\Entity\Pack $lastPack = null)
    {
        $this->lastPack = $lastPack;

        return $this;
    }

    /**
     * Get lastPack
     *
     * @return \App\Entity\Pack
     */
    public function getLastPack()
    {
        return $this->lastPack;
    }

    /**
     * Set parent
     *
     * @param \App\Entity\Deck $parent
     *
     * @return Decklist
     */
    public function setParent(?\App\Entity\Deck $parent = null)
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * Get parent
     *
     * @return \App\Entity\Deck
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * Set precedent
     *
     * @param \App\Entity\Decklist $precedent
     *
     * @return Decklist
     */
    public function setPrecedent(?\App\Entity\Decklist $precedent = null)
    {
        $this->precedent = $precedent;

        return $this;
    }

    /**
     * Get precedent
     *
     * @return \App\Entity\Decklist
     */
    public function getPrecedent()
    {
        return $this->precedent;
    }

    /**
     * Set tournament
     *
     * @param \App\Entity\Tournament $tournament
     *
     * @return Decklist
     */
    public function setTournament(?\App\Entity\Tournament $tournament = null)
    {
        $this->tournament = $tournament;

        return $this;
    }

    /**
     * Get tournament
     *
     * @return \App\Entity\Tournament
     */
    public function getTournament()
    {
        return $this->tournament;
    }

    /**
     * Add favorite
     *
     * @param \App\Entity\User $favorite
     *
     * @return Decklist
     */
    public function addFavorite(\App\Entity\User $favorite)
    {
        $this->favorites[] = $favorite;

        return $this;
    }

    /**
     * Remove favorite
     *
     * @param \App\Entity\User $favorite
     */
    public function removeFavorite(\App\Entity\User $favorite)
    {
        $this->favorites->removeElement($favorite);
    }

    /**
     * Get favorites
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getFavorites()
    {
        return $this->favorites;
    }

    /**
     * Add vote
     *
     * @param \App\Entity\User $vote
     *
     * @return Decklist
     */
    public function addVote(\App\Entity\User $vote)
    {
        $this->votes[] = $vote;

        return $this;
    }

    /**
     * Remove vote
     *
     * @param \App\Entity\User $vote
     */
    public function removeVote(\App\Entity\User $vote)
    {
        $this->votes->removeElement($vote);
    }

    /**
     * Get votes
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getVotes()
    {
        return $this->votes;
    }

    /**
     * Set version
     *
     * @param string $version
     *
     * @return Decklist
     */
    public function setVersion($version)
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Get version
     *
     * @return string
     */
    public function getVersion()
    {
        return $this->version;
    }
}
