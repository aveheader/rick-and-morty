<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\EpisodeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GetEpisodeController extends AbstractController
{
    #[Route('/api/episodes/{id}', name: 'api_episode_show', methods: ['GET'])]
    public function __invoke(int $id, EpisodeRepository $episodeRepository): JsonResponse
    {
        $episode = $episodeRepository->find($id);

        if ($episode === null) {
            return $this->json([
                'message' => 'Episode not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $reviews = $episode->getReviews()->toArray();

        usort(
            $reviews,
            static fn ($left, $right) => $right->getPublishedAt() <=> $left->getPublishedAt()
        );

        $averageRating = null;

        if (count($reviews) > 0) {
            $sum = 0.0;

            foreach ($reviews as $review) {
                $sum += $review->getRating();
            }

            $averageRating = round($sum / count($reviews), 1);
        }

        return $this->json([
            'id' => $episode->getId(),
            'name' => $episode->getName(),
            'airDate' => $episode->getAirDate()->format('Y-m-d'),
            'season' => $episode->getSeason(),
            'number' => $episode->getNumber(),
            'reviewsCount' => count($reviews),
            'averageRating' => $averageRating,
            'characters' => array_map(
                static fn ($character): array => [
                    'id' => $character->getId(),
                    'name' => $character->getName(),
                    'status' => $character->getStatus(),
                    'gender' => $character->getGender(),
                ],
                $episode->getCharacters()->toArray()
            ),
            'reviews' => array_map(
                static fn ($review): array => [
                    'id' => $review->getId(),
                    'author' => $review->getAuthor(),
                    'text' => $review->getText(),
                    'rating' => $review->getRating(),
                    'publishedAt' => $review->getPublishedAt()->format(DATE_ATOM),
                ],
                $reviews
            ),
        ]);
    }
}