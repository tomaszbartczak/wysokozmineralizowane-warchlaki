<?php

namespace App\Controller\Api;

use App\Repository\StationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** GET /api/ranking — zagregowane wyniki ocen dla stacji (SCRUM-37). */
class RankingApiController extends AbstractController
{
    #[Route('/api/ranking', name: 'api_ranking', methods: ['GET'])]
    public function ranking(StationRepository $stations): JsonResponse
    {
        return $this->json($stations->ranking());
    }
}
