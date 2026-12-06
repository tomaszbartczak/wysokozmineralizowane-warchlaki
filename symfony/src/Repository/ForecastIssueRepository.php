<?php

namespace App\Repository;

use App\Entity\ForecastIssue;
use App\Entity\Station;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForecastIssue>
 */
class ForecastIssueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForecastIssue::class);
    }

    /** Wydanie stacji z danego dnia (np. wczorajsze — do widoku oceniania). */
    public function findOneByStationAndDate(Station $station, \DateTimeImmutable $date): ?ForecastIssue
    {
        return $this->findOneBy(['station' => $station, 'issueDate' => $date->setTime(0, 0)]);
    }

    /** Najnowsze wydanie stacji, nie późniejsze niż podany dzień. */
    public function findLatestForStation(Station $station, \DateTimeImmutable $notAfter): ?ForecastIssue
    {
        return $this->createQueryBuilder('i')
            ->where('i.station = :station')
            ->andWhere('i.issueDate <= :date')
            ->setParameter('station', $station)
            ->setParameter('date', $notAfter->setTime(0, 0), 'date_immutable')
            ->orderBy('i.issueDate', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Podsumowanie wydań dla listy stacji w panelu admina: liczba wydań i data ostatniego.
     *
     * @return array<int, array{count: int, last: ?string}> id stacji => dane
     */
    public function statsByStation(): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            'SELECT station_id, COUNT(*) AS cnt, MAX(issue_date) AS last FROM forecast_issue GROUP BY station_id'
        );

        $stats = [];
        foreach ($rows as $row) {
            $stats[(int) $row['station_id']] = ['count' => (int) $row['cnt'], 'last' => $row['last']];
        }

        return $stats;
    }
}
