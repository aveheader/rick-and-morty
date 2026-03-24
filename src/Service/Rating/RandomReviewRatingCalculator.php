<?php

declare(strict_types=1);

namespace App\Service\Rating;

final class RandomReviewRatingCalculator implements ReviewRatingCalculatorInterface
{
    public function calculate(string $text): float
    {
        return random_int(10, 50) / 10;
    }
}