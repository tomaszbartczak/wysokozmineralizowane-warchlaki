<?php

namespace App\Controller\Admin;

use App\Entity\StationData;
use App\Forecast\StationDataImporter;
use App\Forecast\WeatherGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class StationDataCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return StationData::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Dane ze stacji')
            ->setEntityLabelInPlural('Dane ze stacji')
            ->setPageTitle(Crud::PAGE_NEW, 'Nowe dane ze stacji')
            ->setDefaultSort(['validFrom' => 'DESC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('station')->add('validFrom');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::new('generate', 'Generuj brakujące')->linkToCrudAction('generate')->createAsGlobalAction())
            ->add(Crud::PAGE_INDEX, Action::new('import', 'Importuj plik')->linkToCrudAction('import')->createAsGlobalAction());
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('station', 'Stacja');
        yield from self::weatherFields();
    }

    /** Pola wspólne dla danych ze stacji i prognoz. */
    public static function weatherFields(): iterable
    {
        yield DateTimeField::new('validFrom', 'Od godziny')->setFormat('dd.MM.yyyy HH:mm');
        yield NumberField::new('temperature', 'Temperatura °C');
        yield NumberField::new('precipitationMm', 'Opad mm');
        yield IntegerField::new('precipitationProbability', 'Szansa opadu %');
        yield NumberField::new('windSpeed', 'Wiatr km/h');
        yield IntegerField::new('humidity', 'Wilgotność %');
        yield IntegerField::new('pressure', 'Ciśnienie hPa');
        yield ChoiceField::new('condition', 'Stan pogody');
    }

    #[AdminRoute(path: '/generate', name: 'generate')]
    public function generate(Request $request, WeatherGenerator $generator): Response
    {
        $form = $this->createFormBuilder()
            ->add('submit', SubmitType::class, ['label' => 'Generuj', 'attr' => ['class' => 'btn btn-primary']])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->addFlash('success', sprintf('Wygenerowano %d rekordów.', $generator->generate()));

            return $this->redirectToRoute('admin_dashboard_station_data_index');
        }

        return $this->render('admin/generate.html.twig', ['form' => $form]);
    }

    #[AdminRoute(path: '/import', name: 'import')]
    public function import(Request $request, StationDataImporter $importer): Response
    {
        $form = $this->createFormBuilder()
            ->add('file', FileType::class, ['label' => 'Plik CSV lub JSON'])
            ->add('submit', SubmitType::class, ['label' => 'Importuj', 'attr' => ['class' => 'btn btn-primary']])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            $format = 'json' === strtolower($file->getClientOriginalExtension()) ? 'json' : 'csv';
            $result = $importer->import($file->getContent(), $format);

            if ([] === $result['errors']) {
                $this->addFlash('success', sprintf('Zaimportowano %d rekordów.', $result['saved']));

                return $this->redirectToRoute('admin_dashboard_station_data_index');
            }
            foreach ($result['errors'] as $error) {
                $this->addFlash('danger', $error);
            }
        }

        return $this->render('admin/import.html.twig', ['form' => $form]);
    }
}
