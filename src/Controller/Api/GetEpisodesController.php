<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\EpisodeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class GetEpisodesController extends AbstractController
{
    #[Route('/api/episodes', name: 'api_episodes_list', methods: ['GET'])]
    public function __invoke(Request $request, EpisodeRepository $episodeRepository): JsonResponse
    {
        $season = $request->query->get('season');
        $season = $season !== null ? (int) $season : null;

        $sort = $request->query->get('sort', 'airDate');
        $sort = is_string($sort) ? $sort : 'airDate';

        $direction = $request->query->get('direction', 'asc');
        $direction = is_string($direction) ? $direction : 'asc';

        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(50, (int) $request->query->get('limit', 20)));

        $dateFrom = $this->parseDate($request->query->get('dateFrom'));
        $dateTo = $this->parseDate($request->query->get('dateTo'));

        $characterId = $request->query->get('characterId');
        $characterId = $characterId !== null ? (int) $characterId : null;

        $episodes = $episodeRepository->findEpisodesList(
            $season,
            $sort,
            $direction,
            $page,
            $limit,
            $dateFrom,
            $dateTo,
            $characterId,
        );

        $total = $episodeRepository->countEpisodes(
            $season,
            $dateFrom,
            $dateTo,
            $characterId,
        );

        $items = array_map(
            static function (array $episode): array {
                return [
                    'id' => $episode['id'],
                    'name' => $episode['name'],
                    'airDate' => $episode['airDate']->format('Y-m-d'),
                    'season' => $episode['season'],
                    'number' => $episode['number'],
                    'reviewsCount' => $episode['reviewsCount'],
                    'averageRating' => $episode['averageRating'],
                ];
            },
            $episodes
        );

        return new JsonResponse([
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false ? $date : null;
    }
}