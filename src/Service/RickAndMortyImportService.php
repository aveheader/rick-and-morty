<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Character;
use App\Entity\Episode;
use App\Infrastructure\Api\RickAndMortyApiClient;
use App\Repository\CharacterRepository;
use App\Repository\EpisodeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class RickAndMortyImportService
{
    public function __construct(
        private RickAndMortyApiClient $apiClient,
        private EpisodeRepository $episodeRepository,
        private CharacterRepository $characterRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function import(): void
    {
        $charactersData = $this->apiClient->fetchAllCharacters();
        $episodesData = $this->apiClient->fetchAllEpisodes();

        $charactersByApiUrl = $this->importCharacters($charactersData);
        $this->importEpisodes($episodesData, $charactersByApiUrl);

        $this->entityManager->flush();
    }

    /**
     * @param array<int, array<string, mixed>> $charactersData
     *
     * @return array<string, Character>
     */
    private function importCharacters(array $charactersData): array
    {
        $charactersByApiUrl = [];

        foreach ($charactersData as $item) {
            $character = $this->saveCharacter($item);

            $url = $character->getUrl();
            if ($url !== null && $url !== '') {
                $charactersByApiUrl[$url] = $character;
            }
        }

        return $charactersByApiUrl;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function saveCharacter(array $item): Character
    {
        $externalId = $this->extractRequiredInt($item, 'id');

        $character = $this->characterRepository->findOneByExternalId($externalId);

        if ($character === null) {
            $character = new Character();
            $character->setExternalId($externalId);

            $this->entityManager->persist($character);
        }

        $character->setName($this->extractRequiredString($item, 'name'));
        $character->setGender($this->extractNullableString($item, 'gender'));
        $character->setStatus($this->extractNullableString($item, 'status'));
        $character->setUrl($this->extractNullableString($item, 'url'));

        return $character;
    }

    /**
     * @param array<int, array<string, mixed>> $episodesData
     * @param array<string, Character> $charactersByApiUrl
     */
    private function importEpisodes(array $episodesData, array $charactersByApiUrl): void
    {
        foreach ($episodesData as $item) {
            $this->saveEpisode($item, $charactersByApiUrl);
        }
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, Character> $charactersByApiUrl
     */
    private function saveEpisode(array $item, array $charactersByApiUrl): void
    {
        $externalId = $this->extractRequiredInt($item, 'id');
        $episode = $this->episodeRepository->findOneByExternalId($externalId);

        if ($episode === null) {
            $episode = new Episode();
            $episode->setExternalId($externalId);

            $this->entityManager->persist($episode);
        }

        $episode->setName($this->extractRequiredString($item, 'name'));
        $episode->setAirDate(
            $this->parseAirDate($this->extractRequiredString($item, 'air_date'))
        );

        [$season, $number] = $this->parseEpisodeCode(
            $this->extractRequiredString($item, 'episode')
        );

        $episode->setSeason($season);
        $episode->setNumber($number);

        $this->syncEpisodeCharacters($episode, $item, $charactersByApiUrl);
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, Character> $charactersByApiUrl
     */
    private function syncEpisodeCharacters(Episode $episode, array $item, array $charactersByApiUrl): void
    {
        $characters = $episode->getCharacters();
        $characters->clear();

        $characterUrls = $item['characters'] ?? [];

        if (!is_array($characterUrls)) {
            throw new \RuntimeException('Episode characters field must be an array.');
        }

        foreach ($characterUrls as $characterUrl) {
            if (!is_string($characterUrl)) {
                continue;
            }

            $character = $charactersByApiUrl[$characterUrl] ?? null;

            if ($character === null) {
                continue;
            }

            if (!$characters->contains($character)) {
                $characters->add($character);
            }
        }
    }

    /**
     * @return array{0:int,1:int}
     */
    private function parseEpisodeCode(string $episodeCode): array
    {
        if (!preg_match('/^S(\d{2})E(\d{2})$/', $episodeCode, $matches)) {
            throw new \RuntimeException(sprintf('Invalid episode code "%s".', $episodeCode));
        }

        return [(int) $matches[1], (int) $matches[2]];
    }

    private function parseAirDate(string $airDate): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('F j, Y', $airDate);

        if ($date === false) {
            throw new \RuntimeException(sprintf('Invalid air date "%s".', $airDate));
        }

        return $date;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractRequiredInt(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (!is_int($value)) {
            throw new \RuntimeException(sprintf('Field "%s" must be an integer.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractRequiredString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value) || $value === '') {
            throw new \RuntimeException(sprintf('Field "%s" must be a non-empty string.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractNullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}