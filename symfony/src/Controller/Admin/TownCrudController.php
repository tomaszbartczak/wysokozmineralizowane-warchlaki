<?php

namespace App\Controller\Admin;

use App\Entity\Town;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class TownCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Town::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Miejscowość')
            ->setEntityLabelInPlural('Miejscowości')
            ->setPageTitle(Crud::PAGE_NEW, 'Nowa miejscowość')
            ->setSearchFields(['name', 'nameSearch', 'terytSimc'])
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nazwa');
        yield ChoiceField::new('type', 'Rodzaj');
        yield TextField::new('voivodeship', 'Województwo');
        yield TextField::new('county', 'Powiat');
        yield NumberField::new('latitude', 'Szerokość')->setNumDecimals(4);
        yield NumberField::new('longitude', 'Długość')->setNumDecimals(4);
    }
}
