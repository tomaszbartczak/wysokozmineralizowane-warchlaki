<?php

namespace App\Controller\Api;

use App\Api\ApiPresenter;
use App\Entity\Forecast;
use App\Entity\Town;
use App\Entity\Vote;
use App\Forecast\ForecastCalculator;
use App\Repository\TownRepository;
use App\Repository\VoteRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/** API oceniania wczorajszej prognozy (kciuk w górę/w dół). */
#[Route('/api/votes')]
class VoteApiController extends AbstractController
{
    public const VOTER_COOKIE = 'pogodynka_voter';
    public const MAX_VOTES_PER_IP = 5;

    private const COOKIE_LIFETIME_SECONDS = 31536000;

    public function __construct(
        private readonly TownRepository $towns,
        private readonly VoteRepository $votes,
        private readonly ForecastCalculator $calculator,
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.secret%')]
        private readonly string $appSecret,
    ) {
    }

    #[Route('/{townId}/status', name: 'api_vote_status', requirements: ['townId' => Requirement::DIGITS], methods: ['GET'])]
    public function status(int $townId, Request $request): JsonResponse
    {
        $town = $this->towns->find($townId);
        if (null === $town) {
            return $this->json(ApiPresenter::error('town_not_found', 'Nie ma takiej miejscowości.'), Response::HTTP_NOT_FOUND);
        }

        $ratedDate = new \DateTimeImmutable('yesterday');
        $voterToken = $this->readVoterToken($request);
        $existingVote = null !== $voterToken
            ? $this->votes->findOneByTownDateAndVoter($town, $ratedDate, $this->hashToken($voterToken))
            : null;

        $ipLimitReached = false;
        if (null === $existingVote) {
            $ipHash = $this->hashIp($request);
            $ipLimitReached = $this->votes->countByIpHash($ipHash, $town, $ratedDate) >= self::MAX_VOTES_PER_IP;
        }

        return $this->json(ApiPresenter::voteStatus(
            town: $town,
            ratedDate: $ratedDate,
            existingVote: $existingVote,
            ipLimitReached: $ipLimitReached,
            summary: $this->votes->summaryForTownAndDate($town, $ratedDate),
            yesterdaySlots: $this->findYesterdaySlots($town, $ratedDate),
        ));
    }

    #[Route('', name: 'api_vote_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 16, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(ApiPresenter::error('invalid_vote', 'Nieprawidłowy format żądania JSON.'), Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($payload) || !isset($payload['townId'], $payload['isPositive']) || !is_int($payload['townId']) || $payload['townId'] <= 0 || !is_bool($payload['isPositive'])) {
            return $this->json(ApiPresenter::error('invalid_vote', 'Wymagane pola: townId (liczba całkowita) oraz isPositive (true/false).'), Response::HTTP_BAD_REQUEST);
        }

        $ratedDate = new \DateTimeImmutable('yesterday');
        if (isset($payload['ratedDate']) && $payload['ratedDate'] !== $ratedDate->format('Y-m-d')) {
            return $this->json(ApiPresenter::error('invalid_rated_date', 'Oceniać można wyłącznie wczorajszą prognozę.'), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $town = $this->towns->find($payload['townId']);
        if (null === $town) {
            return $this->json(ApiPresenter::error('town_not_found', 'Nie ma takiej miejscowości.'), Response::HTTP_NOT_FOUND);
        }

        $voterToken = $this->readVoterToken($request);
        $shouldSetCookie = null === $voterToken;
        if (null === $voterToken) {
            $voterToken = bin2hex(random_bytes(32));
        }

        $voterTokenHash = $this->hashToken($voterToken);
        $ipHash = $this->hashIp($request);

        if (null !== $this->votes->findOneByTownDateAndVoter($town, $ratedDate, $voterTokenHash)) {
            return $this->json(
                ApiPresenter::error('already_voted', 'Oceniłeś już wczorajszą prognozę dla tej miejscowości.'),
                Response::HTTP_CONFLICT,
            );
        }

        if ($this->votes->countByIpHash($ipHash, $town, $ratedDate) >= self::MAX_VOTES_PER_IP) {
            return $this->json(
                ApiPresenter::error('ip_limit_reached', 'Przekroczono dzienny limit ocen z tego adresu IP dla tej miejscowości.'),
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $stations = $this->calculator->nearestStations($town->getLatitude(), $town->getLongitude());
        if ([] === $stations) {
            return $this->json(
                ApiPresenter::error('no_stations', 'Brak aktywnych stacji meteo — nie można zapisać oceny.'),
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        $vote = new Vote($town, $ratedDate, $payload['isPositive'], $voterTokenHash, $ipHash);
        foreach ($stations as ['station' => $station, 'weight' => $weight]) {
            $vote->addShare($station, $weight);
        }

        try {
            $this->em->persist($vote);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(
                ApiPresenter::error('already_voted', 'Oceniłeś już wczorajszą prognozę dla tej miejscowości.'),
                Response::HTTP_CONFLICT,
            );
        }

        $response = $this->json(
            ApiPresenter::voteStatus(
                town: $town,
                ratedDate: $ratedDate,
                existingVote: $vote,
                ipLimitReached: false,
                summary: $this->votes->summaryForTownAndDate($town, $ratedDate),
                yesterdaySlots: $this->findYesterdaySlots($town, $ratedDate),
            ),
            Response::HTTP_CREATED,
        );

        if ($shouldSetCookie) {
            $response->headers->setCookie(
                Cookie::create(self::VOTER_COOKIE)
                    ->withValue($voterToken)
                    ->withExpires(time() + self::COOKIE_LIFETIME_SECONDS)
                    ->withPath('/')
                    ->withSecure($request->isSecure())
                    ->withHttpOnly(true)
                    ->withSameSite(Cookie::SAMESITE_LAX)
            );
        }

        return $response;
    }

    private function readVoterToken(Request $request): ?string
    {
        $token = $request->cookies->get(self::VOTER_COOKIE);
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $token;
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function hashIp(Request $request): string
    {
        $ip = $request->getClientIp() ?? 'unknown';

        return hash('sha256', $ip.'|'.$this->appSecret);
    }

    /** @return list<Forecast> */
    private function findYesterdaySlots(Town $town, \DateTimeImmutable $yesterday): array
    {
        $slots = $this->calculator->forTown($town, $yesterday, $yesterday->modify('+1 day'));
        $yesterdayKey = $yesterday->format('Y-m-d');

        return array_values(array_filter(
            $slots,
            static fn (Forecast $f) => $f->getValidFrom()->format('Y-m-d') === $yesterdayKey,
        ));
    }
}
