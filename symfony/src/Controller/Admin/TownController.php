<?php

namespace App\Controller\Admin;

use App\Entity\Town;
use App\Enum\TownType;
use App\Form\Admin\AdminChoices;
use App\Form\Admin\TownFormType;
use App\Form\Admin\TownInput;
use App\Interpolation\TownWeightUpdater;
use App\Repository\TownRepository;
use App\Repository\TownStationWeightRepository;
use App\Repository\VoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Panel CRUD: zarządzanie miejscowościami (SCRUM-27).
 * Po dodaniu miejscowości albo zmianie jej współrzędnych od razu przeliczamy jej wagi stacji (cache triangulacji).
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/towns')]
class TownController extends AbstractController
{
    private const PER_PAGE = 50;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TownRepository $towns,
        private readonly TownWeightUpdater $weightUpdater,
    ) {
    }

    #[Route('', name: 'admin_town_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $voivodeship = $request->query->getString('voivodeship');
        $voivodeship = in_array($voivodeship, AdminChoices::VOIVODESHIPS, true) ? $voivodeship : null;
        $type = TownType::tryFrom($request->query->getString('type'));
        $page = max(1, $request->query->getInt('page', 1));

        $result = $this->towns->adminSearch($query, $voivodeship, $type, $page, self::PER_PAGE);

        return $this->render('admin/town/index.html.twig', [
            'towns' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'filters' => ['q' => $query, 'voivodeship' => $voivodeship, 'type' => $type?->value],
            'voivodeships' => AdminChoices::VOIVODESHIPS,
        ]);
    }

    #[Route('/new', name: 'admin_town_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $input = new TownInput();
        $form = $this->createForm(TownFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->isSimcAvailable($form, $input, null)) {
            $town = $input->createTown();
            $this->em->persist($town);
            $this->em->flush();
            $this->updateWeights($town);

            $this->addFlash('success', sprintf('Dodano miejscowość „%s”.', $town->getName()));

            return $this->redirectToRoute('admin_town_edit', ['id' => $town->getId()]);
        }

        return $this->render('admin/town/form.html.twig', [
            'form' => $form,
            'town' => null,
            'weights' => [],
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/edit', name: 'admin_town_edit', requirements: ['id' => Requirement::DIGITS], methods: ['GET', 'POST'])]
    public function edit(Request $request, Town $town, TownStationWeightRepository $weights): Response
    {
        $input = TownInput::fromTown($town);
        $form = $this->createForm(TownFormType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->isSimcAvailable($form, $input, $town)) {
            $moved = $town->getLatitude() !== (float) $input->latitude || $town->getLongitude() !== (float) $input->longitude;
            $input->applyTo($town);
            $this->em->flush();

            if ($moved) {
                $this->updateWeights($town);
            }

            $this->addFlash('success', sprintf(
                'Zapisano zmiany w miejscowości „%s”.%s',
                $town->getName(),
                $moved ? ' Współrzędne się zmieniły — przeliczono wagi stacji.' : '',
            ));

            return $this->redirectToRoute('admin_town_edit', ['id' => $town->getId()]);
        }

        return $this->render('admin/town/form.html.twig', [
            'form' => $form,
            'town' => $town,
            'weights' => $weights->findForTown($town),
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/delete', name: 'admin_town_delete', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function delete(Request $request, Town $town, VoteRepository $votes): Response
    {
        if (!$this->isCsrfTokenValid('delete_town_'.$town->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.');

            return $this->redirectToRoute('admin_town_edit', ['id' => $town->getId()]);
        }

        // Oceny miejscowości budują ranking stacji — takiej miejscowości nie usuwamy, żeby nie zmieniać rankingu wstecz.
        $voteCount = $votes->count(['town' => $town]);
        if ($voteCount > 0) {
            $this->addFlash('error', sprintf(
                'Nie można usunąć miejscowości „%s” — ma %d ocen prognoz, które liczą się do rankingu stacji.',
                $town->getName(),
                $voteCount,
            ));

            return $this->redirectToRoute('admin_town_edit', ['id' => $town->getId()]);
        }

        $name = $town->getName();
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($town): void {
            // Wagi usuwamy jawnie — SQLite nie zawsze ma włączone klucze obce (ON DELETE CASCADE).
            $em->getConnection()->executeStatement('DELETE FROM town_station_weight WHERE town_id = ?', [$town->getId()]);
            $em->remove($town);
        });

        $this->addFlash('success', sprintf('Usunięto miejscowość „%s”.', $name));

        return $this->redirectToRoute('admin_town_index');
    }

    /** Przelicza wagi stacji dla miejscowości; bez aktywnych stacji tylko ostrzega (miejscowość i tak zostaje zapisana). */
    private function updateWeights(Town $town): void
    {
        try {
            $this->weightUpdater->updateTown($town);
        } catch (\InvalidArgumentException) {
            $this->addFlash('warning', 'Brak aktywnych stacji — nie wyliczono wag. Dodaj stację, a wagi przeliczą się automatycznie.');
        }
    }

    /** Kod SIMC jest unikalny w bazie — sprawdzamy przed zapisem, żeby pokazać błąd przy polu zamiast wyjątku z bazy. */
    private function isSimcAvailable(FormInterface $form, TownInput $input, ?Town $current): bool
    {
        if ($input->terytSimc === null || $input->terytSimc === '') {
            return true;
        }

        $existing = $this->towns->findOneBy(['terytSimc' => $input->terytSimc]);
        if ($existing !== null && $existing !== $current) {
            $form->get('terytSimc')->addError(new FormError(sprintf(
                'Ten kod SIMC ma już miejscowość „%s” (%s).',
                $existing->getName(),
                $existing->getVoivodeship(),
            )));

            return false;
        }

        return true;
    }
}
