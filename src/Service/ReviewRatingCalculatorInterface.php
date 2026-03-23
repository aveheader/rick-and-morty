<?php

declare(strict_types=1);

namespace App\Service;

interface ReviewRatingCalculatorInterface
{
    public function calculate(string $text): float;
}