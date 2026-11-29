<?php

namespace App\Repository;

use App\Entity\Town;
use App\Entity\TownStationWeight;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TownStationWeight>
 */
class TownStationWeightRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TownStationWeight::class);
    }

    /**
     * Wagi stacji dla miejscowości, od największej (stacje dociągnięte jednym zapytaniem).
     *
     * @return list<TownStationWeight>
     */
    public function findForTown(Town $town): array
    {
        return $this->createQueryBuilder('w')
            ->addSelect('s')
            ->join('w.station', 's')
            ->where('w.town = :town')
            ->setParameter('town', $town)
            ->orderBy('w.weight', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
