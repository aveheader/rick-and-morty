<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Episode;
use App\Entity\Review;
use App\Repository\EpisodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Faker\Generator;

final readonly class ReviewImportService
{
    private const int BATCH_SIZE = 100;

    private Generator $faker;

    public function __construct(
        private EpisodeRepository $episodeRepository,
        private EntityManagerInterface $entityManager,
        private ReviewRatingCalculatorInterface $reviewRatingCalculator,
    ) {
        $this->faker = Factory::create();
    }

    public function importFromJsonFile(string $filePath): void
    {
        $reviewTexts = $this->loadReviewTexts($filePath);
        $episodeIds = $this->episodeRepository->findAllIds();

        $processedReviews = 0;

        foreach ($episodeIds as $episodeId) {
            $episode = $this->episodeRepository->find($episodeId);

            if (!$episode instanceof Episode) {
                continue;
            }

            if ($episode->getReviews()->count() > 0) {
                continue;
            }

            $reviewsCount = random_int(50, 500);

            for ($i = 0; $i < $reviewsCount; ++$i) {
                $review = $this->createReview($episode, $reviewTexts);

                $this->entityManager->persist($review);
                ++$processedReviews;

                if ($processedReviews % self::BATCH_SIZE === 0) {
                    $this->entityManager->flush();
                    $this->entityManager->clear();

                    $episode = $this->episodeRepository->find($episodeId);

                    if (!$episode instanceof Episode) {
                        break;
                    }
                }
            }

            $this->entityManager->flush();
            $this->entityManager->clear();
        }
    }

    /**
     * @param list<string> $reviewTexts
     */
    private function createReview(Episode $episode, array $reviewTexts): Review
    {
        $text = $reviewTexts[array_rand($reviewTexts)];

        return new Review(
            $this->faker->name(),
            $text,
            \DateTimeImmutable::createFromMutable(
                $this->faker->dateTimeBetween('-2 years', 'now')
            ),
            $this->reviewRatingCalculator->calculate($text),
            $episode,
        );
    }

    /**
     * @return list<string>
     */
    private function loadReviewTexts(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException(sprintf('Reviews file "%s" not found.', $filePath));
        }

        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new \RuntimeException(sprintf('Cannot read reviews file "%s".', $filePath));
        }

        $data = json_decode($content, true);

        if (!is_array($data)) {
            throw new \RuntimeException('Reviews JSON must contain an array of strings.');
        }

        $reviewTexts = [];

        foreach ($data as $item) {
            if (!is_string($item)) {
                continue;
            }

            $text = trim($item);

            if ($text === '') {
                continue;
            }

            $reviewTexts[] = $text;
        }

        if ($reviewTexts === []) {
            throw new \RuntimeException('Reviews JSON does not contain valid texts.');
        }

        return $reviewTexts;
    }
}