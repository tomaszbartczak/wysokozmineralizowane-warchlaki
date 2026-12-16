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
     * @return list<array{position: int, code: string, name: string, meteorologist: string, isActive: bool, votes: int, positiveVotes: int, negativeVotes: int, positiveShare: float, totalShare: float, accuracy: ?float}>
     */
    public function ranking(?\DateTimeImmutable $since = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('s.code, s.name, s.meteorologistName AS meteorologist, s.isActive AS isActive')
            ->addSelect('COUNT(v.id) AS votes')
            ->addSelect('COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.isPositive = true THEN 1 ELSE 0 END), 0) AS positiveVotes')
            ->addSelect('COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.isPositive = false THEN 1 ELSE 0 END), 0) AS negativeVotes')
            ->addSelect('COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.isPositive = true THEN sh.weight ELSE 0 END), 0) AS positive')
            ->addSelect('COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN sh.weight ELSE 0 END), 0) AS total')
            // udziały poniżej 0,5% pomijamy (w prognozie też pokazują się jako 0%)
            ->leftJoin(VoteStationShare::class, 'sh', Join::WITH, 'sh.station = s AND sh.weight >= 0.005');

        if (null !== $since) {
            $qb->leftJoin('sh.vote', 'v', Join::WITH, 'v.ratedDate >= :since')
                ->setParameter('since', $since->setTime(0, 0), 'date_immutable');
        } else {
            $qb->leftJoin('sh.vote', 'v');
        }

        $rawRows = $qb
            ->groupBy('s.id')
            ->getQuery()
            ->getArrayResult();

        $rows = [];
        foreach ($rawRows as $row) {
            $isActive = (bool) $row['isActive'];
            $votes = (int) $row['votes'];
            if (!$isActive && 0 === $votes) {
                continue;
            }

            $positive = (float) $row['positive'];
            $total = (float) $row['total'];
            $rows[] = [
                'code' => $row['code'],
                'name' => $row['name'],
                'meteorologist' => $row['meteorologist'],
                'isActive' => $isActive,
                'votes' => $votes,
                'positiveVotes' => (int) $row['positiveVotes'],
                'negativeVotes' => (int) $row['negativeVotes'],
                'positiveShare' => round($positive, 2),
                'totalShare' => round($total, 2),
                'accuracy' => $total > 0 ? round(100 * $positive / $total, 1) : null,
            ];
        }

        // najpierw najwyższa trafność, przy remisie więcej ocen; stacje bez ocen na końcu
        usort($rows, static fn (array $a, array $b) => [$b['accuracy'] ?? -1, $b['totalShare'], $a['code']]
            <=> [$a['accuracy'] ?? -1, $a['totalShare'], $b['code']]);

        return array_map(static fn (int $i, array $row) => ['position' => $i + 1] + $row, array_keys($rows), $rows);
    }
}
