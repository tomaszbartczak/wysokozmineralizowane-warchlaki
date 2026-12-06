<?php

namespace App\Controller\Api;

use App\Api\ApiPresenter;
use App\Forecast\PolishTime;
use App\Interpolation\ForecastInterpolator;
use App\Repository\TownRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * GET /api/forecast/{townId} — prognoza dla miejscowości (widok główny, SCRUM-22):
 * dziś co 3 godziny + 5 kolejnych dni, wyliczona z prognoz stacji (triangulacja).
 */
class ForecastApiController extends AbstractController
{
    #[Route('/api/forecast/{townId}', name: 'api_forecast', requirements: ['townId' => Requirement::DIGITS], methods: ['GET'])]
    public function forecast(int $townId, TownRepository $towns, ForecastInterpolator $interpolator): JsonResponse
    {
        $town = $towns->find($townId);
        if ($town === null) {
            return $this->json(ApiPresenter::error('town_not_found', 'Nie ma takiej miejscowości.'), Response::HTTP_NOT_FOUND);
        }

        $today = PolishTime::today();
        $forecast = $interpolator->forTown($town, $today);

        if ($forecast->isEmpty()) {
            return $this->json(
                ApiPresenter::error('no_forecast', 'Brak prognoz stacji — uruchom php bin/console app:forecast:generate.'),
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        return $this->json(ApiPresenter::forecast($town, $forecast, $today));
    }
}
