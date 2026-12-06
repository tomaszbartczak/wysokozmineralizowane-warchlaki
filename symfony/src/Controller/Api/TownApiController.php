<?php

namespace App\Controller\Api;

use App\Api\ApiPresenter;
use App\Repository\TownRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API miejscowości dla frontendu:
 *   GET /api/towns?q=lod          — podpowiedzi wyszukiwarki (POG-1)
 *   GET /api/locate?lat=..&lon=.. — najbliższa miejscowość dla lokalizacji użytkownika (POG-2)
 */
#[Route('/api')]
class TownApiController extends AbstractController
{
    private const SUGGESTION_LIMIT = 8;
    private const MAX_QUERY_LENGTH = 100;

    /**
     * Punkt dalej niż tyle km od najbliższej polskiej miejscowości uznajemy za leżący poza Polską.
     * Rejestr PRNG zawiera tylko miejscowości w Polsce, a w kraju najdalej od wsi są miejsca w górach (~7 km, np. Tarnica).
     * Przybliżenie: punkty tuż za granicą (np. Frankfurt nad Odrą obok Słubic) dostaną najbliższą polską miejscowość.
     */
    public const MAX_DISTANCE_FROM_TOWN_KM = 8.0;

    public function __construct(private readonly TownRepository $towns)
    {
    }

    #[Route('/towns', name: 'api_towns', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $query = mb_substr(trim($request->query->getString('q')), 0, self::MAX_QUERY_LENGTH);

        $towns = $query === '' ? [] : $this->towns->searchByPrefix($query, self::SUGGESTION_LIMIT);

        return $this->json(array_map(ApiPresenter::town(...), $towns));
    }

    #[Route('/locate', name: 'api_locate', methods: ['GET'])]
    public function locate(Request $request): JsonResponse
    {
        $lat = $request->query->get('lat');
        $lon = $request->query->get('lon');

        if (!is_numeric($lat) || !is_numeric($lon) || abs((float) $lat) > 90 || abs((float) $lon) > 180) {
            return $this->json(ApiPresenter::error('invalid_coordinates', 'Nieprawidłowe współrzędne.'), Response::HTTP_BAD_REQUEST);
        }

        $nearest = $this->towns->findNearest((float) $lat, (float) $lon, self::MAX_DISTANCE_FROM_TOWN_KM);
        if ($nearest === null) {
            return $this->json(ApiPresenter::error('outside_poland', 'Lokalizacja jest poza Polską.'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json([
            'town' => ApiPresenter::town($nearest['town']),
            'distanceKm' => round($nearest['distanceKm'], 1),
        ]);
    }
}
