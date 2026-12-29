<?php 

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity()]
#[ORM\Table(name: 'campaign')]
#[ORM\UniqueConstraint(name: 'campaign_code_idx', columns: ['code'])]
class Campaign
{
	public function serialize() {
		return [
				'code' => $this->code,
				'name' => $this->name,
				'cycle_code' => $this->cycle ? $this->cycle->getCode() : null,
				'size' => $this->size,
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
     * @var integer
     */
    #[ORM\Column(type: 'smallint')]
    private $size;

    /**
     * @var \App\Entity\Cycle
     */
    #[ORM\ManyToOne(targetEntity: Cycle::class, inversedBy: 'campaigns')]
    #[ORM\JoinColumn(name: 'cycle_id', referencedColumnName: 'id')]
    private $cycle;

		 /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Scenario::class, mappedBy: 'campaign')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private $scenarios;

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
     * Set size
     *
     * @param integer $size
     *
     * @return Pack
     */
    public function setSize($size)
    {
        $this->size = $size;

        return $this;
    }

    /**
     * Get size
     *
     * @return integer
     */
    public function getSize()
    {
        return $this->size;
    }


    /**
     * Set cycle
     *
     * @param \App\Entity\Cycle $cycle
     *
     * @return Pack
     */
    public function setCycle(?\App\Entity\Cycle $cycle = null)
    {
        $this->cycle = $cycle;

        return $this;
    }

    /**
     * Get cycle
     *
     * @return \App\Entity\Cycle
     */
    public function getCycle()
    {
        return $this->cycle;
    }
    

}
