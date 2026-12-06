<?php

namespace App\Repository;

use App\Entity\Town;
use App\Enum\TownType;
use App\Interpolation\Geo;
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

    /**
     * Lista miejscowości w panelu admina (SCRUM-27): filtr po początku nazwy (albo kodzie SIMC), województwie i rodzaju, ze stronicowaniem.
     *
     * @return array{items: list<Town>, total: int}
     */
    public function adminSearch(?string $query, ?string $voivodeship, ?TownType $type, int $page, int $perPage): array
    {
        $qb = $this->createQueryBuilder('t');

        $query = trim((string) $query);
        if ($query !== '' && preg_match('/^\d{1,7}$/', $query)) {
            $qb->andWhere('t.terytSimc LIKE :simc')->setParameter('simc', $query.'%');
        } elseif ($query !== '') {
            $qb->andWhere('t.nameSearch LIKE :prefix')->setParameter('prefix', addcslashes(Town::normalize($query), '%_').'%');
        }
        if ($voivodeship !== null && $voivodeship !== '') {
            $qb->andWhere('t.voivodeship = :voivodeship')->setParameter('voivodeship', $voivodeship);
        }
        if ($type !== null) {
            $qb->andWhere('t.type = :type')->setParameter('type', $type->value);
        }

        $total = (int) (clone $qb)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();

        $items = $qb
            ->orderBy('t.nameSearch', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->setFirstResult(max(0, ($page - 1) * $perPage))
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Najbliższa miejscowość w promieniu $maxKm (np. dla lokalizacji użytkownika, POG-2).
     * Najpierw zawężamy kandydatów prostokątem w bazie, potem liczymy dokładne odległości.
     *
     * @return array{town: Town, distanceKm: float}|null
     */
    public function findNearest(float $latitude, float $longitude, float $maxKm): ?array
    {
        $dLat = $maxKm / 111.0;
        $dLon = $maxKm / (111.0 * max(0.1, cos(deg2rad($latitude))));

        /** @var list<Town> $candidates */
        $candidates = $this->createQueryBuilder('t')
            ->where('t.latitude BETWEEN :latMin AND :latMax')
            ->andWhere('t.longitude BETWEEN :lonMin AND :lonMax')
            ->setParameter('latMin', $latitude - $dLat)
            ->setParameter('latMax', $latitude + $dLat)
            ->setParameter('lonMin', $longitude - $dLon)
            ->setParameter('lonMax', $longitude + $dLon)
            ->getQuery()
            ->getResult();

        $best = null;
        foreach ($candidates as $town) {
            $distance = Geo::distanceKm($latitude, $longitude, $town->getLatitude(), $town->getLongitude());
            if ($distance <= $maxKm && ($best === null || $distance < $best['distanceKm'])) {
                $best = ['town' => $town, 'distanceKm' => $distance];
            }
        }

        return $best;
    }
}
