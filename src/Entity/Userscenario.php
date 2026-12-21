<?php 

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'user_scenario')]
class Userscenario
{
	protected $name;

	public function serialize() {
		return [
				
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
     * @var App\Entity\Scenario
     */
    #[ORM\ManyToOne(targetEntity: Scenario::class, inversedBy: 'user_scenarios')]
    #[ORM\JoinColumn(name: 'scenario_id', referencedColumnName: 'id')]
    private $scenario;
    
    
    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\ManyToOne(targetEntity: Usercampaign::class, inversedBy: 'user_scenarios')]
    #[ORM\JoinColumn(name: 'user_campaign_id', referencedColumnName: 'id')]
    private $user_campaigns;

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

}
