<?php

namespace App\Repository;

use App\Entity\Forecast;
use App\Entity\Town;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Forecast>
 */
class ForecastRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Forecast::class);
    }

    /** @return array<string, Forecast> prognozy z przedziału [$from, $to), kluczem jest godzina */
    public function findForTown(Town $town, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $forecasts = $this->createQueryBuilder('f')
            ->where('f.town = :town')
            ->andWhere('f.validFrom >= :from')
            ->andWhere('f.validFrom < :to')
            ->setParameter('town', $town)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getResult();

        $byTime = [];
        foreach ($forecasts as $forecast) {
            $byTime[$forecast->getValidFrom()->format('Y-m-d H:i')] = $forecast;
        }

        return $byTime;
    }
}
