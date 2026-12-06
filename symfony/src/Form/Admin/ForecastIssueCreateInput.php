<?php

namespace App\Form\Admin;

use App\Entity\Station;
use App\Forecast\AdminForecastFactory;
use Symfony\Component\Validator\Constraints as Assert;

/** Dane formularza ręcznego dodania wydania prognozy (SCRUM-29). */
final class ForecastIssueCreateInput
{
    #[Assert\NotNull(message: 'Wybierz stację.')]
    public ?Station $station = null;

    #[Assert\NotNull(message: 'Podaj dzień wydania.')]
    public ?\DateTimeImmutable $issueDate = null;

    #[Assert\Choice(choices: [AdminForecastFactory::PREFILL_GENERATOR, AdminForecastFactory::PREFILL_PREVIOUS], message: 'Wybierz sposób wypełnienia.')]
    public string $prefill = AdminForecastFactory::PREFILL_PREVIOUS;
}
