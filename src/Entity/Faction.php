<?php

namespace App\Entity;

use App\Repository\FactionRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity(repositoryClass: FactionRepository::class)]
#[ORM\Table(name: 'faction')]
#[ORM\UniqueConstraint(name: 'faction_code_idx', columns: ['code'])]
#[Gedmo\TranslationEntity(class: Translation::class)]
class Faction implements \Gedmo\Translatable\Translatable
{
	public function serialize() {
		return [
				'code' => $this->code,
				'name' => $this->name,
				'is_primary' => $this->isPrimary,
				'octgn_id' => $this->octgnId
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
     * @var boolean
     */
    #[ORM\Column(name: 'is_primary', type: 'boolean')]
    private $isPrimary;

    /**
     * @var string
     */
    #[ORM\Column(name: 'octgn_id', type: 'string', nullable: true)]
    private $octgnId;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'faction')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private $cards;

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
     * @return Faction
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
     * @return Faction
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
     * Set isPrimary
     *
     * @param boolean $isPrimary
     *
     * @return Faction
     */
    public function setIsPrimary($isPrimary)
    {
        $this->isPrimary = $isPrimary;

        return $this;
    }

    /**
     * Get isPrimary
     *
     * @return boolean
     */
    public function getIsPrimary()
    {
        return $this->isPrimary;
    }

    /**
     * Set octgnId
     *
     * @param string $octgnId
     *
     * @return Faction
     */
    public function setOctgnId($octgnId)
    {
        $this->octgnId = $octgnId;

        return $this;
    }

    /**
     * Get octgnId
     *
     * @return string
     */
    public function getOctgnId()
    {
        return $this->octgnId;
    }

    /**
     * Add card
     *
     * @param \App\Entity\Card $card
     *
     * @return Faction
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
