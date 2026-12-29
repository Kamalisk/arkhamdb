<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * Deckchange
 */
#[ORM\Entity()]
#[ORM\Table(name: 'deckchange')]
class Deckchange
{
    /**
     * @var integer
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    /**
     * @var \DateTime
     */
    #[ORM\Column(name: 'date_creation', type: 'datetime')]
    #[Gedmo\Timestampable(on: 'create')]
    private $dateCreation;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 1024)]
    private $variation;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private $meta;

    /**
     * @var boolean
     */
    #[ORM\Column(name: 'is_saved', type: 'boolean')]
    private $isSaved;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 8, nullable: true)]
    private $version;

    /**
     * @var \App\Entity\Deck
     */
    #[ORM\ManyToOne(targetEntity: Deck::class, inversedBy: 'changes')]
    #[ORM\JoinColumn(name: 'deck_id', referencedColumnName: 'id')]
    private $deck;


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
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return Deckchange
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
     * Set variation
     *
     * @param string $variation
     *
     * @return Deckchange
     */
    public function setVariation($variation)
    {
        $this->variation = $variation;

        return $this;
    }

    /**
     * Get variation
     *
     * @return string
     */
    public function getVariation()
    {
        return $this->variation;
    }

    /**
     * Set meta
     *
     * @param string $meta
     *
     * @return Deckchange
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
     * Set isSaved
     *
     * @param boolean $isSaved
     *
     * @return Deckchange
     */
    public function setIsSaved($isSaved)
    {
        $this->isSaved = $isSaved;

        return $this;
    }

    /**
     * Get isSaved
     *
     * @return boolean
     */
    public function getIsSaved()
    {
        return $this->isSaved;
    }

    /**
     * Set deck
     *
     * @param \App\Entity\Deck $deck
     *
     * @return Deckchange
     */
    public function setDeck(?\App\Entity\Deck $deck = null)
    {
        $this->deck = $deck;

        return $this;
    }

    /**
     * Get deck
     *
     * @return \App\Entity\Deck
     */
    public function getDeck()
    {
        return $this->deck;
    }

    /**
     * Set version
     *
     * @param string $version
     *
     * @return Deckchange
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
