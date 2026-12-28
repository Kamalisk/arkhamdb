<?php

namespace App\Entity;

use App\Repository\CardRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity(repositoryClass: CardRepository::class)]
#[ORM\Table(name: 'card')]
#[ORM\UniqueConstraint(name: 'card_code_idx', columns: ['code'])]
#[ORM\Index(name: 'idx_perf_bonded_to', columns: ['bonded_to'], options: ['lengths' => [100]])]
#[Gedmo\TranslationEntity(class: Translation::class)]
class Card implements \Gedmo\Translatable\Translatable
{
	private function snakeToCamel($snake) {
		$parts = explode('_', $snake);
		return implode('', array_map('ucfirst', $parts));
	}

	public function serialize() {
		$serialized = [];
		if(empty($this->code)) return $serialized;

		$mandatoryFields = [
				'code',
				'position',
				'quantity',
				'name'
		];

		$optionalFields = [
				'illustrator',
				'flavor',
				'traits',
				'text',
				'cost',
				'octgn_id',
				'subname',
				'bonded_to',
				'bonded_count',
				'xp',
				'deck_limit',
				'back_text',
				'back_name',
				'back_flavor',
				'permanent',
				'hidden',
				'double_sided',
				'is_unique',
				'exile',
				'exceptional',
				'myriad',
				'errata_date',
				'customization_text',
				'customization_change',
				'tags'
		];

		$externalFields = [
				'faction',
				'faction2',
				'faction3',
				'pack',
				'type',
				'subtype',
				'encounter',
				'linked_to',
				'alternate_of',
				'duplicate_of'
		];

		$transFields = [
				'real_name',
				'real_slot',
				'real_text',
				'real_traits'
		];

		switch($this->type->getCode()) {
			case 'asset':
				$mandatoryFields[] = 'cost';
				$optionalFields[] = 'skill_willpower';
				$optionalFields[] = 'skill_intellect';
				$optionalFields[] = 'skill_combat';
				$optionalFields[] = 'skill_agility';
				$optionalFields[] = 'skill_wild';
				$optionalFields[] = 'health';
				$optionalFields[] = 'sanity';
				$optionalFields[] = 'restrictions';
				$optionalFields[] = 'slot';
				$optionalFields[] = 'encounter_position';
				break;
			case 'event':
				$mandatoryFields[] = 'cost';
				$optionalFields[] = 'skill_willpower';
				$optionalFields[] = 'skill_intellect';
				$optionalFields[] = 'skill_combat';
				$optionalFields[] = 'skill_agility';
				$optionalFields[] = 'skill_wild';
				$optionalFields[] = 'restrictions';
				break;
			case 'skill':
				$optionalFields[] = 'skill_willpower';
				$optionalFields[] = 'skill_intellect';
				$optionalFields[] = 'skill_combat';
				$optionalFields[] = 'skill_agility';
				$optionalFields[] = 'skill_wild';
				$optionalFields[] = 'restrictions';
				break;
			case 'investigator':
				$mandatoryFields[] = 'skill_willpower';
				$mandatoryFields[] = 'skill_intellect';
				$mandatoryFields[] = 'skill_combat';
				$mandatoryFields[] = 'skill_agility';
				$mandatoryFields[] = 'health';
				$mandatoryFields[] = 'sanity';
				$mandatoryFields[] = 'deck_requirements';
				$mandatoryFields[] = 'deck_options';
				break;
			case "treachery":
				$externalFields[] = "subtype";
				$optionalFields[] = 'restrictions';
				$optionalFields[] = 'encounter_position';
				break;
			case "enemy":
				$optionalFields[] = 'enemy_damage';
				$optionalFields[] = 'enemy_horror';
				$optionalFields[] = 'enemy_fight';
				$optionalFields[] = 'enemy_evade';
				$optionalFields[] = 'victory';
				$optionalFields[] = 'vengeance';
				$optionalFields[] = 'health';
				$optionalFields[] = 'health_per_investigator';
				$optionalFields[] = 'encounter_position';
				break;
			case "enemy_location":
				$optionalFields[] = 'clues_fixed';
				$optionalFields[] = 'clues';
				$optionalFields[] = 'encounter_position';
				$optionalFields[] = 'enemy_damage';
				$optionalFields[] = 'enemy_evade';
				$optionalFields[] = 'enemy_fight';
				$optionalFields[] = 'enemy_horror';
				$optionalFields[] = 'health_per_investigator';
				$optionalFields[] = 'health';
				$optionalFields[] = 'shroud';
				$optionalFields[] = 'victory';
				break;
			case "location":
				$optionalFields[] = 'victory';
				$optionalFields[] = 'vengeance';
				$optionalFields[] = 'shroud';
				$optionalFields[] = 'clues';
				$optionalFields[] = 'clues_fixed';
				$optionalFields[] = 'encounter_position';
				break;
			case "agenda":
				$optionalFields[] = 'doom';
				$optionalFields[] = 'encounter_position';
				$optionalFields[] = 'stage';
				break;
			case "act":
				$optionalFields[] = 'clues';
				$optionalFields[] = 'encounter_position';
				$optionalFields[] = 'stage';
				break;
			case "adventure":
				$optionalFields[] = 'encounter_position';
				break;
		}

		foreach($optionalFields as $optionalField) {
			$getterString = $optionalField;
			$getter = 'get' . $this->snakeToCamel($getterString);
			$serialized[$optionalField] = $this->$getter();
			if(!isset($serialized[$optionalField]) || $serialized[$optionalField] === '') unset($serialized[$optionalField]);
		}

		foreach($mandatoryFields as $mandatoryField) {
			$getterString = $mandatoryField;
			$getter = 'get' . $this->snakeToCamel($getterString);
			$serialized[$mandatoryField] = $this->$getter();
		}

		foreach($externalFields as $externalField) {
			$getter = 'get' . $this->snakeToCamel($externalField);
			if ($this->$getter()){
				$serialized[$externalField.'_code'] = $this->$getter()->getCode();
			}
		}

		foreach($transFields as $transField) {
			$getter = 'get' . $this->snakeToCamel($transField);
			$serialized[$transField] = $this->$getter();
			if(!isset($serialized[$transField]) || $serialized[$transField] === '') unset($serialized[$transField]);
		}

		ksort($serialized);
		return $serialized;
	}

	public function unserialize($serialized) {
		throw new \Exception("unserialize() method unsupported");
	}

  public function toString() {
		return $this->name;
	}

	/**
	 * @var integer
	 */
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column(type: 'integer')]
	private $id;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint')]
	private $position;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $encounterPosition;


	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255)]
	private $code;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024)]
	#[Gedmo\Translatable]
	private $name;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024)]
	private $realName;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024, nullable: true)]
	#[Gedmo\Translatable]
	private $backName;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024, nullable: true)]
	#[Gedmo\Translatable]
	private $subname;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $cost;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $text;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $customizationText;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $customizationChange;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	private $realText;


	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $backText;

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
	 * @var \Date
	 */
	#[ORM\Column(name: 'errata_date', type: 'date', nullable: true)]
	private $errataDate;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint')]
	private $quantity;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $skillWillpower;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $skillIntellect;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $skillCombat;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $skillAgility;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $skillWild;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $xp;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $shroud;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $doom;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $clues;

	/**
	 * @var boolean
	 */
	#[ORM\Column(type: 'boolean', nullable: true)]
	private $cluesFixed;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $health;

	/**
	 * @var boolean
	 */
	#[ORM\Column(type: 'boolean', nullable: true)]
	private $healthPerInvestigator;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $sanity;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $enemyFight;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $enemyEvade;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $enemyDamage;


	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $enemyHorror;



	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $victory;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $vengeance;

	/**
	 * @var integer
	 */
	#[ORM\Column(name: 'deck_limit', type: 'smallint', nullable: true)]
	private $deckLimit;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	#[Gedmo\Translatable]
	private $traits;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private $realTraits;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private $tags;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private $deckRequirements;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024, nullable: true)]
	private $deckOptions;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 1024, nullable: true)]
	private $customizationOptions;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private $restrictions;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 50, nullable: true)]
	#[Gedmo\Translatable]
	private $slot;

	/**
	 * @var integer
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $stage;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $flavor;

	 /**
	 * @var string
	 */
	#[ORM\Column(type: 'text', nullable: true)]
	#[Gedmo\Translatable]
	private $backFlavor;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'string', length: 255, nullable: true)]
	private $illustrator;

	/**
	 * @var boolean
	 */
	#[ORM\Column(name: 'is_unique', type: 'boolean')]
	private $isUnique;

	 /**
	 * @var boolean
	 */
	#[ORM\Column(type: 'boolean', nullable: true)]
	private $exile;

	 /**
	 * @var boolean
	 */
	#[ORM\Column(name: 'exceptional', type: 'boolean', options: ['default' => false])]
	private $exceptional;

	/**
	 * @var boolean
	 */
	#[ORM\Column(name: 'hidden', type: 'boolean', options: ['default' => false])]
	private $hidden;


	/**
	 * @var boolean
	 */
	#[ORM\Column(name: 'permanent', type: 'boolean', options: ['default' => false])]
	private $permanent;

	/**
	 * @var boolean
	 */
	#[ORM\Column(name: 'double_sided', type: 'boolean', nullable: true)]
	private $doubleSided;

	/**
	 * @var string
	 */
	#[ORM\Column(name: 'octgn_id', type: 'string', length: 1024, nullable: true)]
	private $octgnId;

	/**
	 * @var \Doctrine\Common\Collections\Collection
	 */
	#[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'card')]
	#[ORM\OrderBy(['dateCreation' => 'DESC'])]
	private $reviews;

	/**
	 * @var \Doctrine\Common\Collections\Collection
	 */
	#[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'alternate_of')]
	#[ORM\OrderBy(['dateCreation' => 'DESC'])]
	private $alternates;

	/**
	 * @var \Doctrine\Common\Collections\Collection
	 */
	#[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'duplicate_of')]
	#[ORM\OrderBy(['dateCreation' => 'DESC'])]
	private $duplicates;

	/**
	 * @var \App\Entity\Pack
	 */
	#[ORM\ManyToOne(targetEntity: Pack::class, inversedBy: 'cards')]
	#[ORM\JoinColumn(name: 'pack_id', referencedColumnName: 'id')]
	private $pack;

	/**
	 * @var \App\Entity\Type
	 */
	#[ORM\ManyToOne(targetEntity: Type::class, inversedBy: 'cards')]
	#[ORM\JoinColumn(name: 'type_id', referencedColumnName: 'id')]
	private $type;

	/**
	 * @var \App\Entity\Faction
	 */
	#[ORM\ManyToOne(targetEntity: Faction::class, inversedBy: 'cards')]
	#[ORM\JoinColumn(name: 'faction_id', referencedColumnName: 'id')]
	private $faction;

	/**
	 * @var \App\Entity\Faction
	 */
	#[ORM\ManyToOne(targetEntity: Faction::class)]
	#[ORM\JoinColumn(name: 'faction2_id', referencedColumnName: 'id')]
	private $faction2;

	/**
	 * @var \App\Entity\Faction
	 */
	#[ORM\ManyToOne(targetEntity: Faction::class)]
	#[ORM\JoinColumn(name: 'faction3_id', referencedColumnName: 'id')]
	private $faction3;

		/**
	 * @var \App\Entity\Subtype
	 */
	#[ORM\ManyToOne(targetEntity: Subtype::class, inversedBy: 'cards')]
	#[ORM\JoinColumn(name: 'subtype_id', referencedColumnName: 'id')]
	private $subtype;

	/**
	 * @var \App\Entity\Card
	 */
	#[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'linked_to')]
	private $linked_from;

	/**
	 * @var \App\Entity\Card
	 */
	#[ORM\ManyToOne(targetEntity: Card::class, inversedBy: 'linked_from')]
	#[ORM\JoinColumn(name: 'linked_id', referencedColumnName: 'id')]
	private $linked_to;

	/**
	 * @var \App\Entity\Card
	 */
	#[ORM\ManyToOne(targetEntity: Card::class, inversedBy: 'alternates')]
	#[ORM\JoinColumn(name: 'alternate_id', referencedColumnName: 'id')]
	private $alternate_of;

		/**
	 * @var \App\Entity\Card
	 */
	#[ORM\ManyToOne(targetEntity: Card::class, inversedBy: 'duplicates')]
	#[ORM\JoinColumn(name: 'duplicate_id', referencedColumnName: 'id')]
	private $duplicate_of;

	/**
	* @var \App\Entity\Encounter
	*/
	#[ORM\ManyToOne(targetEntity: Encounter::class, inversedBy: 'cards')]
	#[ORM\JoinColumn(name: 'encounter_id', referencedColumnName: 'id')]
	private $encounter;

	/**
	 * Constructor
	 */
	public function __construct()
	{
	  $this->reviews = new \Doctrine\Common\Collections\ArrayCollection();
		$this->alternates = new \Doctrine\Common\Collections\ArrayCollection();
		$this->duplicates = new \Doctrine\Common\Collections\ArrayCollection();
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
	 * Set position
	 *
	 * @param integer $position
	 *
	 * @return Card
	 */
	public function setPosition($position)
	{
		$this->position = $position;

		return $this;
	}

	/**
	 * Get position
	 *
	 * @return integer
	 */
	public function getPosition()
	{
		return $this->position;
	}

	/**
	 * Set encounter position
	 *
	 * @param integer $encounterPosition
	 *
	 * @return Card
	 */
	public function setEncounterPosition($encounterPosition)
	{
		$this->encounterPosition = $encounterPosition;

		return $this;
	}

	/**
	 * Get encounter position
	 *
	 * @return integer
	 */
	public function getEncounterPosition()
	{
		return $this->encounterPosition;
	}



	/**
	 * Set code
	 *
	 * @param string $code
	 *
	 * @return Card
	 */
	public function setCode($code)
	{
		$this->code = $code;

		return $this;
	}

	/**
	 * Get code
	 *
	 * @return string
	 */
	public function getCode()
	{
		return $this->code;
	}

	/**
	 * Set name
	 *
	 * @param string $name
	 *
	 * @return Card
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
	 * Set realName
	 *
	 * @param string $realname
	 *
	 * @return Card
	 */
	public function setRealName($realName)
	{
		$this->realName = $realName;

		return $this;
	}

	/**
	 * Get realName
	 *
	 * @return string
	 */
	public function getRealName()
	{
		return $this->realName;
	}

	 /**
	 * Set backName
	 *
	 * @param string $backName
	 *
	 * @return Card
	 */
	public function setBackName($backName)
	{
		$this->backName = $backName;

		return $this;
	}

	/**
	 * Get backName
	 *
	 * @return string
	 */
	public function getBackName()
	{
		return $this->backName;
	}


		/**
	 * Set subname
	 *
	 * @param string $subname
	 *
	 * @return Card
	 */
	public function setSubname($subname)
	{
		$this->subname = $subname;

		return $this;
	}

	/**
	 * Get subname
	 *
	 * @return string
	 */
	public function getSubname()
	{
		return $this->subname;
	}

	/**
	 * Set cost
	 *
	 * @param integer $cost
	 *
	 * @return Card
	 */
	public function setCost($cost)
	{
		$this->cost = $cost;

		return $this;
	}

	/**
	 * Get cost
	 *
	 * @return integer
	 */
	public function getCost()
	{
		return $this->cost;
	}

	/**
	 * Set customizationText
	 *
	 * @param string $customizationText
	 *
	 * @return Card
	 */
	public function setCustomizationText($customizationText)
	{
		$this->customizationText = $customizationText;

		return $this;
	}

	/**
	 * Get customizationText
	 *
	 * @return string
	 */
	public function getCustomizationText()
	{
		return $this->customizationText;
	}


	/**
	 * Set customizationChange
	 *
	 * @param string $customizationChange
	 *
	 * @return Card
	 */
	public function setCustomizationChange($customizationChange)
	{
		$this->customizationChange = $customizationChange;

		return $this;
	}

	/**
	 * Get customizationText
	 *
	 * @return string
	 */
	public function getCustomizationChange()
	{
		return $this->customizationChange;
	}

	/**
	 * Set text
	 *
	 * @param string $text
	 *
	 * @return Card
	 */
	public function setText($text)
	{
		$this->text = $text;

		return $this;
	}

	/**
	 * Get text
	 *
	 * @return string
	 */
	public function getText()
	{
		return $this->text;
	}


	 /**
	 * Set real text
	 *
	 * @param string $text
	 *
	 * @return Card
	 */
	public function setRealText($text)
	{
		$this->realText = $text;

		return $this;
	}

	/**
	 * Get real text
	 *
	 * @return string
	 */
	public function getRealText()
	{
		return $this->realText;
	}

		/**
	 * Set backText
	 *
	 * @param string $backText
	 *
	 * @return Card
	 */
	public function setBackText($backText)
	{
		$this->backText = $backText;

		return $this;
	}

	/**
	 * Get backText
	 *
	 * @return string
	 */
	public function getBackText()
	{
		return $this->backText;
	}


	/**
	 * Set dateCreation
	 *
	 * @param \DateTime $dateCreation
	 *
	 * @return Card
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
	 * @return Card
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
	 * Set errataDate
	 *
	 * @param \Date $errataDate
	 *
	 * @return Card
	 */
	public function setErrataDate($errataDate)
	{
		$this->errataDate = $errataDate;

		return $this;
	}

	/**
	 * Get dateUpdate
	 *
	 * @return \Date
	 */
	public function getErrataDate()
	{
		return $this->errataDate;
	}

	/**
	 * Set quantity
	 *
	 * @param integer $quantity
	 *
	 * @return Card
	 */
	public function setQuantity($quantity)
	{
		$this->quantity = $quantity;

		return $this;
	}

	/**
	 * Get quantity
	 *
	 * @return integer
	 */
	public function getQuantity()
	{
		return $this->quantity;
	}

	/**
	 * Set health
	 *
	 * @param integer $health
	 *
	 * @return Card
	 */
	public function setHealth($health)
	{
		$this->health = $health;

		return $this;
	}

	/**
	 * Get health
	 *
	 * @return integer
	 */
	public function getHealth()
	{
		return $this->health;
	}


	/**
	 * Set healthPerInvestigator
	 *
	 * @param boolean $healthPerInvestigator
	 *
	 * @return Card
	 */
	public function setHealthPerInvestigator($healthPerInvestigator)
	{
		$this->healthPerInvestigator = $healthPerInvestigator;

		return $this;
	}

	/**
	 * Get healthPerInvestigator
	 *
	 * @return boolean
	 */
	public function getHealthPerInvestigator()
	{
		return $this->healthPerInvestigator;
	}


	/**
	 * Set sanity
	 *
	 * @param integer $sanity
	 *
	 * @return Card
	 */
	public function setSanity($sanity)
	{
		$this->sanity = $sanity;

		return $this;
	}

	/**
	 * Get sanity
	 *
	 * @return integer
	 */
	public function getSanity()
	{
		return $this->sanity;
	}


	/**
	 * Set enemy fight
	 *
	 * @param integer $enemyFight
	 *
	 * @return Card
	 */
	public function setEnemyFight($enemyFight)
	{
		$this->enemyFight = $enemyFight;

		return $this;
	}

	/**
	 * Get enemyFight
	 *
	 * @return integer
	 */
	public function getEnemyFight()
	{
		return $this->enemyFight;
	}


	/**
	 * Set enemy Evade
	 *
	 * @param integer $enemyEvade
	 *
	 * @return Card
	 */
	public function setEnemyEvade($enemyEvade)
	{
		$this->enemyEvade = $enemyEvade;

		return $this;
	}

	/**
	 * Get enemyEvade
	 *
	 * @return integer
	 */
	public function getEnemyEvade()
	{
		return $this->enemyEvade;
	}


	/**
	 * Set damage health
	 *
	 * @param integer $enemyDamage
	 *
	 * @return Card
	 */
	public function setEnemyDamage($enemyDamage)
	{
		$this->enemyDamage = $enemyDamage;

		return $this;
	}

	/**
	 * Get damageHealth
	 *
	 * @return integer
	 */
	public function getEnemyDamage()
	{
		return $this->enemyDamage;
	}


	/**
	 * Set damage sanity
	 *
	 * @param integer $enemyHorror
	 *
	 * @return Card
	 */
	public function setEnemyHorror($enemyHorror)
	{
		$this->enemyHorror = $enemyHorror;

		return $this;
	}

	/**
	 * Get damageSanity
	 *
	 * @return integer
	 */
	public function getEnemyHorror()
	{
		return $this->enemyHorror;
	}



	/**
	 * Set victory
	 *
	 * @param integer $victory
	 *
	 * @return Card
	 */
	public function setVictory($victory)
	{
		$this->victory = $victory;

		return $this;
	}

	/**
	 * Get victory
	 *
	 * @return integer
	 */
	public function getVictory()
	{
		return $this->victory;
	}



	/**
	 * Set vengeance
	 *
	 * @param integer $vengeance
	 *
	 * @return Card
	 */
	public function setVengeance($vengeance)
	{
		$this->vengeance = $vengeance;

		return $this;
	}

	/**
	 * Get vengeance
	 *
	 * @return integer
	 */
	public function getVengeance()
	{
		return $this->vengeance;
	}



	/**
	 * Set deckLimit
	 *
	 * @param integer $deckLimit
	 *
	 * @return Card
	 */
	public function setDeckLimit($deckLimit)
	{
		$this->deckLimit = $deckLimit;

		return $this;
	}

	/**
	 * Get deckLimit
	 *
	 * @return integer
	 */
	public function getDeckLimit()
	{
		return $this->deckLimit;
	}

	/**
	 * Set skillWillpower
	 *
	 * @param integer $skillWillpower
	 *
	 * @return Card
	 */
	public function setSkillWillpower($skillWillpower)
	{
		$this->skillWillpower = $skillWillpower;

		return $this;
	}

	/**
	 * Get skillWillpower
	 *
	 * @return integer
	 */
	public function getSkillWillpower()
	{
		return $this->skillWillpower;
	}

		/**
	 * Set skillIntellect
	 *
	 * @param integer $skillIntellect
	 *
	 * @return Card
	 */
	public function setSkillIntellect($skillIntellect)
	{
		$this->skillIntellect = $skillIntellect;

		return $this;
	}

	/**
	 * Get skillIntellect
	 *
	 * @return integer
	 */
	public function getSkillIntellect()
	{
		return $this->skillIntellect;
	}


		/**
	 * Set skillCombat
	 *
	 * @param integer $skillCombat
	 *
	 * @return Card
	 */
	public function setSkillCombat($skillCombat)
	{
		$this->skillCombat = $skillCombat;

		return $this;
	}

	/**
	 * Get skillCombat
	 *
	 * @return integer
	 */
	public function getSkillCombat()
	{
		return $this->skillCombat;
	}


		/**
	 * Set skillAgility
	 *
	 * @param integer $skillAgility
	 *
	 * @return Card
	 */
	public function setSkillAgility($skillAgility)
	{
		$this->skillAgility = $skillAgility;

		return $this;
	}

	/**
	 * Get skillAgility
	 *
	 * @return integer
	 */
	public function getSkillAgility()
	{
		return $this->skillAgility;
	}

		/**
	 * Set skillWild
	 *
	 * @param integer $skillWild
	 *
	 * @return Card
	 */
	public function setSkillWild($skillWild)
	{
		$this->skillWild = $skillWild;

		return $this;
	}

	/**
	 * Get skillWild
	 *
	 * @return integer
	 */
	public function getSkillWild()
	{
		return $this->skillWild;
	}

	/**
	 * Set xp
	 *
	 * @param integer $xp
	 *
	 * @return Card
	 */
	public function setXp($xp)
	{
		$this->xp = $xp;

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
	 * Set shroud
	 *
	 * @param integer $shroud
	 *
	 * @return Card
	 */
	public function setShroud($shroud)
	{
		$this->shroud = $shroud;

		return $this;
	}

	/**
	 * Get shroud
	 *
	 * @return integer
	 */
	public function getShroud()
	{
		return $this->shroud;
	}




	/**
	 * Set clues
	 *
	 * @param integer $clues
	 *
	 * @return Card
	 */
	public function setClues($clues)
	{
		$this->clues = $clues;

		return $this;
	}

	/**
	 * Get clues
	 *
	 * @return integer
	 */
	public function getClues()
	{
		return $this->clues;
	}



	/**
	 * Set cluesFixed
	 *
	 * @param boolean $cluesFixed
	 *
	 * @return Card
	 */
	public function setCluesFixed($cluesFixed)
	{
		$this->cluesFixed = $cluesFixed;

		return $this;
	}

	/**
	 * Get cluesFixed
	 *
	 * @return boolean
	 */
	public function getCluesFixed()
	{
		return $this->cluesFixed;
	}



	/**
	 * Set doom
	 *
	 * @param integer $doom
	 *
	 * @return Card
	 */
	public function setDoom($doom)
	{
		$this->doom = $doom;

		return $this;
	}

	/**
	 * Get doom
	 *
	 * @return integer
	 */
	public function getDoom()
	{
		return $this->doom;
	}





	/**
	 * Set traits
	 *
	 * @param string $traits
	 *
	 * @return Card
	 */
	public function setTraits($traits)
	{
		$this->traits = $traits;

		return $this;
	}

	/**
	 * Get real traits
	 *
	 * @return string
	 */
	public function getRealTraits()
	{
		return $this->realTraits;
	}

	/**
	 * Set traits
	 *
	 * @param string $traits
	 *
	 * @return Card
	 */
	public function setRealTraits($traits)
	{
		$this->realTraits = $traits;

		return $this;
	}

	/**
	 * Get traits
	 *
	 * @return string
	 */
	public function getTraits()
	{
		return $this->traits;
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
	 * Set traits
	 *
	 * @param string $tags
	 *
	 * @return Card
	 */
	public function setTags($tags)
	{
		$this->tags = $tags;

		return $this;
	}

	/**
	 * Set deckRequirements
	 *
	 * @param string $deckRequirements
	 *
	 * @return Card
	 */
	public function setDeckRequirements($deckRequirements)
	{
		$this->deckRequirements = $deckRequirements;

		return $this;
	}

	/**
	 * Get deckRequirements
	 *
	 * @return string
	 */
	public function getDeckRequirements()
	{
		return $this->deckRequirements;
	}


	/**
	 * Set deckOptions
	 *
	 * @param string $deckOptions
	 *
	 * @return Card
	 */
	public function setDeckOptions($deckOptions)
	{
		$this->deckOptions = $deckOptions;
		return $this;
	}

	/**
	 * Get deckOptions
	 *
	 * @return string
	 */
	public function getDeckOptions()
	{
		return $this->deckOptions;
	}


	/**
	 * Set customizationOptions
	 *
	 * @param string $customizationOptions
	 *
	 * @return Card
	 */
	public function setCustomizationOptions($customizationOptions)
	{
		$this->customizationOptions = $customizationOptions;
		return $this;
	}

	/**
	 * Get customizationOptions
	 *
	 * @return string
	 */
	public function getCustomizationOptions()
	{
		return $this->customizationOptions;
	}

		/**
	 * Set restrictions
	 *
	 * @param string $restrictions
	 *
	 * @return Card
	 */
	public function setRestrictions($restrictions)
	{
		$this->restrictions = $restrictions;

		return $this;
	}

	/**
	 * Get restrictions
	 *
	 * @return string
	 */
	public function getRestrictions()
	{
		return $this->restrictions;
	}

		/**
	 * Set slot
	 *
	 * @param string $slot
	 *
	 * @return Card
	 */
	public function setSlot($slot)
	{
		$this->slot = $slot;

		return $this;
	}

	/**
	 * Get slot
	 *
	 * @return string
	 */
	public function getSlot()
	{
		return $this->slot;
	}


	/**
	 * Set stage
	 *
	 * @param integer $stage
	 *
	 * @return Card
	 */
	public function setStage($stage)
	{
		$this->stage = $stage;

		return $this;
	}

	/**
	 * Get stage
	 *
	 * @return integer
	 */
	public function getStage()
	{
		return $this->stage;
	}


	/**
	 * Set flavor
	 *
	 * @param string $flavor
	 *
	 * @return Card
	 */
	public function setFlavor($flavor)
	{
		$this->flavor = $flavor;

		return $this;
	}

	/**
	 * Get flavor
	 *
	 * @return string
	 */
	public function getFlavor()
	{
		return $this->flavor;
	}



	 /**
	 * Set backFlavor
	 *
	 * @param string $backFlavor
	 *
	 * @return Card
	 */
	public function setBackFlavor($backFlavor)
	{
		$this->backFlavor = $backFlavor;

		return $this;
	}

	/**
	 * Get backFlavor
	 *
	 * @return string
	 */
	public function getBackFlavor()
	{
		return $this->backFlavor;
	}

	/**
	 * Set illustrator
	 *
	 * @param string $illustrator
	 *
	 * @return Card
	 */
	public function setIllustrator($illustrator)
	{
		$this->illustrator = $illustrator;

		return $this;
	}

	/**
	 * Get illustrator
	 *
	 * @return string
	 */
	public function getIllustrator()
	{
		return $this->illustrator;
	}

	/**
	 * Set isUnique
	 *
	 * @param boolean $isUnique
	 *
	 * @return Card
	 */
	public function setIsUnique($isUnique)
	{
		$this->isUnique = $isUnique;

		return $this;
	}

	/**
	 * Get isUnique
	 *
	 * @return boolean
	 */
	public function getIsUnique()
	{
		return $this->isUnique;
	}

	/**
	 * Set exile
	 *
	 * @param boolean $exile
	 *
	 * @return Card
	 */
	public function setExile($exile)
	{
		$this->exile = $exile;

		return $this;
	}

	/**
	 * Get exile
	 *
	 * @return boolean
	 */
	public function getExile()
	{
		return $this->exile;
	}

	/**
	 * Set hidden
	 *
	 * @param boolean $hidden
	 *
	 * @return Card
	 */
	public function setHidden($hidden)
	{
		$this->hidden = $hidden;

		return $this;
	}

	/**
	 * Get hidden
	 *
	 * @return boolean
	 */
	public function getHidden()
	{
		return $this->hidden;
	}

	/**
	 * Set permanent
	 *
	 * @param boolean $permanent
	 *
	 * @return Card
	 */
	public function setPermanent($permanent)
	{
		$this->permanent = $permanent;

		return $this;
	}

	/**
	 * Get permanent
	 *
	 * @return boolean
	 */
	public function getPermanent()
	{
		return $this->permanent;
	}


	/**
	 * Set Exceptional
	 *
	 * @param boolean $exceptional
	 *
	 * @return Card
	 */
	public function setExceptional($exceptional)
	{
		$this->exceptional = $exceptional;

		return $this;
	}

	/**
	 * Get exceptional
	 *
	 * @return boolean
	 */
	public function getExceptional()
	{
		return $this->exceptional;
	}


	/**
	 * Set doubleSided
	 *
	 * @param boolean $doubleSided
	 *
	 * @return Card
	 */
	public function setDoubleSided($doubleSided)
	{
		$this->doubleSided = $doubleSided;

		return $this;
	}

	/**
	 * Get doubleSided
	 *
	 * @return boolean
	 */
	public function getDoubleSided()
	{
		return $this->doubleSided;
	}


	/**
	 * Set octgnId
	 *
	 * @param boolean $octgnId
	 *
	 * @return Card
	 */
	public function setOctgnId($octgnId)
	{
		$this->octgnId = $octgnId;

		return $this;
	}

	/**
	 * Get octgnId
	 *
	 * @return boolean
	 */
	public function getOctgnId($part=0)
	{
		if ($part){
			$parts = explode(":", $this->octgnId);
			if (isset($parts[$part-1])){
				return $parts[$part-1];
			}
			return "";
		} else {
			return $this->octgnId;
		}
	}

	/**
	 * Add review
	 *
	 * @param \App\Entity\Review $review
	 *
	 * @return Card
	 */
	public function addReview(\App\Entity\Review $review)
	{
		$this->reviews[] = $review;

		return $this;
	}

	/**
	 * Remove review
	 *
	 * @param \App\Entity\Review $review
	 */
	public function removeReview(\App\Entity\Review $review)
	{
		$this->reviews->removeElement($review);
	}

	/**
	 * Get reviews
	 *
	 * @return \Doctrine\Common\Collections\Collection
	 */
	public function getReviews()
	{
		return $this->reviews;
	}


	/**
	 * Add alternates
	 *
	 * @param \App\Entity\Card $alternate
	 *
	 * @return Card
	 */
	public function addAlternate(\App\Entity\Card $alternate)
	{
		$this->alternates[] = $alternate;

		return $this;
	}

	/**
	 * Remove alternates
	 *
	 * @param \App\Entity\Card $alternate
	 */
	public function removeAlternate(\App\Entity\Card $alternate)
	{
		$this->alternates->removeElement($alternate);
	}

	/**
	 * Get alternates
	 *
	 * @return \Doctrine\Common\Collections\Collection
	 */
	public function getAlternates()
	{
		return $this->alternates;
	}

/**
	 * Add duplicates
	 *
	 * @param \App\Entity\Card $duplicate
	 *
	 * @return Card
	 */
	public function addDuplicate(\App\Entity\Card $duplicate)
	{
		$this->duplicates[] = $duplicate;

		return $this;
	}

	/**
	 * Remove duplicates
	 *
	 * @param \App\Entity\Card $duplicate
	 */
	public function removeDuplicates(\App\Entity\Card $duplicate)
	{
		$this->duplicates->removeElement($duplicate);
	}

	/**
	 * Get duplicates
	 *
	 * @return \Doctrine\Common\Collections\Collection
	 */
	public function getDuplicates()
	{
		return $this->duplicates;
	}


	/**
	 * Set pack
	 *
	 * @param \App\Entity\Pack $pack
	 *
	 * @return Card
	 */
	public function setPack(?\App\Entity\Pack $pack = null)
	{
		$this->pack = $pack;

		return $this;
	}

	/**
	 * Get pack
	 *
	 * @return \App\Entity\Pack
	 */
	public function getPack()
	{
		return $this->pack;
	}

	/**
	 * Set type
	 *
	 * @param \App\Entity\Type $type
	 *
	 * @return Card
	 */
	public function setType(?\App\Entity\Type $type = null)
	{
		$this->type = $type;

		return $this;
	}

	/**
	 * Get type
	 *
	 * @return \App\Entity\Type
	 */
	public function getType()
	{
		return $this->type;
	}

		/**
	 * Set subtype
	 *
	 * @param \App\Entity\Subtype $subtype
	 *
	 * @return Card
	 */
	public function setSubtype(?\App\Entity\Subtype $subtype = null)
	{
		$this->subtype = $subtype;

		return $this;
	}

	/**
	 * Get subtype
	 *
	 * @return \App\Entity\Subtype
	 */
	public function getSubtype()
	{
		return $this->subtype;
	}

	/**
	 * Set faction
	 *
	 * @param \App\Entity\Faction $faction
	 *
	 * @return Card
	 */
	public function setFaction(?\App\Entity\Faction $faction = null)
	{
		$this->faction = $faction;

		return $this;
	}

	/**
	 * Get faction
	 *
	 * @return \App\Entity\Faction
	 */
	public function getFaction()
	{
		return $this->faction;
	}

	/**
	 * Set faction2
	 *
	 * @param \App\Entity\Faction $faction2
	 *
	 * @return Card
	 */
	public function setFaction2(?\App\Entity\Faction $faction2 = null)
	{
		$this->faction2 = $faction2;

		return $this;
	}

	/**
	 * Get faction2
	 *
	 * @return \App\Entity\Faction
	 */
	public function getFaction2()
	{
		return $this->faction2;
	}


	/**
	 * Set faction3
	 *
	 * @param \App\Entity\Faction $faction3
	 *
	 * @return Card
	 */
	public function setFaction3(?\App\Entity\Faction $faction3 = null)
	{
		$this->faction3 = $faction3;

		return $this;
	}

	/**
	 * Get faction3
	 *
	 * @return \App\Entity\Faction
	 */
	public function getFaction3()
	{
		return $this->faction3;
	}


		/**
	 * set linkedTo
	 *
	 * @param \App\Entity\Card $card
	 *
	 * @return Card
	 */
	public function setLinkedTo(?\App\Entity\Card $linkedTo = null)
	{
		$this->linked_to = $linkedTo;
		return $this;
	}

	/**
	 * Get linkedTo
	 *
	 * @return \App\Entity\Card
	 */
	public function getLinkedTo()
	{
		return $this->linked_to;
	}

	/**
	 * set alternateOf
	 *
	 * @param \App\Entity\Card $card
	 *
	 * @return Card
	 */
	public function setAlternateOf(?\App\Entity\Card $alternateOf = null)
	{
		$this->alternate_of = $alternateOf;
		return $this;
	}

	/**
	 * Get alternateOf
	 *
	 * @return \App\Entity\Card
	 */
	public function getAlternateOf()
	{
		return $this->alternate_of;
	}

	/**
	 * set duplicateOf
	 *
	 * @param \App\Entity\Card $card
	 *
	 * @return Card
	 */
	public function setDuplicateOf(?\App\Entity\Card $duplicateOf = null)
	{
		$this->duplicate_of = $duplicateOf;
		return $this;
	}

	/**
	 * Get duplicateOf
	 *
	 * @return \App\Entity\Card
	 */
	public function getDuplicateOf()
	{
		return $this->duplicate_of;
	}

	 /**
	 * set Encounter
	 *
	 * @param \App\Entity\Encounter $encounter
	 *
	 * @return Card
	 */
	public function setEncounter(?\App\Entity\Encounter $encounter = null)
	{
		$this->encounter = $encounter;

		return $this;
	}

	/**
	 * Get encounter
	 *
	 * @return \App\Entity\Encounter
	 */
	public function getEncounter()
	{
		return $this->encounter;
	}

	/*
	* I18N vars
	*/
	#[Gedmo\Locale]
	private $locale = 'en';

	public function setTranslatableLocale($locale)
	{
		$this->locale = $locale;
	}

	/**
	 * Add linkedFrom
	 *
	 * @param \App\Entity\Card $linkedFrom
	 *
	 * @return Card
	 */
	public function addLinkedFrom(\App\Entity\Card $linkedFrom)
	{
		$this->linked_from[] = $linkedFrom;

		return $this;
	}

	/**
	 * Remove linkedFrom
	 *
	 * @param \App\Entity\Card $linkedFrom
	 */
	public function removeLinkedFrom(\App\Entity\Card $linkedFrom)
	{
		$this->linked_from->removeElement($linkedFrom);
	}

	/**
	 * Get linkedFrom
	 *
	 * @return \Doctrine\Common\Collections\Collection
	 */
	public function getLinkedFrom()
	{
		return $this->linked_from;
	}
	/**
	 * @var boolean
	 */
	#[ORM\Column(name: 'myriad', type: 'boolean', nullable: true)]
	private $myriad = false;

	/**
	 * @var String
	 */
	#[ORM\Column(name: 'bonded_to', type: 'string', length: 1024, nullable: true)]
	private $bondedTo;

	/**
	 * @var Integer
	 */
	#[ORM\Column(name: 'bonded_count', type: 'smallint', nullable: true)]
	private $bondedCount;

	/**
	 * Set myriad
	 *
	 * @param boolean $myriad
	 *
	 * @return Card
	 */
	public function setMyriad($myriad)
	{
		$this->myriad = $myriad;

		return $this;
	}

	/**
	 * Get myriad
	 *
	 * @return boolean
	 */
	public function getMyriad()
	{
		return $this->myriad;
	}

	/**
	 * Set bondedTo
	 *
	 * @param $realName
	 *
	 * @return Card
	 */
	public function setBondedTo($realName)
	{
		$this->bondedTo = $realName;

		return $this;
	}

	/**
	 * Get bondedTo
	 *
	 * @return string
	 */
	public function getBondedTo()
	{
		return $this->bondedTo;
	}

		/**
	 * Set bondedCount
	 *
	 * @param $count
	 *
	 * @return Card
	 */
	public function setBondedCount($count)
	{
		$this->bondedCount = $count;

		return $this;
	}

	/**
	 * Get bondedCount
	 *
	 * @return integer
	 */
	public function getBondedCount()
	{
		return $this->bondedCount;
	}
    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private $realSlot;


    /**
     * Set realSlot.
     *
     * @param string $realSlot
     *
     * @return Card
     */
    public function setRealSlot($realSlot)
    {
        $this->realSlot = $realSlot;

        return $this;
    }

    /**
     * Get realSlot.
     *
     * @return string
     */
    public function getRealSlot()
    {
        return $this->realSlot;
    }
}
