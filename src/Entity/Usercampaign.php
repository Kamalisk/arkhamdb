<?php 

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'user_campaign')]
class Usercampaign
{
	public function serialize() {
		return [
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
    #[ORM\Column(type: 'string', length: 1024)]
    private $name;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Userscenario::class, mappedBy: 'user_campaigns')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private $user_scenarios;

    /**
     * @var \App\Entity\User
     */
    #[ORM\ManyToOne(targetEntity: User::class)] // the old YAML wrongly named User#decks as the inverse side
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    private $user;


    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Deck::class, mappedBy: 'usercampaign', cascade: ['remove'])]
    #[ORM\OrderBy(['dateUpdate' => 'DESC'])]
    private $decks;

    /**
     * Constructor
     */
    public function __construct()
    {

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
     * Set user
     *
     * @param \App\Entity\User $user
     *
     * @return Campaign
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
     * Add deck
     *
     * @param \App\Entity\Deck $deck
     *
     * @return User
     */
    public function addDeck(\App\Entity\Deck $deck)
    {
        $this->decks[] = $deck;
        return $this;
    }

    /**
     * Remove deck
     *
     * @param \App\Entity\Deck $deck
     */
    public function removeDeck(\App\Entity\Deck $deck)
    {
        $this->decks->removeElement($deck);
    }

    /**
     * Get decks
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getDecks()
    {
        return $this->decks;
    }

}
