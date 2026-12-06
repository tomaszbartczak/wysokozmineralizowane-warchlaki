<?php

namespace App\Controller\Admin;

use App\Entity\ForecastIssue;
use App\Enum\ForecastSource;
use App\Forecast\AdminForecastFactory;
use App\Forecast\ForecastFields;
use App\Forecast\Import\ForecastFileExporter;
use App\Forecast\PolishTime;
use App\Form\Admin\ForecastIssueCreateFormType;
use App\Form\Admin\ForecastIssueCreateInput;
use App\Form\Admin\ForecastIssueFormType;
use App\Form\Admin\ForecastIssueInput;
use App\Repository\ForecastIssueRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Panel CRUD: zarządzanie prognozami i danymi historycznymi (SCRUM-29).
 *
 * - lista wydań z filtrami (stacja, zakres dat, źródło), aktualne i historyczne;
 * - ręczne dodanie wydania (wartości startowe z poprzedniego wydania albo z generatora);
 * - edycja wszystkich 48 przedziałów 3h w jednej tabeli — zmienione wydanie dostaje źródło „admin”
 *   i nie jest już nadpisywane przez app:forecast:generate --force;
 * - usuwanie pojedynczego wydania i porządkowanie danych historycznych (usuwanie starych wydań);
 * - eksport wydania do CSV/JSON w formacie importu (SCRUM-24).
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/forecasts')]
class ForecastController extends AbstractController
{
    private const PER_PAGE = 50;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ForecastIssueRepository $issues,
        private readonly StationRepository $stations,
    ) {
    }

    #[Route('', name: 'admin_forecast_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $stationId = $request->query->getInt('station');
        $station = $stationId > 0 ? $this->stations->find($stationId) : null;
        $from = self::parseDate($request->query->getString('from'));
        $to = self::parseDate($request->query->getString('to'));
        $source = ForecastSource::tryFrom($request->query->getString('source'));
        $page = max(1, $request->query->getInt('page', 1));

        $result = $this->issues->adminSearch($station, $from, $to, $source, $page, self::PER_PAGE);
        $today = PolishTime::today();

        return $this->render('admin/forecast/index.html.twig', [
            'rows' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'filters' => [
                'station' => $station?->getId(),
                'from' => $from?->format('Y-m-d'),
                'to' => $to?->format('Y-m-d'),
                'source' => $source?->value,
            ],
            'stations' => $this->stations->findBy([], ['isActive' => 'DESC', 'code' => 'ASC']),
            'sources' => ForecastSource::cases(),
            'today' => $today->format('Y-m-d'),
            'yesterday' => $today->modify('-1 day')->format('Y-m-d'),
            'slots_per_issue' => ForecastFields::SLOTS_PER_ISSUE,
            'summary' => $this->issues->summary(),
            'cleanup_max' => $this->cleanupMaxDate()->format('Y-m-d'),
        ]);
    }

    #[Route('/new', name: 'admin_forecast_new', methods: ['GET', 'POST'])]
    public function new(Request $request, AdminForecastFactory $factory): Response
    {
        $input = new ForecastIssueCreateInput();
        $input->issueDate = PolishTime::today();
        if (($stationId = $request->query->getInt('station')) > 0) {
            $input->station = $this->stations->find($stationId);
        }

        $form = $this->createForm(ForecastIssueCreateFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $date = PolishTime::parse($input->issueDate->format('Y-m-d'));
            $existing = $this->issues->findOneByStationAndDate($input->station, $date);

            if ($existing !== null) {
                $form->get('issueDate')->addError(new FormError(sprintf(
                    'Stacja %s ma już wydanie z dnia %s — edytuj je zamiast tworzyć nowe.',
                    $input->station->getCode(),
                    $date->format('d.m.Y'),
                )));
            } else {
                ['issue' => $issue, 'copied' => $copied] = $factory->create($input->station, $date, $input->prefill);
                $this->em->persist($issue);
                $this->em->flush();

                $message = sprintf('Utworzono wydanie %s z dnia %s.', $issue->getStation()->getCode(), $date->format('d.m.Y'));
                if ($input->prefill === AdminForecastFactory::PREFILL_PREVIOUS) {
                    $message .= $copied > 0
                        ? sprintf(' Skopiowano %d z %d przedziałów z poprzedniego wydania, resztę uzupełnił generator.', $copied, ForecastFields::SLOTS_PER_ISSUE)
                        : ' Stacja nie miała wcześniejszego wydania — wartości pochodzą z generatora.';
                }
                $this->addFlash('success', $message.' Popraw wartości w tabeli i zapisz.');

                return $this->redirectToRoute('admin_forecast_edit', ['id' => $issue->getId()]);
            }
        }

        return $this->render('admin/forecast/new.html.twig', [
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}', name: 'admin_forecast_edit', requirements: ['id' => Requirement::DIGITS], methods: ['GET', 'POST'])]
    public function edit(Request $request, ForecastIssue $issue): Response
    {
        $input = ForecastIssueInput::fromIssue($issue);
        $form = $this->createForm(ForecastIssueFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $changed = $input->applyTo($issue);
            if ($changed > 0) {
                $issue->markEditedByAdmin();
                $this->em->flush();
                $this->addFlash('success', sprintf('Zapisano zmiany w %d przedziałach. Wydanie ma teraz źródło „admin” i generator go nie nadpisze.', $changed));
            } else {
                $this->addFlash('warning', 'Nie zmieniono żadnej wartości — nic nie zapisano.');
            }

            return $this->redirectToRoute('admin_forecast_edit', ['id' => $issue->getId()]);
        }

        if ($form->isSubmitted()) {
            $this->addFlash('error', 'Niektóre wartości są nieprawidłowe — popraw pola zaznaczone na czerwono.');
        }

        $today = PolishTime::today();
        $issueDay = $issue->getIssueDate()->format('Y-m-d');

        return $this->render('admin/forecast/edit.html.twig', [
            'issue' => $issue,
            'form' => $form,
            'entries' => $input->entries,
            'slots_per_issue' => ForecastFields::SLOTS_PER_ISSUE,
            'is_today' => $issueDay === $today->format('Y-m-d'),
            'is_yesterday' => $issueDay === $today->modify('-1 day')->format('Y-m-d'),
            'is_future' => $issueDay > $today->format('Y-m-d'),
            'previous' => $this->issues->findPreviousForStation($issue->getStation(), $issue->getIssueDate()),
            'next' => $this->findNextIssue($issue),
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /** Dodaje brakujące przedziały (np. po niepełnym imporcie) wartościami generatora. */
    #[Route('/{id}/fill-missing', name: 'admin_forecast_fill_missing', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function fillMissing(Request $request, ForecastIssue $issue, AdminForecastFactory $factory): Response
    {
        if (!$this->isCsrfTokenValid('fill_forecast_'.$issue->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.');

            return $this->redirectToRoute('admin_forecast_edit', ['id' => $issue->getId()]);
        }

        $added = $factory->fillMissing($issue);
        if ($added > 0) {
            $issue->markEditedByAdmin();
            $this->em->flush();
            $this->addFlash('success', sprintf('Dodano %d brakujących przedziałów (wartości z generatora).', $added));
        } else {
            $this->addFlash('warning', 'Wydanie jest kompletne — nie było czego uzupełniać.');
        }

        return $this->redirectToRoute('admin_forecast_edit', ['id' => $issue->getId()]);
    }

    #[Route('/{id}/delete', name: 'admin_forecast_delete', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function delete(Request $request, ForecastIssue $issue): Response
    {
        if (!$this->isCsrfTokenValid('delete_forecast_'.$issue->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.');

            return $this->redirectToRoute('admin_forecast_edit', ['id' => $issue->getId()]);
        }

        $label = sprintf('%s z dnia %s', $issue->getStation()->getCode(), $issue->getIssueDate()->format('d.m.Y'));
        $id = $issue->getId();
        // Wpisy jawnie — SQLite nie zawsze ma włączone klucze obce (ON DELETE CASCADE).
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($issue, $id): void {
            $em->getConnection()->executeStatement('DELETE FROM forecast_entry WHERE issue_id = ?', [$id]);
            $em->getConnection()->executeStatement('DELETE FROM forecast_issue WHERE id = ?', [$id]);
            $em->detach($issue);
        });

        $this->addFlash('success', sprintf(
            'Usunięto wydanie %s. Prognoza dla tego dnia będzie liczona z wcześniejszego wydania stacji (jeśli istnieje).',
            $label,
        ));

        return $this->redirectToRoute('admin_forecast_index');
    }

    /** Eksport jednego wydania w formacie importu — można je poprawić w arkuszu i wczytać z powrotem. */
    #[Route('/{id}/export.{format}', name: 'admin_forecast_export', requirements: ['id' => Requirement::DIGITS, 'format' => 'csv|json'], methods: ['GET'])]
    public function export(ForecastIssue $issue, string $format, ForecastFileExporter $exporter): Response
    {
        $filename = sprintf('prognoza_%s_%s.%s', $issue->getStation()->getCode(), $issue->getIssueDate()->format('Y-m-d'), $format);

        return self::download(
            $format === 'json' ? $exporter->toJson([$issue]) : $exporter->toCsv([$issue]),
            $filename,
            $format,
        );
    }

    /**
     * Porządkowanie danych historycznych: usuwa wydania sprzed podanego dnia (opcjonalnie tylko jednej stacji).
     * Wydania z wczoraj i dziś są zawsze chronione — na nich opiera się prognoza i ocenianie „wczoraj”.
     */
    #[Route('/cleanup', name: 'admin_forecast_cleanup', methods: ['POST'])]
    public function cleanup(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('forecast_cleanup', $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.');

            return $this->redirectToRoute('admin_forecast_index');
        }

        $before = self::parseDate($request->getPayload()->getString('before'));
        $stationId = $request->getPayload()->getInt('station');
        $station = $stationId > 0 ? $this->stations->find($stationId) : null;
        $max = $this->cleanupMaxDate();

        if ($before === null) {
            $this->addFlash('error', 'Podaj poprawną datę, przed którą usunąć wydania.');
        } elseif ($before > $max) {
            $this->addFlash('error', sprintf(
                'Można usuwać tylko wydania sprzed %s — wczorajsze i dzisiejsze są potrzebne do prognozy i ocen.',
                $max->format('d.m.Y'),
            ));
        } else {
            $deleted = $this->issues->deleteOlderThan($before, $station);
            $this->addFlash($deleted > 0 ? 'success' : 'warning', sprintf(
                'Usunięto %d wydań sprzed %s%s.',
                $deleted,
                $before->format('d.m.Y'),
                $station ? ' dla stacji '.$station->getCode() : ' (wszystkie stacje)',
            ));
        }

        return $this->redirectToRoute('admin_forecast_index');
    }

    /** Najpóźniejsza data dla porządkowania: usuwamy wydania wcześniejsze niż wczoraj. */
    private function cleanupMaxDate(): \DateTimeImmutable
    {
        return PolishTime::today()->modify('-1 day');
    }

    private function findNextIssue(ForecastIssue $issue): ?ForecastIssue
    {
        return $this->issues->createQueryBuilder('i')
            ->where('i.station = :station')
            ->andWhere('i.issueDate > :date')
            ->setParameter('station', $issue->getStation())
            ->setParameter('date', $issue->getIssueDate(), 'date_immutable')
            ->orderBy('i.issueDate', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private static function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, PolishTime::zone());

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function download(string $content, string $filename, string $format): Response
    {
        $response = new Response($content);
        $response->headers->set('Content-Type', $format === 'json' ? 'application/json; charset=UTF-8' : 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename));

        return $response;
    }
}
