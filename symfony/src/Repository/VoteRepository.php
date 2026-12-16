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

    public function findOneByTownDateAndVoter(Town $town, \DateTimeImmutable $ratedDate, string $voterTokenHash): ?Vote
    {
        return $this->findOneBy([
            'town' => $town,
            'ratedDate' => $ratedDate->setTime(0, 0),
            'voterTokenHash' => $voterTokenHash,
        ]);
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

    /** @return array{positive: int, negative: int, total: int} */
    public function summaryForTownAndDate(Town $town, \DateTimeImmutable $ratedDate): array
    {
        $row = $this->createQueryBuilder('v')
            ->select(
                'COUNT(v.id) AS total',
                'COALESCE(SUM(CASE WHEN v.isPositive = true THEN 1 ELSE 0 END), 0) AS positive',
                'COALESCE(SUM(CASE WHEN v.isPositive = false THEN 1 ELSE 0 END), 0) AS negative',
            )
            ->where('v.town = :town')
            ->andWhere('v.ratedDate = :date')
            ->setParameter('town', $town)
            ->setParameter('date', $ratedDate->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getSingleResult();

        return [
            'positive' => (int) ($row['positive'] ?? 0),
            'negative' => (int) ($row['negative'] ?? 0),
            'total' => (int) ($row['total'] ?? 0),
        ];
    }
}
