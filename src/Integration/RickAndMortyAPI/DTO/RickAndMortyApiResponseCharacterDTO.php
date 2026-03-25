<?php

declare(strict_types=1);

namespace App\Integration\RickAndMortyAPI\DTO;

final readonly class RickAndMortyApiResponseCharacterDTO
{
    /**
     * @param list<string> $episode
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $status,
        public string $species,
        public string $type,
        public string $gender,
        public string $image,
        public array $episode,
        public string $url,
        public string $created,
    ) {
    }
}