<?php

namespace App\Repository;

use App\Entity\OpeningRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OpeningRule>
 */
class OpeningRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OpeningRule::class);
    }

        /**
     * @return OpeningRule[]
     */
    public function findApplicableForDate(\DateTimeImmutable $date): array
    {
        $dayOfWeek = (int) $date->format('N');

        return $this->createQueryBuilder('o')
            ->andWhere('o.active = :active')
            ->andWhere('o.dayOfWeek = :dayOfWeek')
            ->andWhere('o.validFrom IS NULL OR o.validFrom <= :date')
            ->andWhere('o.validUntil IS NULL OR o.validUntil >= :date')
            ->setParameter('active', true)
            ->setParameter('dayOfWeek', $dayOfWeek)
            ->setParameter('date', $date->setTime(0, 0))
            ->orderBy('o.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return OpeningRule[] Returns an array of OpeningRule objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?OpeningRule
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
