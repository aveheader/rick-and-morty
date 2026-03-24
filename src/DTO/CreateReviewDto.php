<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateReviewRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $author = '';

    #[Assert\NotBlank]
    public string $text = '';
}