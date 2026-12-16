<?php

namespace App\Controller\Api;

use App\Api\ApiPresenter;
use App\Repository\StationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** GET /api/ranking — zagregowane wyniki ocen dla stacji (SCRUM-37). */
class RankingApiController extends AbstractController
{
    #[Route('/api/ranking', name: 'api_ranking', methods: ['GET'])]
    public function ranking(Request $request, StationRepository $stations): JsonResponse
    {
        $period = $request->query->getString('period', 'all');
        $since = match ($period) {
            'all', '' => null,
            '30d' => (new \DateTimeImmutable('yesterday'))->modify('-29 days'),
            '7d' => (new \DateTimeImmutable('yesterday'))->modify('-6 days'),
            default => false,
        };

        if (false === $since) {
            return $this->json(
                ApiPresenter::error('invalid_period', 'Dozwolone okresy rankingu: all, 30d, 7d.'),
                Response::HTTP_BAD_REQUEST,
            );
        }

        return $this->json($stations->ranking($since));
    }
}
