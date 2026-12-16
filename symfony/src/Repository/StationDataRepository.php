<?php

namespace App\Repository;

use App\Entity\Station;
use App\Entity\StationData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StationData>
 */
class StationDataRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StationData::class);
    }

    /**
     * @param Station[] $stations
     *
     * @return StationData[] dane z przedziału [$from, $to)
     */
    public function findRange(array $stations, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('d')
            ->where('d.station IN (:stations)')
            ->andWhere('d.validFrom >= :from')
            ->andWhere('d.validFrom < :to')
            ->setParameter('stations', $stations)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('d.validFrom')
            ->getQuery()
            ->getResult();
    }
}
