<?php

declare(strict_types=1);

namespace App\Service\Rating;

use Sentiment\Analyzer;

final readonly class SentimentReviewRatingCalculator implements ReviewRatingCalculatorInterface
{
    public function __construct(
        private Analyzer $analyzer,
    ) {
    }

    public function calculate(string $text): float
    {
        $result = $this->analyzer->getSentiment($text);
        $compound = isset($result['compound']) ? (float) $result['compound'] : 0.0;

        $rating = (($compound + 1) / 2) * 4 + 1;

        return round(max(1.0, min(5.0, $rating)), 1);
    }
}