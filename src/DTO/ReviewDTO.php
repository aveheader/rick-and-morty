<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\Review;

final readonly class ReviewDTO
{
    public function __construct(
        public int $id,
        public string $author,
        public string $text,
        public float $rating,
        public \DateTimeInterface $publishedAt,
        public int $episodeId,
    ) {
    }

    public static function fromEntity(Review $review): self
    {
        return new self(
            $review->getId(),
            $review->getAuthor(),
            $review->getText(),
            $review->getRating(),
            $review->getPublishedAt(),
            $review->getEpisode()->getId(),
        );
    }
}