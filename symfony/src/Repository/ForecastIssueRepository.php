<?php

namespace App\Repository;

use App\Entity\ForecastIssue;
use App\Entity\Station;
use App\Enum\ForecastSource;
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

    /** Najnowsze wydanie stacji sprzed podanego dnia (do kopiowania przy ręcznym tworzeniu wydania). */
    public function findPreviousForStation(Station $station, \DateTimeImmutable $before): ?ForecastIssue
    {
        return $this->createQueryBuilder('i')
            ->where('i.station = :station')
            ->andWhere('i.issueDate < :date')
            ->setParameter('station', $station)
            ->setParameter('date', $before->setTime(0, 0), 'date_immutable')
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

    /**
     * Lista wydań w panelu admina (SCRUM-29) z filtrami i stronicowaniem. Najnowsze na górze.
     *
     * @return array{items: list<array{issue: ForecastIssue, entryCount: int}>, total: int}
     */
    public function adminSearch(
        ?Station $station,
        ?\DateTimeImmutable $from,
        ?\DateTimeImmutable $to,
        ?ForecastSource $source,
        int $page,
        int $perPage,
    ): array {
        $qb = $this->createQueryBuilder('i')->join('i.station', 's');

        if ($station !== null) {
            $qb->andWhere('i.station = :station')->setParameter('station', $station);
        }
        if ($from !== null) {
            $qb->andWhere('i.issueDate >= :from')->setParameter('from', $from->setTime(0, 0), 'date_immutable');
        }
        if ($to !== null) {
            $qb->andWhere('i.issueDate <= :to')->setParameter('to', $to->setTime(0, 0), 'date_immutable');
        }
        if ($source !== null) {
            $qb->andWhere('i.source = :source')->setParameter('source', $source->value);
        }

        $total = (int) (clone $qb)->select('COUNT(i.id)')->getQuery()->getSingleScalarResult();

        $rows = $qb
            ->select('i', 's', 'SIZE(i.entries) AS entryCount')
            ->orderBy('i.issueDate', 'DESC')
            ->addOrderBy('s.code', 'ASC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($rows as $row) {
            $items[] = ['issue' => $row[0], 'entryCount' => (int) $row['entryCount']];
        }

        return ['items' => $items, 'total' => $total];
    }

    /** Ogólne liczby do pulpitu: wszystkie wydania, najnowszy dzień wydania. */
    public function summary(): array
    {
        $row = $this->getEntityManager()->getConnection()->fetchAssociative(
            'SELECT COUNT(*) AS cnt, MIN(issue_date) AS first, MAX(issue_date) AS last FROM forecast_issue'
        );

        return ['count' => (int) ($row['cnt'] ?? 0), 'first' => $row['first'] ?? null, 'last' => $row['last'] ?? null];
    }

    /** Ile wydań usunęłoby deleteOlderThan() — do potwierdzenia w panelu. */
    public function countOlderThan(\DateTimeImmutable $before, ?Station $station): int
    {
        [$where, $params] = $this->olderThanCondition($before, $station);

        return (int) $this->getEntityManager()->getConnection()->fetchOne("SELECT COUNT(*) FROM forecast_issue WHERE $where", $params);
    }

    /**
     * Usuwa wydania (z wpisami) o dniu wydania wcześniejszym niż $before — porządkowanie danych historycznych.
     * Wpisy usuwamy jawnie, bo SQLite nie zawsze ma włączone klucze obce (ON DELETE CASCADE).
     *
     * @return int liczba usuniętych wydań
     */
    public function deleteOlderThan(\DateTimeImmutable $before, ?Station $station): int
    {
        [$where, $params] = $this->olderThanCondition($before, $station);
        $connection = $this->getEntityManager()->getConnection();

        return $connection->transactional(static function () use ($connection, $where, $params): int {
            $connection->executeStatement("DELETE FROM forecast_entry WHERE issue_id IN (SELECT id FROM forecast_issue WHERE $where)", $params);

            return (int) $connection->executeStatement("DELETE FROM forecast_issue WHERE $where", $params);
        });
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function olderThanCondition(\DateTimeImmutable $before, ?Station $station): array
    {
        // Daty w SQLite są tekstem Y-m-d, więc porównanie tekstowe jest poprawne.
        $where = 'issue_date < ?';
        $params = [$before->format('Y-m-d')];
        if ($station !== null) {
            $where .= ' AND station_id = ?';
            $params[] = $station->getId();
        }

        return [$where, $params];
    }
}
