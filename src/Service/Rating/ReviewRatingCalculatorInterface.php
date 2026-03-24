<?php

declare(strict_types=1);

namespace App\Service\Rating;

interface ReviewRatingCalculatorInterface
{
    public function calculate(string $text): float;
}