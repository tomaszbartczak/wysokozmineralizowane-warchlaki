<?php

namespace App\Controller\Admin;

use App\Entity\Forecast;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;

/** Prognozy są wyliczane z danych stacji, więc w panelu można je tylko przeglądać i usuwać. */
class ForecastCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Forecast::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Prognoza')
            ->setEntityLabelInPlural('Prognozy')
            ->setSearchFields(['town.name', 'town.nameSearch'])
            ->setDefaultSort(['validFrom' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('town', 'Miejscowość');
        yield from StationDataCrudController::weatherFields();
    }
}
