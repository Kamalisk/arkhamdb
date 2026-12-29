<?php 

namespace App\Repository;

class CycleRepository extends TranslatableRepository
{
	public function __construct(\Doctrine\Persistence\ManagerRegistry $registry)
	{
		parent::__construct($registry, \App\Entity\Cycle::class);
	}

	public function findAll(): array
	{
		$qb = $this->createQueryBuilder('y')
			->select('y, p')
			->leftJoin('y.packs', 'p')
			->orderBy('y.position', 'ASC');

		return $this->getResult($qb);
	}

	public function findByCode($code)
	{
		$qb = $this->createQueryBuilder('y')
			->select('y')
			->andWhere('y.code = ?1');

		$qb->setParameter(1, $code);

		return $this->getOneOrNullResult($qb);
	}
}