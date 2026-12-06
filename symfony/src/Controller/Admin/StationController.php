<?php

namespace App\Controller\Admin;

use App\Entity\Station;
use App\Form\Admin\StationFormType;
use App\Form\Admin\StationInput;
use App\Interpolation\Geo;
use App\Interpolation\StationWeightCalculator;
use App\Interpolation\TownWeightUpdater;
use App\Repository\ForecastIssueRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Panel CRUD: zarządzanie stacjami meteo (SCRUM-28).
 *
 * Zgodnie z decyzją projektową stacji się nie usuwa (historia prognoz i ranking) — tylko dezaktywuje.
 * Każda zmiana wpływająca na siatkę stacji (nowa aktywna stacja, przesunięcie aktywnej, (de)aktywacja)
 * automatycznie przelicza wagi wszystkich miejscowości (to samo co app:weights:compute, kilka sekund).
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/stations')]
class StationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StationRepository $stations,
        private readonly TownWeightUpdater $weightUpdater,
    ) {
    }

    #[Route('', name: 'admin_station_index', methods: ['GET'])]
    public function index(ForecastIssueRepository $issues): Response
    {
        return $this->render('admin/station/index.html.twig', [
            'stations' => $this->stations->findBy([], ['isActive' => 'DESC', 'code' => 'ASC']),
            'issue_stats' => $issues->statsByStation(),
        ]);
    }

    #[Route('/new', name: 'admin_station_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $input = new StationInput();
        $form = $this->createForm(StationFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->validateBusinessRules($form, $input, null)) {
            $station = $input->createStation();
            $this->em->persist($station);
            $this->em->flush();

            $message = sprintf('Dodano stację „%s” (%s).', $station->getName(), $station->getCode());
            if ($station->isActive()) {
                $message .= ' '.$this->recomputeWeights();
                $message .= ' Nowa stacja nie ma jeszcze prognoz — uruchom php bin/console app:forecast:generate.';
            }
            $this->addFlash('success', $message);

            return $this->redirectToRoute('admin_station_index');
        }

        return $this->render('admin/station/form.html.twig', [
            'form' => $form,
            'station' => null,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/edit', name: 'admin_station_edit', requirements: ['id' => Requirement::DIGITS], methods: ['GET', 'POST'])]
    public function edit(Request $request, Station $station): Response
    {
        $input = StationInput::fromStation($station);
        $form = $this->createForm(StationFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->validateBusinessRules($form, $input, $station)) {
            $wasActive = $station->isActive();
            $moved = $station->getLatitude() !== (float) $input->latitude || $station->getLongitude() !== (float) $input->longitude;

            $input->applyTo($station);
            $this->em->flush();

            $message = sprintf('Zapisano zmiany w stacji „%s”.', $station->getName());
            // Siatka zmienia się, gdy zmienia się aktywność albo położenie aktywnej stacji. Sama zmiana nazwy niczego nie przelicza.
            if ($wasActive !== $station->isActive() || ($moved && $station->isActive())) {
                $message .= ' '.$this->recomputeWeights();
            }
            $this->addFlash('success', $message);

            return $this->redirectToRoute('admin_station_index');
        }

        return $this->render('admin/station/form.html.twig', [
            'form' => $form,
            'station' => $station,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /** Szybkie włączenie/wyłączenie stacji z listy. */
    #[Route('/{id}/toggle', name: 'admin_station_toggle', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function toggle(Request $request, Station $station): Response
    {
        if (!$this->isCsrfTokenValid('toggle_station_'.$station->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.');

            return $this->redirectToRoute('admin_station_index');
        }

        if ($station->isActive() && $this->isLastActive($station)) {
            $this->addFlash('error', 'Nie można dezaktywować ostatniej aktywnej stacji — prognozy nie miałyby z czego się liczyć.');

            return $this->redirectToRoute('admin_station_index');
        }

        if (!$station->isActive() && ($conflict = $this->findNearbyActiveStation($station->getLatitude(), $station->getLongitude(), $station)) !== null) {
            $this->addFlash('error', sprintf(
                'Nie można aktywować stacji „%s” — w odległości do %s km jest już aktywna stacja „%s”.',
                $station->getName(),
                StationWeightCalculator::SNAP_DISTANCE_KM,
                $conflict->getName(),
            ));

            return $this->redirectToRoute('admin_station_index');
        }

        $station->setIsActive(!$station->isActive());
        $this->em->flush();

        $this->addFlash('success', sprintf(
            'Stacja „%s” jest teraz %s. %s',
            $station->getName(),
            $station->isActive() ? 'aktywna' : 'nieaktywna',
            $this->recomputeWeights(),
        ));

        return $this->redirectToRoute('admin_station_index');
    }

    /**
     * Reguły, których nie da się wyrazić atrybutami w StationInput (wymagają bazy).
     * Błędy są dopisywane do pól formularza.
     */
    private function validateBusinessRules(FormInterface $form, StationInput $input, ?Station $current): bool
    {
        $valid = true;

        $existing = $this->stations->findOneBy(['code' => $input->normalizedCode()]);
        if ($existing !== null && $existing !== $current) {
            $form->get('code')->addError(new FormError(sprintf('Kod %s ma już stacja „%s”.', $input->normalizedCode(), $existing->getName())));
            $valid = false;
        }

        if ($current !== null && $current->isActive() && !$input->isActive && $this->isLastActive($current)) {
            $form->get('isActive')->addError(new FormError('To ostatnia aktywna stacja — nie można jej dezaktywować.'));
            $valid = false;
        }

        // Dwie aktywne stacje w jednym miejscu psułyby triangulację (zdegenerowane trójkąty).
        if ($input->isActive) {
            $conflict = $this->findNearbyActiveStation((float) $input->latitude, (float) $input->longitude, $current);
            if ($conflict !== null) {
                $form->get('latitude')->addError(new FormError(sprintf(
                    'W odległości do %s km jest już aktywna stacja „%s” (%s).',
                    StationWeightCalculator::SNAP_DISTANCE_KM,
                    $conflict->getName(),
                    $conflict->getCode(),
                )));
                $valid = false;
            }
        }

        return $valid;
    }

    private function isLastActive(Station $station): bool
    {
        return $station->isActive() && $this->stations->count(['isActive' => true]) <= 1;
    }

    private function findNearbyActiveStation(float $lat, float $lon, ?Station $except): ?Station
    {
        foreach ($this->stations->findBy(['isActive' => true]) as $other) {
            if ($other !== $except && Geo::distanceKm($lat, $lon, $other->getLatitude(), $other->getLongitude()) <= StationWeightCalculator::SNAP_DISTANCE_KM) {
                return $other;
            }
        }

        return null;
    }

    /** Przelicza wagi wszystkich miejscowości i zwraca komunikat dla administratora. */
    private function recomputeWeights(): string
    {
        // ~45 tys. miejscowości — kilka sekund; na wolniejszym komputerze zostawiamy zapas czasu.
        set_time_limit(300);
        $result = $this->weightUpdater->updateAll();

        return sprintf('Przeliczono wagi stacji dla %d miejscowości.', $result['towns']);
    }
}
