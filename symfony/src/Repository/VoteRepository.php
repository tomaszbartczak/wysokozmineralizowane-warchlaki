<?php

namespace App\Repository;

use App\Entity\Town;
use App\Entity\Vote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vote>
 */
class VoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vote::class);
    }

    /** Liczba głosów z jednego (zahaszowanego) IP dla miejscowości i dnia — miękki limit. */
    public function countByIpHash(string $ipHash, Town $town, \DateTimeImmutable $ratedDate): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.ipHash = :ip')
            ->andWhere('v.town = :town')
            ->andWhere('v.ratedDate = :date')
            ->setParameter('ip', $ipHash)
            ->setParameter('town', $town)
            ->setParameter('date', $ratedDate->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
