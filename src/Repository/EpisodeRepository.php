<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Episode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

final class EpisodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Episode::class);
    }

    public function findOneByExternalId(int $externalId): ?Episode
    {
        return $this->findOneBy(['externalId' => $externalId]);
    }

    /**
     * @return list<int>
     */
    public function findAllIds(): array
    {
        return array_map(
            static fn (mixed $id): int => (int) $id,
            $this->createQueryBuilder('e')
                ->select('e.id')
                ->getQuery()
                ->getSingleColumnResult()
        );
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     airDate: \DateTimeImmutable,
     *     season: int,
     *     number: int,
     *     reviewsCount: int,
     *     averageRating: ?float
     * }>
     */
    public function findEpisodesList(
        ?int $season = null,
        string $sort = 'airDate',
        string $direction = 'asc',
        int $page = 1,
        int $limit = 20,
        ?\DateTimeImmutable $dateFrom = null,
        ?\DateTimeImmutable $dateTo = null,
        ?int $characterId = null,
    ): array {
        $allowedSorts = [
            'airDate' => 'e.airDate',
            'averageRating' => 'averageRating',
        ];

        $sortField = $allowedSorts[$sort] ?? 'e.airDate';
        $sortDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('e')
            // Средний рейтинг считается на лету через AVG по отзывам.
            // Для реального проектного решения лучше хранить это значение в сущности Episode
            // и актуализировать при изменении отзывов, но здесь выбран
            // более простой вариант без денормализации.
            ->leftJoin('e.reviews', 'r')
            ->select('e.id AS id')
            ->addSelect('e.name AS name')
            ->addSelect('e.airDate AS airDate')
            ->addSelect('e.season AS season')
            ->addSelect('e.number AS number')
            ->addSelect('COUNT(DISTINCT r.id) AS reviewsCount')
            ->addSelect('AVG(r.rating) AS averageRating')
            ->groupBy('e.id')
            ->orderBy($sortField, $sortDirection)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $this->applyFilters($qb, $season, $dateFrom, $dateTo, $characterId);

        if ($sortField !== 'e.airDate') {
            $qb->addOrderBy('e.airDate', 'ASC');
        }

        $rows = $qb->getQuery()->getResult();

        return array_map(
            static function (array $row): array {
                return [
                    'id' => (int) $row['id'],
                    'name' => (string) $row['name'],
                    'airDate' => $row['airDate'],
                    'season' => (int) $row['season'],
                    'number' => (int) $row['number'],
                    'reviewsCount' => (int) $row['reviewsCount'],
                    'averageRating' => $row['averageRating'] !== null ? round((float) $row['averageRating'], 1) : null,
                ];
            },
            $rows
        );
    }

    public function countEpisodes(
        ?int $season = null,
        ?\DateTimeImmutable $dateFrom = null,
        ?\DateTimeImmutable $dateTo = null,
        ?int $characterId = null,
    ): int {
        $qb = $this->createQueryBuilder('e')
            ->select('COUNT(DISTINCT e.id)');

        $this->applyFilters($qb, $season, $dateFrom, $dateTo, $characterId);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function applyFilters(
        QueryBuilder $qb,
        ?int $season,
        ?\DateTimeImmutable $dateFrom,
        ?\DateTimeImmutable $dateTo,
        ?int $characterId,
    ): void {
        if ($season !== null) {
            $qb->andWhere('e.season = :season')
                ->setParameter('season', $season);
        }

        if ($dateFrom !== null) {
            $qb->andWhere('e.airDate >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo !== null) {
            $qb->andWhere('e.airDate <= :dateTo')
                ->setParameter('dateTo', $dateTo);
        }

        if ($characterId !== null) {
            $qb->innerJoin('e.characters', 'c_filter')
                ->andWhere('c_filter.id = :characterId')
                ->setParameter('characterId', $characterId);
        }
    }
}