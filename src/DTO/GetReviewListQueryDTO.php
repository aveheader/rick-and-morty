<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class GetReviewListQueryDTO
{
    private const string DEFAULT_SORTING_FIELD = 'airDate';
    private const string DEFAULT_SORTING_DIRECTION = 'ASC';

    public function __construct(
        public ?int $season = null,
        public ?int $characterId = null,
        public ?\DateTimeImmutable $dateFrom = null,
        public ?\DateTimeImmutable $dateTo = null,
        // По-хорошему нужно добавить сортировку по среднему рейтингу, но для этого нужно сделать расчёт этого среднего
        // рейтинга. При добавлении отзыва можно публиковать событие и асинхронно выполнять перерасчёт среднего
        // рейтинга и сохранять его в сущность эпизода.
        #[Assert\Choice(choices: ['airDate'])]
        public string $sortField = self::DEFAULT_SORTING_FIELD,
        #[Assert\Choice(choices: ['ASC', 'DESC'])]
        public string $sortDirection = self::DEFAULT_SORTING_DIRECTION,
        public int $page = 1,
        public int $perPage = 20,
    ) {
    }
}