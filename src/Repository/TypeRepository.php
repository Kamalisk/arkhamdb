<?php 

namespace App\Repository;

class TypeRepository extends TranslatableRepository
{
	public function __construct(\Doctrine\Persistence\ManagerRegistry $registry)
	{
		parent::__construct($registry, \App\Entity\Type::class);
	}

	public function findAll(): array
	{
		$qb = $this->createQueryBuilder('t')
			->select('t')
			->orderBy('t.name', 'ASC');

		return $this->getResult($qb);
	}
}