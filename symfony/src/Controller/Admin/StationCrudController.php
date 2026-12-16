<?php

namespace App\Controller\Admin;

use App\Entity\Station;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class StationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Station::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Stacja')->setEntityLabelInPlural('Stacje')->setPageTitle(Crud::PAGE_NEW, 'Nowa stacja');
    }

    public function configureActions(Actions $actions): Actions
    {
        // stacji nie usuwamy (historia i ranking) — można ją tylko wyłączyć
        return $actions
            ->disable(Action::DELETE, Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::NEW, fn (Action $action) => $action->setLabel('Dodaj stację'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Kod');
        yield TextField::new('name', 'Nazwa');
        yield TextField::new('meteorologistName', 'Meteorolog');
        yield NumberField::new('latitude', 'Szerokość')->setNumDecimals(4);
        yield NumberField::new('longitude', 'Długość')->setNumDecimals(4);
        yield BooleanField::new('isActive', 'Aktywna');
    }
}
