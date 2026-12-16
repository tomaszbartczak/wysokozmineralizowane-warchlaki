<?php

namespace App\Repository;

use App\Entity\Station;
use App\Entity\VoteStationShare;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Station>
 */
class StationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Station::class);
    }

    /**
     * Ranking stacji. Każda ocena jest podzielona między stacje według ich udziału w prognozie,
     * więc trafność = udziały z ocen pozytywnych / wszystkie udziały stacji.
     *
     * @return list<array{position: int, code: string, name: string, meteorologist: string, votes: int, positiveShare: float, totalShare: float, accuracy: ?float}>
     */
    public function ranking(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.code, s.name, s.meteorologistName AS meteorologist')
            ->addSelect('COUNT(v.id) AS votes')
            ->addSelect('SUM(CASE WHEN v.isPositive = true THEN sh.weight ELSE 0 END) AS positive')
            ->addSelect('SUM(sh.weight) AS total')
            // udziały poniżej 0,5% pomijamy (w prognozie też pokazują się jako 0%)
            ->leftJoin(VoteStationShare::class, 'sh', Join::WITH, 'sh.station = s AND sh.weight >= 0.005')
            ->leftJoin('sh.vote', 'v')
            ->groupBy('s.id')
            ->getQuery()
            ->getArrayResult();

        $rows = array_map(static fn (array $row) => [
            'code' => $row['code'],
            'name' => $row['name'],
            'meteorologist' => $row['meteorologist'],
            'votes' => (int) $row['votes'],
            'positiveShare' => round((float) $row['positive'], 2),
            'totalShare' => round((float) $row['total'], 2),
            'accuracy' => $row['total'] > 0 ? round(100 * $row['positive'] / $row['total'], 1) : null,
        ], $rows);

        // najpierw najwyższa trafność, przy remisie więcej ocen; stacje bez ocen na końcu
        usort($rows, static fn (array $a, array $b) => [$b['accuracy'] ?? -1, $b['totalShare'], $a['code']]
            <=> [$a['accuracy'] ?? -1, $a['totalShare'], $b['code']]);

        return array_map(static fn (int $i, array $row) => ['position' => $i + 1] + $row, array_keys($rows), $rows);
    }
}
