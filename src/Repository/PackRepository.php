<?php 

namespace App\Repository;

class PackRepository extends TranslatableRepository
{
	public function __construct(\Doctrine\Persistence\ManagerRegistry $registry)
	{
		parent::__construct($registry, \App\Entity\Pack::class);
	}

	public function findAll(): array
	{
		$qb = $this->createQueryBuilder('p')
				->select('p, y')
				->join('p.cycle', 'y')
				->orderBy('p.dateRelease', 'ASC')
				->addOrderBy('p.position', 'ASC');

		return $this->getResult($qb);
	}

	public function findByCode($code)
	{
		$qb = $this->createQueryBuilder('p')
			->select('p')
			->andWhere('p.code = ?1');

		$qb->setParameter(1, $code);

		return $this->getOneOrNullResult($qb);
	}
}