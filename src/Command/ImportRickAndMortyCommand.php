<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Character;
use App\Entity\Episode;
use App\Integration\RickAndMortyAPI\DTO\RickAndMortyApiResponseCharacterDTO;
use App\Integration\RickAndMortyAPI\DTO\RickAndMortyApiResponseEpisodeDTO;
use App\Integration\RickAndMortyAPI\RickAndMortyApiClient;
use App\Repository\CharacterRepository;
use App\Repository\EpisodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Реализовать запуск команды по крону, но импортировать все данные каждый раз не имеет смысла,
// В реальном проекте необходимо реализовать импорт эпизодов и персонажей, которых нет еще в БД проекта.
#[AsCommand(
    name: 'app:import:rick-and-morty',
    description: 'Import characters and episodes from Rick and Morty API.',
)]
final class ImportRickAndMortyCommand extends Command
{
    public function __construct(
        private readonly RickAndMortyApiClient $apiClient,
        private readonly CharacterRepository $characterRepository,
        private readonly EpisodeRepository $episodeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->comment('Import characters...');

        $charactersByUrl = [];

        /** @var RickAndMortyApiResponseCharacterDTO $character */
        foreach ($io->progressIterate($this->apiClient->fetchAllCharacters()) as $character) {
            $charactersByUrl[$character->url] = $this->importCharacter($character);
        }

        $this->entityManager->flush();

        $io->comment('Characters import completed');

        $io->comment('Import episodes...');

        /** @var RickAndMortyApiResponseEpisodeDTO $episode */
        foreach ($io->progressIterate($this->apiClient->fetchAllEpisodes()) as $episode) {
            $this->importEpisode($episode, $charactersByUrl);
        }

        $this->entityManager->flush();

        $io->comment('Episodes import completed');

        $io->success('All done!');

        return Command::SUCCESS;
    }

    private function importCharacter(RickAndMortyApiResponseCharacterDTO $character): Character
    {
        $characterEntity = $this->characterRepository->findOneByExternalId($character->id);

        if ($characterEntity === null) {
            $characterEntity = new Character($character->id, $character->name);
            $this->entityManager->persist($characterEntity);
        }

        $characterEntity->setGender($character->gender);
        $characterEntity->setStatus($character->status);
        $characterEntity->setUrl($character->url);

        return $characterEntity;
    }

    /**
     * @param array<string, Character> $charactersByUrl
     */
    private function importEpisode(RickAndMortyApiResponseEpisodeDTO $episode, array $charactersByUrl): Episode
    {
        $episodeEntity = $this->episodeRepository->findOneByExternalId($episode->id);

        [$season, $number] = $this->parseEpisodeCode($episode->episode);
        $airDate = $this->parseAirDate($episode->air_date);

        if ($episodeEntity === null) {
            $episodeEntity = new Episode(
                $episode->id,
                $episode->name,
                $airDate,
                $season,
                $number,
            );

            $this->entityManager->persist($episodeEntity);
        } else {
            $episodeEntity->setName($episode->name);
            $episodeEntity->setAirDate($airDate);
            $episodeEntity->setSeason($season);
            $episodeEntity->setNumber($number);
        }

        $characters = $episodeEntity->getCharacters();
        $characters->clear();

        foreach ($episode->characters as $characterUrl) {
            $character = $charactersByUrl[$characterUrl] ?? null;

            if ($character === null) {
                continue;
            }

            if (!$characters->contains($character)) {
                $characters->add($character);
            }
        }

        return $episodeEntity;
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