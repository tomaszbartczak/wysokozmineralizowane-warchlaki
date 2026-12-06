<?php

namespace App\Controller\Admin;

use App\Repository\ForecastIssueRepository;
use App\Repository\StationRepository;
use App\Repository\TownRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Strona startowa panelu: krótkie podsumowanie danych. */
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(TownRepository $towns, StationRepository $stations, ForecastIssueRepository $issues): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'town_count' => $towns->count([]),
            'station_count' => $stations->count([]),
            'active_station_count' => $stations->count(['isActive' => true]),
            'forecast_summary' => $issues->summary(),
        ]);
    }
}
