<?php

declare(strict_types=1);

namespace App\Service\Rating;

final readonly class ReviewRatingCalculatorSelector
{
    public function __construct(
        private RandomReviewRatingCalculator $randomCalculator,
        private SentimentReviewRatingCalculator $sentimentCalculator,
        private string $defaultCalculator,
    ) {
    }

    public function getCalculator(): ReviewRatingCalculatorInterface
    {
        return match ($this->defaultCalculator) {
            'sentiment' => $this->sentimentCalculator,
            default => $this->randomCalculator,
        };
    }
}