<?php

declare(strict_types=1);

namespace App\Infrastructure\Api;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RickAndMortyApiClient
{
    private const string BASE_URI = 'https://rickandmortyapi.com/api';

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllCharacters(): array
    {
        return $this->fetchAll('/character');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllEpisodes(): array
    {
        return $this->fetchAll('/episode');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchAll(string $path): array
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

            foreach ($data['results'] as $item) {
                if (is_array($item)) {
                    $results[] = $item;
                }
            }

            $next = $data['info']['next'] ?? null;
            $url = is_string($next) && $next !== '' ? $next : null;

            if ($url !== null) {
                usleep(300000);
            }
        }

        return $results;
    }
}