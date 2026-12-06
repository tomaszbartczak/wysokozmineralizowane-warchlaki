<?php

namespace App\Repository;

use App\Entity\Town;
use App\Enum\TownType;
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
     * Podpowiedzi do wyszukiwarki (POG-1): miejscowości zaczynające się od frazy.
     * Kolejność: miasta przed wsiami, potem większe (jeśli znana liczba mieszkańców), potem alfabetycznie. Działa bez polskich znaków ("lodz" znajdzie "Łódź").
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
            ->addSelect('CASE WHEN t.type = :city THEN 0 ELSE 1 END AS HIDDEN cityFirst')
            ->where('t.nameSearch LIKE :prefix')
            ->setParameter('prefix', addcslashes($normalized, '%_').'%')
            ->setParameter('city', TownType::City->value)
            ->orderBy('cityFirst', 'ASC')
            ->addOrderBy('t.population', 'DESC')
            ->addOrderBy('t.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
