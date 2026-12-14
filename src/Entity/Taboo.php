<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * Mwl
 */
#[ORM\Entity()]
#[ORM\Table(name: 'taboo')]
class Taboo implements \JsonSerializable
{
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
	#[ORM\Column(type: 'string', length: 255)]
	private $name;

	/**
	 * @var \DateTime
	 */
	#[ORM\Column(name: 'date_start', type: 'date')]
	private $dateStart;

	/**
	 * @var \DateTime
	 */
	#[ORM\Column(name: 'date_update', type: 'date', nullable: true)]
	#[Gedmo\Timestampable(on: 'update')]
	private $dateUpdate;

	/**
	 * @var boolean
	 */
	#[ORM\Column(type: 'smallint', nullable: true)]
	private $active;

	/**
	 * @var string
	 */
	#[ORM\Column(type: 'text')]
	private $cards;

	/**
	 * Constructor
	 */
	public function __construct()
	{
			$this->active = false;
	}

	public function __toString()
	{
			return $this->name ?: '(unknown)';
	}

	public function jsonSerialize(): mixed
	{
		return [
				'id'            => $this->id,
				'code'          => $this->code,
				'name'          => $this->name,
				'active'        => $this->active,
				'date_start'    => $this->dateStart ? $this->dateStart->format('Y-m-d') : null,
				'date_update'    => $this->dateUpdate ? $this->dateUpdate->format('Y-m-d') : null,
				'cards'         => $this->cards,
		];
	}

	public function toString() {
		return $this->name;
	}

	public function serialize() {
		return [
				'id'            => $this->id,
				'code'          => $this->code,
				'name'          => $this->name,
				'active'        => $this->active,
				'date_start'    => $this->dateStart ? $this->dateStart->format('Y-m-d') : null,
				'date_update'    => $this->dateUpdate ? $this->dateUpdate->format('Y-m-d') : null,
				'cards'         => $this->cards,
		];
	}

	/**
	 * @return integer
	 */
	public function getId()
	{
			return $this->id;
	}

	/**
	 * @return string
	 */
	public function getCode()
	{
			return $this->code;
	}

	/**
	 * @param string $code
	 * @return Taboo
	 */
	public function setCode(string $code)
	{
			$this->code = $code;

			return $this;
	}

	/**
	 * @return string
	 */
	public function getName()
	{
			return $this->name;
	}

	/**
	 * @param string $name
	 * @return Taboo
	 */
	public function setName(string $name)
	{
			$this->name = $name;

			return $this;
	}

	/**
	 * @return \DateTime
	 */
	public function getDateStart()
	{
			return $this->dateStart;
	}

	/**
	 * @param \DateTime $dateStart
	 * @return Taboo
	 */
	public function setDateStart(\DateTime $dateStart)
	{
			$this->dateStart = $dateStart;

			return $this;
	}

	/**
	 * @return \DateTime
	 */
	public function getDateUpdate()
	{
			return $this->dateUpdate;
	}

	/**
	 * @param \DateTime $dateStart
	 * @return Taboo
	 */
	public function setDateUpdate(\DateTime $dateUpdate)
	{
			$this->dateUpdate = $dateUpdate;

			return $this;
	}

	/**
	 * @return boolean
	 */
	public function getActive()
	{
			return $this->active;
	}

	/**
	 * @param boolean $active
	 * @return Taboo
	 */
	public function setActive(bool $active)
	{
			$this->active = $active;

			return $this;
	}

	/**
	 * @return array
	 */
	public function getCards()
	{
			return $this->cards;
	}

	/**
	 * @param array $cards
	 * @return Taboo
	 */
	public function setCards(string $cards): self
	{
			$this->cards = $cards;

			return $this;
	}
}
