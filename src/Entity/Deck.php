<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity()]
#[ORM\Table(name: 'deck')]
class Deck extends \App\Model\ExportableDeck implements \JsonSerializable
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

	public function __clone() {
		if ($this->id) {
			$this->id = null;
		}
		if ($this->uuid) {
			$this->uuid = null;
		}
	}
	/**
	 * @return array
	 */
	public function getHistory()
	{
		$slots = $this->getSlots();
		$cards = $slots->getContent();

		$snapshots = [];

		/**
		 * All changes, with the newest at position 0
		*/
		$changes = $this->getChanges();

		/**
		 * Saved changes, with the newest at position 0
		 * @var $savedChanges Deckchange[]
		*/
		$savedChanges =[];

		/**
		 * Unsaved changes, with the oldest at position 0
		 * @var $unsavedChanges Deckchange[]
		*/
		$unsavedChanges =[];

		foreach($changes as $change) {
			if($change->getIsSaved()) {
				array_push($savedChanges, $change);
			}
			else {
				array_unshift($unsavedChanges, $change);
			}
		}
		$array['unsaved'] = count($unsavedChanges);

		// recreating the versions with the variation info, starting from $preversion
		$preversion = $cards;
		foreach ( $savedChanges as $change ) {
			$variation = json_decode ( $change->getVariation(), TRUE );
			$row = [
					'variation' => $variation,
					'is_saved' => $change->getIsSaved(),
					'version' => $change->getVersion(),
					'content' => $preversion,
					'meta' => $change->getMeta() ? json_decode($change->getMeta(), TRUE) : null,
					'date_creation' => $change->getDateCreation()->format('c'),
			];
			array_unshift ( $snapshots, $row );

			// applying variation to create 'next' (older) preversion
			foreach ( $variation[0] as $code => $qty ) {
				if (isset($preversion[$code])){
					$preversion[$code] = $preversion[$code] - $qty;
					if ($preversion[$code] == 0) unset ( $preversion[$code] );
				}
			}
			foreach ( $variation[1] as $code => $qty ) {
				if (! isset ( $preversion[$code] )) $preversion[$code] = 0;
				$preversion[$code] = $preversion[$code] + $qty;
			}
			ksort ( $preversion );
		}
		// add last know version with empty diff
		$row = [
				'variation' => null,
				'is_saved' => true,
				'version' => "0.0",
				'content' => $preversion,
				'meta' => $this->getMeta() ? json_decode($this->getMeta(), TRUE) : null,
				'date_creation' => $this->getDateCreation()->format('c')
		];
		array_unshift ( $snapshots, $row );

		// recreating the snapshots with the variation info, starting from $postversion
		$postversion = $cards;
		foreach ( $unsavedChanges as $change ) {
			$variation = json_decode ( $change->getVariation(), TRUE );
			$row = [
					'variation' => $variation,
					'is_saved' => $change->getIsSaved(),
					'version' => $change->getVersion(),
					'meta' => $change->getMeta() ? json_decode($change->getMeta(), TRUE) : null,
					'date_creation' => $change->getDateCreation()->format('c'),
			];

			// applying variation to postversion
			foreach ( $variation[0] as $code => $qty ) {
				if (! isset ( $postversion[$code] )) $postversion[$code] = 0;
				$postversion[$code] = $postversion[$code] + $qty;
			}
			foreach ( $variation[1] as $code => $qty ) {
				if (! isset ( $postversion[$code] )) $postversion[$code] = 0;
				$postversion[$code] = $postversion[$code] - $qty;
				if ($postversion[$code] == 0) unset ( $postversion[$code] );
			}
			ksort ( $postversion );

			// add postversion with variation that lead to it
			$row['content'] = $postversion;
			array_push ( $snapshots, $row );
		}
		return $snapshots;
	}

	public function getUpgradePath()
	{
		$pointer = $this;
		$decks = [];
		while ($pointer = $pointer->getPreviousDeck()){
			$decks[] = $pointer;
		}
		return $pointer;
	}

	public function jsonSerialize(): mixed
	{
		$array = parent::getArrayExport();
		$array['problem'] = $this->getProblem();
		$array['tags'] = $this->getTags();

		return $array;
	}

	public function getIsUnsaved()
	{
		$changes = $this->getChanges();

		foreach($changes as $change) {
			if(!$change->getIsSaved()) {
				return TRUE;
			}
		}

		return FALSE;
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
    #[ORM\Column(type: 'string', length: 36, nullable: true, unique: true)]
    private $uuid;

	/**
     * @var boolean
          */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private $shared = false;



    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255)]
    private $name;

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
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $problem;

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
    #[ORM\Column(type: 'string', length: 4000, nullable: true)]
    private $tags;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'major_version', type: 'integer')]
    private $majorVersion;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'minor_version', type: 'integer')]
    private $minorVersion;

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
     * @var \App\Entity\Deck
     */
    #[ORM\OneToOne(targetEntity: Deck::class)]
    #[ORM\JoinColumn(name: 'previous_deck', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private $previousDeck;
    /**
     * @var \App\Entity\Deck
     */
    #[ORM\OneToOne(targetEntity: Deck::class)]
    #[ORM\JoinColumn(name: 'next_deck', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private $nextDeck;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private $upgrades;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Deckslot::class, mappedBy: 'deck', cascade: ['persist', 'remove'])]
    private $slots;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: SideDeckSlot::class, mappedBy: 'deck', cascade: ['persist', 'remove'])]
    private $sideSlots;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Decklist::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['dateCreation' => 'DESC'])]
    private $children;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Deckchange::class, mappedBy: 'deck', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['dateCreation' => 'DESC', 'isSaved' => 'DESC'])]
    private $changes;

    /**
     * @var \App\Entity\User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'decks')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $user;

    /**
     * @var \App\Entity\Usercampaign
     */
    #[ORM\ManyToOne(targetEntity: Usercampaign::class, inversedBy: 'decks')]
    #[ORM\JoinColumn(name: 'usercampaign_id', referencedColumnName: 'id')]
    private $usercampaign;

    /**
     * @var \App\Entity\Faction
     */
    #[ORM\ManyToOne(targetEntity: Card::class)]
    #[ORM\JoinColumn(name: 'character_id', referencedColumnName: 'id')]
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
     * @var \App\Entity\Decklist
     */
    #[ORM\ManyToOne(targetEntity: Decklist::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_decklist_id', referencedColumnName: 'id')]
    private $parent;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->slots = new \Doctrine\Common\Collections\ArrayCollection();
        $this->sideSlots = new \Doctrine\Common\Collections\ArrayCollection();
        $this->children = new \Doctrine\Common\Collections\ArrayCollection();
        $this->changes = new \Doctrine\Common\Collections\ArrayCollection();
        $this->minorVersion = 0;
        $this->majorVersion = 0;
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
     * @return Deck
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
     * Set uuid
     *
     * @param string $uuid
     *
     * @return Deck
     */
    public function setUuid($uuid)
    {
        $this->uuid = $uuid;

        return $this;
    }

    /**
     * Get uuid
     *
     * @return string
     */
    public function getUuid()
    {
        return $this->uuid;
    }



    /**
     * Set shared
     *
     * @param boolean $shared
     *
     * @return Deck
     */
    public function setShared($shared)
    {
        $this->shared = $shared;

        return $this;
    }

    /**
     * Get shared
     *
     * @return boolean
     */
    public function getShared()
    {
        return $this->shared;
    }

    /**
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return Deck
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
     * @return Deck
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
     * @return Deck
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
     * Set problem
     *
     * @param string $problem
     *
     * @return Deck
     */
    public function setProblem($problem)
    {
        $this->problem = $problem;

        return $this;
    }

    /**
     * Get problem
     *
     * @return string
     */
    public function getProblem()
    {
        return $this->problem;
    }


    /**
     * Set tags
     *
     * @param string $tags
     *
     * @return Deck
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
     * @param \App\Entity\Deckslot $slot
     *
     * @return Deck
     */
    public function addSlot(\App\Entity\Deckslot $slot)
    {
        $this->slots[] = $slot;

        return $this;
    }

    /**
     * Remove slot
     *
     * @param \App\Entity\Deckslot $slot
     */
    public function removeSlot(\App\Entity\Deckslot $slot)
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
     * @param \App\Entity\SideDeckslot $sideSlot
     *
     * @return Deck
     */
    public function addSideSlot(\App\Entity\SideDeckslot $sideSlot)
    {
        $this->sideSlots[] = $sideSlot;

        return $this;
    }

    /**
     * Remove slot
     *
     * @param \App\Entity\SideDeckslot $sideSlot
     */
    public function removeSideSlot(\App\Entity\SideDeckslot $sideSlot)
    {
        $this->sideSlots->removeElement($sideSlot);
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
     * Add child
     *
     * @param \App\Entity\Decklist $child
     *
     * @return Deck
     */
    public function addChild(\App\Entity\Decklist $child)
    {
        $this->children[] = $child;

        return $this;
    }

    /**
     * Remove child
     *
     * @param \App\Entity\Decklist $child
     */
    public function removeChild(\App\Entity\Decklist $child)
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
     * Add change
     *
     * @param \App\Entity\Deckchange $change
     *
     * @return Deck
     */
    public function addChange(\App\Entity\Deckchange $change)
    {
        $this->changes[] = $change;

        return $this;
    }

    /**
     * Remove change
     *
     * @param \App\Entity\Deckchange $change
     */
    public function removeChange(\App\Entity\Deckchange $change)
    {
        $this->changes->removeElement($change);
    }

    /**
     * Get changes
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getChanges()
    {
        return $this->changes;
    }

    /**
     * Set user
     *
     * @param \App\Entity\User $user
     *
     * @return Deck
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
     * Set usercampaign
     *
     * @param \App\Entity\Usercampaign $usercampaign
     *
     * @return Deck
     */
    public function setUsercampaign(?\App\Entity\Usercampaign $usercampaign = null)
    {
        $this->usercampaign = $usercampaign;

        return $this;
    }

    /**
     * Get usercampaign
     *
     * @return \App\Entity\Usercampaign
     */
    public function getUsercampaign()
    {
        return $this->usercampaign;
    }



    /**
     * Set character
     *
     * @param \App\Entity\Card $character
     *
     * @return Deck
     */
    public function setCharacter(?\App\Entity\Card $character = null)
    {
        $this->character = $character;

        return $this;
    }

    /**
     * Get character
     *
     * @return \App\Entity\Card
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
     * Get faction
     *
     * @return \App\Entity\Faction
     */
    public function getFaction()
    {
        return $this->character->getFaction();
    }

    /**
     * Set lastPack
     *
     * @param \App\Entity\Pack $lastPack
     *
     * @return Deck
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
     * @param \App\Entity\Decklist $parent
     *
     * @return Deck
     */
    public function setParent(?\App\Entity\Decklist $parent = null)
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * Get parent
     *
     * @return \App\Entity\Decklist
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * Set previousDeck
     *
     * @param \App\Entity\Deck $previousDeck
     *
     * @return Deck
     */
    public function setPreviousDeck(?\App\Entity\Deck $previousDeck = null)
    {
        $this->previousDeck = $previousDeck;

        return $this;
    }

    /**
     * Get previousDeck
     *
     * @return \App\Entity\Deck
     */
    public function getPreviousDeck()
    {
        return $this->previousDeck;
    }

    /**
     * Set nextDeck
     *
     * @param \App\Entity\Deck $nextDeck
     *
     * @return Deck
     */
    public function setNextDeck(?\App\Entity\Deck $nextDeck = null)
    {
        $this->nextDeck = $nextDeck;

        return $this;
    }

    /**
     * Get nextDeck
     *
     * @return \App\Entity\Deck
     */
    public function getNextDeck()
    {
        return $this->nextDeck;
    }

    /**
     * Set majorVersion
     *
     * @param integer $majorVersion
     *
     * @return Deck
     */
    public function setMajorVersion($majorVersion)
    {
        $this->majorVersion = $majorVersion;

        return $this;
    }

    /**
     * Get majorVersion
     *
     * @return integer
     */
    public function getMajorVersion()
    {
        return $this->majorVersion;
    }

    /**
     * Set minorVersion
     *
     * @param integer $minorVersion
     *
     * @return Deck
     */
    public function setMinorVersion($minorVersion)
    {
        $this->minorVersion = $minorVersion;

        return $this;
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
     * Get upgrades
     *
     * @return integer
     */
    public function getUpgrades()
    {
        return $this->upgrades;
    }





    /**
     * Set upgrades
     *
     * @param integer $upgrades
     *
     * @return Deck
     */
    public function setUpgrades($upgrades)
    {
        $this->upgrades = $upgrades;

        return $this;
    }

    /**
     * Get minorVersion
     *
     * @return integer
     */
    public function getMinorVersion()
    {
        return $this->minorVersion;
    }

    public function getVersion()
    {
    	return $this->majorVersion . "." . $this->minorVersion;
    }
}
