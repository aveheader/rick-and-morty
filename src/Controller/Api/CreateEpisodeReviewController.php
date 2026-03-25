<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\CreateReviewRequestDTO;
use App\DTO\ReviewDTO;
use App\Entity\Episode;
use App\Entity\Review;
use App\Service\Rating\ReviewRatingCalculatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class CreateEpisodeReviewController extends AbstractController
{
    public function __construct(
        private readonly ReviewRatingCalculatorInterface $reviewRatingCalculator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/api/episodes/{id}/reviews', name: 'api_episode_review_create', methods: ['POST'])]
    public function __invoke(
        Episode $episode, // современные symfony умеют вот так))
        #[MapRequestPayload(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        CreateReviewRequestDTO $request,
    ): JsonResponse {
        $review = new Review(
            author: $request->author,
            text: $request->text,
            publishedAt: new \DateTimeImmutable(),
            rating: $this->reviewRatingCalculator->calculate($request->text),
            episode: $episode,
        );

        $this->entityManager->persist($review);
        $this->entityManager->flush();

        return $this->json(
            ReviewDTO::fromEntity($review),
            Response::HTTP_CREATED,
        );
    }
}