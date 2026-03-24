<?php

declare(strict_types=1);

namespace App\Service\Import;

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
        private CharacterRepository $characterRepository,
        private EpisodeRepository $episodeRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function import(): void
    {
        $charactersData = $this->apiClient->fetchAllCharacters();
        $episodesData = $this->apiClient->fetchAllEpisodes();

        $charactersByUrl = $this->importCharacters($charactersData);
        $this->importEpisodes($episodesData, $charactersByUrl);

        $this->entityManager->flush();
    }

    /**
     * @param array<int, array<string, mixed>> $charactersData
     *
     * @return array<string, Character>
     */
    private function importCharacters(array $charactersData): array
    {
        $charactersByUrl = [];

        foreach ($charactersData as $item) {
            $externalId = (int) ($item['id'] ?? 0);
            $name = (string) ($item['name'] ?? '');

            if ($externalId === 0 || $name === '') {
                continue;
            }

            $character = $this->characterRepository->findOneByExternalId($externalId);

            if ($character === null) {
                $character = new Character();
                $character->setExternalId($externalId);
                $this->entityManager->persist($character);
            }

            $character->setName($name);
            $character->setGender(isset($item['gender']) && is_string($item['gender']) ? $item['gender'] : null);
            $character->setStatus(isset($item['status']) && is_string($item['status']) ? $item['status'] : null);
            $character->setUrl(isset($item['url']) && is_string($item['url']) ? $item['url'] : null);

            $url = $character->getUrl();
            if ($url !== null && $url !== '') {
                $charactersByUrl[$url] = $character;
            }
        }

        return $charactersByUrl;
    }

    /**
     * @param array<int, array<string, mixed>> $episodesData
     * @param array<string, Character> $charactersByUrl
     */
    private function importEpisodes(array $episodesData, array $charactersByUrl): void
    {
        foreach ($episodesData as $item) {
            $externalId = (int) ($item['id'] ?? 0);
            $name = (string) ($item['name'] ?? '');
            $airDateRaw = (string) ($item['air_date'] ?? '');
            $episodeCode = (string) ($item['episode'] ?? '');

            if ($externalId === 0 || $name === '' || $airDateRaw === '' || $episodeCode === '') {
                continue;
            }

            $episode = $this->episodeRepository->findOneByExternalId($externalId);

            if ($episode === null) {
                $episode = new Episode();
                $episode->setExternalId($externalId);
                $this->entityManager->persist($episode);
            }

            [$season, $number] = $this->parseEpisodeCode($episodeCode);

            $episode->setName($name);
            $episode->setAirDate($this->parseAirDate($airDateRaw));
            $episode->setSeason($season);
            $episode->setNumber($number);

            $characters = $episode->getCharacters();
            $characters->clear();

            $characterUrls = $item['characters'] ?? [];
            if (!is_array($characterUrls)) {
                continue;
            }

            foreach ($characterUrls as $characterUrl) {
                if (!is_string($characterUrl)) {
                    continue;
                }

                $character = $charactersByUrl[$characterUrl] ?? null;
                if ($character === null) {
                    continue;
                }

                if (!$characters->contains($character)) {
                    $characters->add($character);
                }
            }
        }
    }

    /**
     * @return array{0:int, 1:int}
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
}