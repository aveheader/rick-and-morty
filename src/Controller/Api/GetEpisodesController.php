<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\GetReviewListQueryDTO;
use App\Repository\EpisodeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class GetEpisodesController extends AbstractController
{
    #[Route('/api/episodes', name: 'api_episodes_list', methods: ['GET'])]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        GetReviewListQueryDTO $requestQuery,
        EpisodeRepository $episodeRepository,
    ): JsonResponse {
        $episodes = $episodeRepository->findEpisodesList(
            $requestQuery->season,
            $requestQuery->sortField,
            $requestQuery->sortDirection,
            $requestQuery->page,
            $requestQuery->perPage,
            $requestQuery->dateFrom,
            $requestQuery->dateTo,
            $requestQuery->characterId,
        );

        $total = $episodeRepository->countEpisodes(
            $requestQuery->season,
            $requestQuery->dateFrom,
            $requestQuery->dateTo,
            $requestQuery->characterId,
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

        return $this->json([
            'items' => $items,
            'pagination' => [
                'page' => $requestQuery->page,
                'limit' => $requestQuery->perPage,
                'total' => $total,
                'pages' => (int) ceil($total / $requestQuery->perPage),
            ],
        ]);
    }
}