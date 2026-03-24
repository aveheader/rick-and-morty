<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Import\RickAndMortyImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:import:rick-and-morty',
    description: 'Import characters and episodes from Rick and Morty API.',
)]
final class ImportRickAndMortyCommand extends Command
{
    public function __construct(
        private readonly RickAndMortyImportService $importService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Import started.</info>');

        try {
            $this->importService->import();
        } catch (\Throwable $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::FAILURE;
        }

        $output->writeln('<info>Import finished successfully.</info>');

        return Command::SUCCESS;
    }
}