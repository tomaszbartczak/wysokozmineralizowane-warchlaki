<?php

namespace App\Forecast;

use App\Entity\ForecastEntry;
use App\Entity\ForecastIssue;
use App\Entity\Station;
use App\Repository\ForecastIssueRepository;

/**
 * Tworzenie i uzupełnianie wydań prognoz ręcznie z panelu admina (SCRUM-29).
 * Wartości startowe pochodzą z generatora albo z poprzedniego wydania stacji — admin poprawia je potem w tabeli.
 */
final class AdminForecastFactory
{
    public const PREFILL_GENERATOR = 'generator';
    public const PREFILL_PREVIOUS = 'previous';

    public function __construct(
        private readonly ForecastGenerator $generator,
        private readonly ForecastIssueRepository $issues,
    ) {
    }

    /**
     * Nowe wydanie (źródło: admin) z kompletem 48 przedziałów. Nie jest zapisywane — robi to kontroler.
     *
     * @return array{issue: ForecastIssue, copied: int} copied = ile przedziałów skopiowano z poprzedniego wydania
     */
    public function create(Station $station, \DateTimeImmutable $issueDate, string $prefill): array
    {
        $issue = $this->generator->generate($station, $issueDate)->markEditedByAdmin();
        $copied = 0;

        if ($prefill === self::PREFILL_PREVIOUS) {
            $previous = $this->issues->findPreviousForStation($station, $issue->getIssueDate());
            if ($previous !== null) {
                foreach ($issue->getEntries() as $entry) {
                    $source = $previous->findEntry($entry->getValidFrom());
                    if ($source !== null) {
                        ForecastFields::copy($source, $entry);
                        ++$copied;
                    }
                }
            }
        }

        return ['issue' => $issue, 'copied' => $copied];
    }

    /**
     * Dodaje brakujące przedziały (np. po niepełnym imporcie) z wartościami generatora.
     *
     * @return int liczba dodanych przedziałów
     */
    public function fillMissing(ForecastIssue $issue): int
    {
        // Wydanie pomocnicze nie jest utrwalane — służy tylko jako źródło wartości.
        $template = $this->generator->generate($issue->getStation(), $issue->getIssueDate());
        $added = 0;

        foreach ($template->getEntries() as $source) {
            if ($issue->findEntry($source->getValidFrom()) === null) {
                ForecastFields::copy($source, new ForecastEntry($issue, $source->getValidFrom()));
                ++$added;
            }
        }

        return $added;
    }
}
