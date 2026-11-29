<?php

namespace App\Repository;

use App\Entity\Town;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Town>
 */
class TownRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Town::class);
    }

    /**
     * Podpowiedzi do wyszukiwarki (POG-1): miejscowości zaczynające się od frazy,
     * większe miejscowości wyżej. Działa bez polskich znaków ("lodz" znajdzie "Łódź").
     *
     * @return list<Town>
     */
    public function searchByPrefix(string $query, int $limit = 10): array
    {
        $normalized = Town::normalize($query);
        if ($normalized === '') {
            return [];
        }

        return $this->createQueryBuilder('t')
            ->where('t.nameSearch LIKE :prefix')
            ->setParameter('prefix', addcslashes($normalized, '%_').'%')
            ->orderBy('t.population', 'DESC')
            ->addOrderBy('t.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
