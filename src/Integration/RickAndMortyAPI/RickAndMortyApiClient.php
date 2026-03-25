<?php

declare(strict_types=1);

namespace App\Integration\RickAndMortyAPI;

use App\Integration\RickAndMortyAPI\DTO\RickAndMortyApiResponseCharacterDTO;
use App\Integration\RickAndMortyAPI\DTO\RickAndMortyApiResponseEpisodeDTO;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class RickAndMortyApiClient
{
    private const string BASE_URI = 'https://rickandmortyapi.com/api';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly DenormalizerInterface $denormalizer,
        private readonly int $fetchNextPageIntervalSeconds = 1,
    ) {
    }

    /**
     * @return iterable<RickAndMortyApiResponseCharacterDTO>
     */
    public function fetchAllCharacters(): iterable
    {
        foreach ($this->fetchAll('/character') as $item) {
            yield $this->denormalizer->denormalize($item, RickAndMortyApiResponseCharacterDTO::class);
        }
    }

    /**
     * @return iterable<RickAndMortyApiResponseEpisodeDTO>
     */
    public function fetchAllEpisodes(): iterable
    {
        foreach ($this->fetchAll('/episode') as $item) {
            yield $this->denormalizer->denormalize($item, RickAndMortyApiResponseEpisodeDTO::class);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchAll(string $path): iterable
    {
        $results = [];

        $url = self::BASE_URI . $path;

        while ($url !== null) {
            try {
                $response = $this->httpClient->request('GET', $url);
                $data = $response->toArray();
            } catch (ExceptionInterface $exception) {
                throw new \RuntimeException(sprintf('Failed to fetch data from "%s".', $url), 0, $exception);
            }

            if (!isset($data['results']) || !is_array($data['results'])) {
                throw new \RuntimeException(sprintf('Invalid API response for "%s".', $url));
            }

            yield from $data['results'];

            $url = $data['info']['next'] ?? null;

            if ($url !== null) {
                sleep($this->fetchNextPageIntervalSeconds);
            }
        }

        return $results;
    }
}