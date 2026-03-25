<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EpisodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EpisodeRepository::class)]
#[ORM\Table(name: 'episodes')]
final class Episode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(name: 'external_id', type: Types::INTEGER, unique: true)]
    private int $externalId;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(name: 'air_date', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $airDate;

    #[ORM\Column(type: Types::INTEGER)]
    private int $season;

    #[ORM\Column(type: Types::INTEGER)]
    private int $number;

    /** @var Collection<int, Character> */
    #[ORM\ManyToMany(targetEntity: Character::class)]
    #[ORM\JoinTable(name: 'episode_characters')]
    private Collection $characters;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'episode', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $reviews;

    public function __construct(
        int $externalId,
        string $name,
        \DateTimeImmutable $airDate,
        int $season,
        int $number,
    ) {
        $this->externalId = $externalId;
        $this->name = $name;
        $this->airDate = $airDate;
        $this->season = $season;
        $this->number = $number;
        $this->characters = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExternalId(): int
    {
        return $this->externalId;
    }

    public function setExternalId(int $externalId): void
    {
        $this->externalId = $externalId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getAirDate(): \DateTimeImmutable
    {
        return $this->airDate;
    }

    public function setAirDate(\DateTimeImmutable $airDate): void
    {
        $this->airDate = $airDate;
    }

    public function getSeason(): int
    {
        return $this->season;
    }

    public function setSeason(int $season): void
    {
        $this->season = $season;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): void
    {
        $this->number = $number;
    }

    /** @return Collection<int, Character> */
    public function getCharacters(): Collection
    {
        return $this->characters;
    }

    /** @return Collection<int, Review> */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }
}