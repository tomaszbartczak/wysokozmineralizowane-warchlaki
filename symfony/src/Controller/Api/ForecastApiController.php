<?php

namespace App\Controller\Api;

use App\Api\ApiPresenter;
use App\Forecast\ForecastCalculator;
use App\Repository\TownRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/** GET /api/forecast/{townId} — dziś co 3 godziny + 5 kolejnych dni (SCRUM-22). */
class ForecastApiController extends AbstractController
{
    #[Route('/api/forecast/{townId}', name: 'api_forecast', requirements: ['townId' => Requirement::DIGITS], methods: ['GET'])]
    public function forecast(int $townId, TownRepository $towns, ForecastCalculator $calculator): JsonResponse
    {
        $town = $towns->find($townId);
        if (null === $town) {
            return $this->json(ApiPresenter::error('town_not_found', 'Nie ma takiej miejscowości.'), Response::HTTP_NOT_FOUND);
        }

        $today = new \DateTimeImmutable('today');
        $forecasts = $calculator->forTown($town, $today, $today->modify('+6 days'));
        if ([] === $forecasts) {
            return $this->json(
                ApiPresenter::error('no_forecast', 'Brak danych ze stacji — uruchom php bin/console app:weather:generate.'),
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        $stations = $calculator->nearestStations($town->getLatitude(), $town->getLongitude());

        return $this->json(ApiPresenter::forecast($town, $stations, $forecasts, $today));
    }
}
