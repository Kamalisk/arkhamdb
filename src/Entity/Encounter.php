<?php 

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity()]
#[ORM\Table(name: 'Encounter')]
#[ORM\UniqueConstraint(name: 'encounter_code_idx', columns: ['code'])]
#[Gedmo\TranslationEntity(class: Translation::class)]
class Encounter implements \Gedmo\Translatable\Translatable
{
	public function serialize() {
		return [
				'code' => $this->code,
				'name' => $this->name
		];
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
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'encounter')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private $cards;
    
     /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: Scenario::class, mappedBy: 'encounters')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private $scenarios;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->cards = new \Doctrine\Common\Collections\ArrayCollection();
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
     * Set code
     *
     * @param string $code
     *
     * @return Type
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
     * @return Type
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
     * Add card
     *
     * @param \App\Entity\Card $card
     *
     * @return Type
     */
    public function addCard(\App\Entity\Card $card)
    {
        $this->cards[] = $card;

        return $this;
    }

    /**
     * Remove card
     *
     * @param \App\Entity\Card $card
     */
    public function removeCard(\App\Entity\Card $card)
    {
        $this->cards->removeElement($card);
    }

    /**
     * Get cards
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCards()
    {
        return $this->cards;
    }

    /**
     * Add scenario.
     *
     * @param \App\Entity\Scenario $scenario
     *
     * @return Encounter
     */
    public function addScenario(\App\Entity\Scenario $scenario)
    {
        $this->scenarios[] = $scenario;

        return $this;
    }

    /**
     * Remove scenario.
     *
     * @param \App\Entity\Scenario $scenario
     *
     * @return boolean TRUE if this collection contained the specified element, FALSE otherwise.
     */
    public function removeScenario(\App\Entity\Scenario $scenario)
    {
        return $this->scenarios->removeElement($scenario);
    }

    /**
     * Get scenarios.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getScenarios()
    {
        return $this->scenarios;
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
}
