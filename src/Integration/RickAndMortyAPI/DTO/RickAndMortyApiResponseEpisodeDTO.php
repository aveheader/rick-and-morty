<?php

declare(strict_types=1);

namespace App\Integration\RickAndMortyAPI\DTO;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class RickAndMortyApiResponseEpisodeDTO
{
    /**
     * @param list<string> $characters
     */
    public function __construct(
        public int $id,
        public string $name,
        #[SerializedName('air_date')]
        public string $air_date,
        public string $episode,
        public array $characters,
        public string $url,
        public \DateTimeImmutable $created,
    ) {
    }
}
