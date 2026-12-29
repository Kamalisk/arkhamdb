<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'decklistslot')]
class Decklistslot implements \App\Model\SlotInterface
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
     * @var \App\Entity\Decklist
     */
    #[ORM\ManyToOne(targetEntity: Decklist::class, inversedBy: 'slots')]
    #[ORM\JoinColumn(name: 'decklist_id', referencedColumnName: 'id')]
    private $decklist;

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
     * @return Decklistslot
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
     * Set decklist
     *
     * @param \App\Entity\Decklist $decklist
     *
     * @return Decklistslot
     */
    public function setDecklist(?\App\Entity\Decklist $decklist = null)
    {
        $this->decklist = $decklist;

        return $this;
    }

    /**
     * Get decklist
     *
     * @return \App\Entity\Decklist
     */
    public function getDecklist()
    {
        return $this->decklist;
    }

    /**
     * Set card
     *
     * @param \App\Entity\Card $card
     *
     * @return Decklistslot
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
