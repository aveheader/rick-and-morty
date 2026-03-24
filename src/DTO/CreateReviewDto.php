<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateReviewDto
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $author = '';

    #[Assert\NotBlank]
    public string $text = '';

    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 5)]
    public float $rating = 0.0;
}