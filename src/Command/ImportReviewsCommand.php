<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Import\ReviewImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:import:reviews',
    description: 'Imports reviews for episodes from JSON file.',
)]
final class ImportReviewsCommand extends Command
{
    public function __construct(
        private readonly ReviewImportService $reviewImportService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Reviews import started.</info>');

        try {
            $this->reviewImportService->importFromJsonFile('data/rick_and_morty_reviews_50000_clean.json');
        } catch (\Throwable $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::FAILURE;
        }

        $output->writeln('<info>Reviews import finished successfully.</info>');

        return Command::SUCCESS;
    }
}