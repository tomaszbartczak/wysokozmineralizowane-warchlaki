<?php

namespace App\Controller\Admin;

use App\Forecast\ForecastFields;
use App\Forecast\ForecastGenerator;
use App\Forecast\Import\ForecastFileExporter;
use App\Forecast\Import\ForecastImporter;
use App\Forecast\Import\ForecastImportResult;
use App\Forecast\PolishTime;
use App\Form\Admin\ForecastImportFormType;
use App\Enum\WeatherCondition;
use App\Repository\StationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Import prognoz meteorologów z pliku CSV/JSON (SCRUM-24).
 * Logika importu jest w ForecastImporter (ta sama dla panelu i komendy app:forecast:import).
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/forecasts/import')]
class ForecastImportController extends AbstractController
{
    #[Route('', name: 'admin_forecast_import', methods: ['GET', 'POST'])]
    public function import(Request $request, ForecastImporter $importer): Response
    {
        $form = $this->createForm(ForecastImportFormType::class);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();
            $extension = strtolower($file->getClientOriginalExtension());

            if (!in_array($extension, ['csv', 'json', 'txt'], true)) {
                $form->get('file')->addError(new FormError('Dozwolone są pliki .csv i .json.'));
            } else {
                // Duży plik to kilkadziesiąt tysięcy wierszy — zostawiamy zapas czasu.
                set_time_limit(300);
                $result = $importer->import(
                    (string) file_get_contents($file->getPathname()),
                    ForecastImporter::formatFromFilename($file->getClientOriginalName()),
                    (bool) $form->get('overwrite')->getData(),
                    (bool) $form->get('dryRun')->getData(),
                );

                if (!$result->hasErrors() && !$result->dryRun) {
                    // Po udanym imporcie pokazujemy wynik raz i czyścimy formularz (PRG).
                    $request->getSession()->set('forecast_import_result', $result);
                    $this->addFlash('success', $result->summary());

                    return $this->redirectToRoute('admin_forecast_import');
                }
            }
        }

        if ($result === null && $request->isMethod('GET')) {
            $result = $request->getSession()->remove('forecast_import_result');
        }

        return $this->render('admin/forecast/import.html.twig', [
            'form' => $form,
            'result' => $result instanceof ForecastImportResult ? $result : null,
            'columns' => ForecastFields::COLUMNS,
            'numeric' => ForecastFields::NUMERIC,
            'conditions' => WeatherCondition::cases(),
            'slots_per_issue' => ForecastFields::SLOTS_PER_ISSUE,
            'days' => ForecastGenerator::DAYS,
            'max_rows' => ForecastImporter::MAX_ROWS,
        ], new Response(status: $form->isSubmitted() && ($result === null || $result->hasErrors()) ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /**
     * Szablon do wypełnienia przez meteorologów: poprawny plik z dzisiejszym wydaniem dla każdej aktywnej stacji
     * (wartości z generatora). Nic nie jest zapisywane w bazie.
     */
    #[Route('/template.{format}', name: 'admin_forecast_import_template', requirements: ['format' => 'csv|json'], methods: ['GET'])]
    public function template(string $format, StationRepository $stations, ForecastGenerator $generator, ForecastFileExporter $exporter): Response
    {
        $today = PolishTime::today();
        $issues = array_map(
            static fn ($station) => $generator->generate($station, $today),
            $stations->findBy(['isActive' => true], ['code' => 'ASC']),
        );

        return ForecastController::download(
            $format === 'json' ? $exporter->toJson($issues) : $exporter->toCsv($issues),
            sprintf('szablon_prognoz_%s.%s', $today->format('Y-m-d'), $format),
            $format,
        );
    }
}
