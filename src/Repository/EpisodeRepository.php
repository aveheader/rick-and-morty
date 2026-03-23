<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Episode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}