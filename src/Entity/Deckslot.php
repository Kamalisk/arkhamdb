<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'deckslot')]
class Deckslot implements \App\Model\SlotInterface
{
	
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
    private $quantity;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private $ignoreDeckLimit;


    /**
     * @var \App\Entity\Deck
     */
    #[ORM\ManyToOne(targetEntity: Deck::class, inversedBy: 'slots')]
    #[ORM\JoinColumn(name: 'deck_id', referencedColumnName: 'id')]
    private $deck;

    /**
     * @var \App\Entity\Card
     */
    #[ORM\ManyToOne(targetEntity: Card::class)]
    #[ORM\JoinColumn(name: 'card_id', referencedColumnName: 'id')]
    private $card;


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
     * Set quantity
     *
     * @param integer $quantity
     *
     * @return Deckslot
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
     * Set ignoreDeckLimit
     *
     * @param integer $ignoreDeckLimit
     *
     * @return Deckslot
     */
    public function setIgnoreDeckLimit($ignoreDeckLimit)
    {
        $this->ignoreDeckLimit = $ignoreDeckLimit;

        return $this;
    }

    /**
     * Get ignoreDeckLimit
     *
     * @return integer
     */
    public function getIgnoreDeckLimit()
    {
        return $this->ignoreDeckLimit;
    }
    
    
    /**
     * Set deck
     *
     * @param \App\Entity\Deck $deck
     *
     * @return Deckslot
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
     * Set card
     *
     * @param \App\Entity\Card $card
     *
     * @return Deckslot
     */
    public function setCard(?\App\Entity\Card $card = null)
    {
        $this->card = $card;

        return $this;
    }

    /**
     * Get card
     *
     * @return \App\Entity\Card
     */
    public function getCard()
    {
        return $this->card;
    }
}
