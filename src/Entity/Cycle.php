<?php 

namespace App\Entity;

use App\Repository\CycleRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity(repositoryClass: CycleRepository::class)]
#[ORM\Table(name: 'cycle')]
#[ORM\UniqueConstraint(name: 'cycle_code_idx', columns: ['code'])]
#[Gedmo\TranslationEntity(class: Translation::class)]
class Cycle implements \Gedmo\Translatable\Translatable
{
	public function serialize() {
		return [
				'code' => $this->code,
				'name' => $this->name,
				'position' => $this->position,
				'size' => $this->size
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
     * @var integer
     */
    #[ORM\Column(type: 'smallint')]
    private $position;

    /**
     * @var integer
     */
    #[ORM\Column(type: 'smallint')]
    private $size;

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
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Pack::class, mappedBy: 'cycle')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private $packs;

    /**
     * @var \Doctrine\Common\Collections\Collection
     */
    #[ORM\OneToMany(targetEntity: Campaign::class, mappedBy: 'cycle')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private $campaigns;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->packs = new \Doctrine\Common\Collections\ArrayCollection();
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
     * @return Cycle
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
     * @return Cycle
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
     * @return Cycle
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
     * Set size
     *
     * @param integer $size
     *
     * @return Cycle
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
     * Set dateCreation
     *
     * @param \DateTime $dateCreation
     *
     * @return Cycle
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
     * @return Cycle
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
     * Add pack
     *
     * @param \App\Entity\Pack $pack
     *
     * @return Cycle
     */
    public function addPack(\App\Entity\Pack $pack)
    {
        $this->packs[] = $pack;

        return $this;
    }

    /**
     * Remove pack
     *
     * @param \App\Entity\Pack $pack
     */
    public function removePack(\App\Entity\Pack $pack)
    {
        $this->packs->removeElement($pack);
    }

    /**
     * Get packs
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getPacks()
    {
        return $this->packs;
    }
    
        /**
     * Add campaign
     *
     * @param \App\Entity\Campaign $campaign
     *
     * @return Cycle
     */
    public function addCampaign(\App\Entity\Campaign $campaign)
    {
        $this->campaigns[] = $campaign;

        return $this;
    }

    /**
     * Remove campaign
     *
     * @param \App\Entity\Campaign $campaign
     */
    public function removeCampaign(\App\Entity\Campaign $v)
    {
        $this->campaigns->removeElement($campaign);
    }

    /**
     * Get campaigns
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCampaigns()
    {
        return $this->campaigns;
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
