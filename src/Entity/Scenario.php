<?php 

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'scenario')]
#[ORM\UniqueConstraint(name: 'scenario_code_idx', columns: ['code'])]
class Scenario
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
    private $name;
    
     /**
     * @var \App\Entity\Campaign
     */
    #[ORM\ManyToOne(targetEntity: Campaign::class, inversedBy: 'scenarios')]
    #[ORM\JoinColumn(name: 'campaign_id', referencedColumnName: 'id')]
    private $campaign;
		
		 /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToMany(targetEntity: Encounter::class, inversedBy: 'scenarios')]
    private $encounters;


    /**
     * @var integer
     */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private $position;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Userscenario::class, mappedBy: 'scenario')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private $user_scenarios;

		
		/**
     * Add campaign
     *
     * @param \App\Entity\Campaign $campaign
     *
     * @return Scenario
     */
    public function setCampaign(\App\Entity\Campaign $campaign)
    {
        $this->campaign = $campaign;
        return $this;
    }

    /**
     * Get campaigns
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCampaign()
    {
        return $this->campaign;
    }
    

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
     * Set code
     *
     * @param string $code
     *
     * @return Pack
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
     * @return Pack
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
     * Set position
     *
     * @param integer $position
     *
     * @return Pack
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
     * Add Encounter
     *
     * @param \App\Entity\Encounter $encounter
     *
     * @return Type
     */
    public function addEncounter(\App\Entity\Encounter $encounter)
    {
        $this->encounters[] = $encounter;

        return $this;
    }

    /**
     * Remove Encounter
     *
     * @param \App\Entity\Encounter $encounter
     */
    public function removeEncounter(\App\Entity\Encounter $encounter)
    {
        $this->encounter->removeElement($encounter);
    }

    /**
     * Get Encounter
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getEncounters()
    {
        return $this->encounters;
    }
}
