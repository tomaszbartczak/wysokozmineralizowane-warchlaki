<?php

namespace App\Form\Admin;

use App\Entity\ForecastIssue;
use Symfony\Component\Validator\Constraints as Assert;

/** Dane formularza edycji wydania: wszystkie jego przedziały 3h (SCRUM-29). */
final class ForecastIssueInput
{
    /** @var list<ForecastEntryInput> */
    #[Assert\Valid]
    public array $entries = [];

    public static function fromIssue(ForecastIssue $issue): self
    {
        $input = new self();
        foreach ($issue->getEntries() as $entry) {
            $input->entries[] = ForecastEntryInput::fromEntry($entry);
        }

        return $input;
    }

    /**
     * Przepisuje zmienione wartości do wpisów wydania (w tej samej kolejności co fromIssue()).
     *
     * @return int liczba zmienionych przedziałów
     */
    public function applyTo(ForecastIssue $issue): int
    {
        $changed = 0;
        foreach (array_values($issue->getEntries()->toArray()) as $i => $entry) {
            $row = $this->entries[$i] ?? null;
            if ($row !== null && $row->differsFrom($entry)) {
                $row->applyTo($entry);
                ++$changed;
            }
        }

        return $changed;
    }
}
