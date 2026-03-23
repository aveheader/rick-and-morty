<?php

declare(strict_types=1);

namespace App\Infrastructure\Api;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class RickAndMortyApiClient
{
    private const string BASE_URI = 'https://rickandmortyapi.com/api';
    private const int MAX_ATTEMPTS = 5;
    private const int RETRY_DELAY_SECONDS = 5;
    private const int REQUEST_DELAY_MICROSECONDS = 500000;

    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllEpisodes(): array
    {
        return $this->fetchAllPaginated('/episode');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllCharacters(): array
    {
        return $this->fetchAllPaginated('/character');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchAllPaginated(string $path): array
    {
        $results = [];
        $url = self::BASE_URI . $path;

        while ($url !== null) {
            $data = $this->requestWithRetry($url);

            if (!isset($data['results']) || !is_array($data['results'])) {
                throw new \RuntimeException(sprintf('Unexpected API response for path "%s".', $path));
            }

            foreach ($data['results'] as $item) {
                if (is_array($item)) {
                    $results[] = $item;
                }
            }

            $next = $data['info']['next'] ?? null;
            $url = is_string($next) && $next !== '' ? $next : null;

            if ($url !== null) {
                usleep(self::REQUEST_DELAY_MICROSECONDS);
            }
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    private function requestWithRetry(string $url): array
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; ++$attempt) {
            try {
                $response = $this->httpClient->request('GET', $url);
                $statusCode = $response->getStatusCode();

                if ($statusCode === 429) {
                    if ($attempt === self::MAX_ATTEMPTS) {
                        throw new \RuntimeException(sprintf('API rate limit exceeded for "%s".', $url));
                    }

                    sleep(self::RETRY_DELAY_SECONDS);
                    continue;
                }

                return $response->toArray();
            } catch (TransportExceptionInterface $exception) {
                $lastException = $exception;

                if ($attempt === self::MAX_ATTEMPTS) {
                    break;
                }

                sleep(self::RETRY_DELAY_SECONDS);
            }
        }

        throw new \RuntimeException(
            sprintf('Failed to fetch data from "%s".', $url),
            previous: $lastException,
        );
    }
}