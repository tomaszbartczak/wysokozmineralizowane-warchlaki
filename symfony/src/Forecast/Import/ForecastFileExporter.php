<?php

namespace App\Forecast\Import;

use App\Entity\ForecastIssue;
use App\Forecast\ForecastFields;

/**
 * Eksport wydań do pliku w formacie importu (SCRUM-24): CSV i JSON.
 * Ten sam format przyjmuje ForecastImporter, więc wyeksportowany plik można poprawić i wczytać z powrotem.
 */
final class ForecastFileExporter
{
    /** @param iterable<ForecastIssue> $issues */
    public function toCsv(iterable $issues): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ForecastFields::COLUMNS, ',', '"', '');

        foreach ($issues as $issue) {
            foreach ($issue->getEntries() as $entry) {
                $values = ForecastFields::extract($entry);
                fputcsv($handle, [
                    $issue->getStation()->getCode(),
                    $issue->getIssueDate()->format('Y-m-d'),
                    $entry->getValidFrom()->format('Y-m-d H:i'),
                    ...array_map(self::formatNumber(...), array_slice($values, 0, -1)),
                    $values['condition'],
                ], ',', '"', '');
            }
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /** @param iterable<ForecastIssue> $issues */
    public function toJson(iterable $issues): string
    {
        $data = [];
        foreach ($issues as $issue) {
            $entries = [];
            foreach ($issue->getEntries() as $entry) {
                $entries[] = ['valid_from' => $entry->getValidFrom()->format('Y-m-d H:i')] + ForecastFields::extract($entry);
            }
            $data[] = [
                'station_code' => $issue->getStation()->getCode(),
                'issue_date' => $issue->getIssueDate()->format('Y-m-d'),
                'entries' => $entries,
            ];
        }

        return json_encode(['issues' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    private static function formatNumber(int|float|string $value): string
    {
        return is_float($value) ? rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') : (string) $value;
    }
}
