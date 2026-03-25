<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Episode;
use App\Entity\Review;
use App\Repository\EpisodeRepository;
use App\Service\Rating\ReviewRatingCalculatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import:reviews',
    description: 'Imports reviews for episodes from JSON file.',
)]
final class ImportReviewsCommand extends Command
{
    private const string ARGUMENT_SOURCE = 'source';

    private readonly Generator $faker;

    public function __construct(
        private readonly EpisodeRepository $episodeRepository,
        private readonly ReviewRatingCalculatorInterface $reviewRatingCalculator,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();

        $this->faker = Factory::create();
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        ini_set('memory_limit', '256M');
    }

    protected function configure(): void
    {
        $this
            ->addArgument(self::ARGUMENT_SOURCE, InputArgument::REQUIRED)
            ->addUsage('data/rick_and_morty_reviews_50000_clean.json')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->comment('Reviews import started...');

        $inputReviews = $this->getInputReviews($input);

        $episodeIds = $this->episodeRepository->findAllIds();

        /** @var int $episodeId */
        foreach ($io->progressIterate($episodeIds) as $episodeId) {
            $this->generateEpisodeReviews($episodeId, $inputReviews);
        }

        $io->success('All done!');

        return Command::SUCCESS;
    }

    private function generateEpisodeReviews(int $episodeId, array $inputReviews): void
    {
        $episodeRef = $this->entityManager->getReference(Episode::class, $episodeId);

        $episodeReviewsTexts = $this->faker->randomElements($inputReviews, random_int(50, 500));

        foreach ($episodeReviewsTexts as $reviewText) {
            $review = new Review(
                author: $this->faker->name(),
                text: $reviewText,
                publishedAt: \DateTimeImmutable::createFromMutable(
                    $this->faker->dateTimeBetween('-2 years', 'now')
                ),
                rating: $this->reviewRatingCalculator->calculate($reviewText),
                episode: $episodeRef,
            );

            $this->entityManager->persist($review);
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @return string[]
     */
    private function getInputReviews(InputInterface $input): array
    {
        $json = file_get_contents($this->getArgumentFilePath($input));

        if ($json === false) {
            throw new \RuntimeException('Cannot read json file.');
        }

        return json_decode(
            json: $json,
            associative: true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    private function getArgumentFilePath(InputInterface $input): string
    {
        return $input->getArgument(self::ARGUMENT_SOURCE)
            ?? throw new \RuntimeException(sprintf('Аргумент %s обязателен', self::ARGUMENT_SOURCE));
    }
}