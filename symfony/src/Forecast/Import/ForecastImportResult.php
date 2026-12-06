<?php

namespace App\Forecast\Import;

/** Wynik importu prognoz: błędy, ostrzeżenia i co stało się z każdym wydaniem. */
final class ForecastImportResult
{
    public const CREATED = 'created';
    public const REPLACED = 'replaced';
    public const SKIPPED = 'skipped';

    /** Po tylu błędach przestajemy je zbierać — reszta zwykle jest powtórzeniem tego samego problemu. */
    public const MAX_ERRORS = 100;

    /** @var list<string> */
    public array $errors = [];

    /** Liczba błędów ponad limit MAX_ERRORS. */
    public int $hiddenErrors = 0;

    /** @var list<string> */
    public array $warnings = [];

    /** @var list<array{station: string, date: string, entries: int, status: string, note: ?string}> */
    public array $issues = [];

    /** Liczba wczytanych wierszy (wpisów 3h) w pliku. */
    public int $rows = 0;

    public function __construct(public readonly bool $dryRun)
    {
    }

    public function addError(string $message): void
    {
        if (count($this->errors) < self::MAX_ERRORS) {
            $this->errors[] = $message;
        } else {
            ++$this->hiddenErrors;
        }
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function count(string $status): int
    {
        return count(array_filter($this->issues, static fn (array $i): bool => $i['status'] === $status));
    }

    /** Krótkie podsumowanie do komunikatu flash i konsoli. */
    public function summary(): string
    {
        if ($this->hasErrors()) {
            return sprintf('Plik zawiera błędy (%d) — nic nie zostało zapisane.', count($this->errors) + $this->hiddenErrors);
        }

        return sprintf(
            '%s %d wydań, zastąpiono %d, pominięto %d (już istniały). Wierszy w pliku: %d.',
            $this->dryRun ? 'Sprawdzono plik (nic nie zapisano): do utworzenia' : 'Zaimportowano: utworzono',
            $this->count(self::CREATED),
            $this->count(self::REPLACED),
            $this->count(self::SKIPPED),
            $this->rows,
        );
    }
}
