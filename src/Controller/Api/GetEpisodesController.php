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

        $episodes = $episodeRepository->findEpisodesList($season, $sort, $direction, $page, $limit);
        $total = $episodeRepository->countEpisodes($season);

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
}