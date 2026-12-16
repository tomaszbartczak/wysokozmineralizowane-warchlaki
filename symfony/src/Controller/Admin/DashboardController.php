<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/** Panel administratora i meteorologa (EasyAdmin). Dostęp pilnuje firewall z security.yaml. */
#[AdminDashboard(routePath: '/admin', routeName: 'admin_dashboard')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_dashboard_station_data_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Pogodynka');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkTo(StationCrudController::class, 'Stacje', 'fa fa-tower-broadcast')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(StationDataCrudController::class, 'Dane ze stacji', 'fa fa-cloud-sun');
        yield MenuItem::linkTo(ForecastCrudController::class, 'Prognozy', 'fa fa-chart-line');
        yield MenuItem::linkTo(TownCrudController::class, 'Miejscowości', 'fa fa-city')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(AdminUserCrudController::class, 'Konta', 'fa fa-users')->setPermission('ROLE_ADMIN');
    }
}
