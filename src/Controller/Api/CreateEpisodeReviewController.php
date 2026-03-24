<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\CreateReviewRequest;
use App\Entity\Review;
use App\Repository\EpisodeRepository;
use App\Service\Rating\ReviewRatingCalculatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CreateEpisodeReviewController extends AbstractController
{
    #[Route('/api/episodes/{id}/reviews', name: 'api_episode_review_create', methods: ['POST'])]
    public function __invoke(
        int $id,
        Request $request,
        EpisodeRepository $episodeRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        ReviewRatingCalculatorInterface $reviewRatingCalculator,
    ): JsonResponse {
        $episode = $episodeRepository->find($id);

        if ($episode === null) {
            return $this->json([
                'message' => 'Episode not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Invalid JSON body.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $reviewRequest = new CreateReviewRequest();
        $reviewRequest->author = isset($data['author']) && is_string($data['author']) ? trim($data['author']) : '';
        $reviewRequest->text = isset($data['text']) && is_string($data['text']) ? trim($data['text']) : '';

        $errors = $validator->validate($reviewRequest);

        if (count($errors) > 0) {
            $errorMessages = [];

            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()][] = $error->getMessage();
            }

            return $this->json([
                'message' => 'Validation failed.',
                'errors' => $errorMessages,
            ], Response::HTTP_BAD_REQUEST);
        }

        $review = new Review(
            $reviewRequest->author,
            $reviewRequest->text,
            new \DateTimeImmutable(),
            $reviewRatingCalculator->calculate($reviewRequest->text),
            $episode,
        );

        $entityManager->persist($review);
        $entityManager->flush();

        return $this->json([
            'id' => $review->getId(),
            'author' => $review->getAuthor(),
            'text' => $review->getText(),
            'rating' => $review->getRating(),
            'publishedAt' => $review->getPublishedAt()->format(DATE_ATOM),
            'episodeId' => $episode->getId(),
        ], Response::HTTP_CREATED);
    }
}