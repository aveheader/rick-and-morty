<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\Table(name: 'reviews')]
final class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $author;

    #[ORM\Column(type: Types::TEXT)]
    private string $text;

    #[ORM\Column(name: 'published_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $publishedAt;

    #[ORM\Column(type: Types::FLOAT)]
    private float $rating;

    #[ORM\ManyToOne(targetEntity: Episode::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(name: 'episode_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Episode $episode;

    public function __construct(
        string $author,
        string $text,
        \DateTimeImmutable $publishedAt,
        float $rating,
        Episode $episode,
    ) {
        $this->author = $author;
        $this->text = $text;
        $this->publishedAt = $publishedAt;
        $this->rating = $rating;
        $this->episode = $episode;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        $this->author = $author;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    public function getPublishedAt(): \DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(\DateTimeImmutable $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    public function setRating(float $rating): void
    {
        $this->rating = $rating;
    }

    public function getEpisode(): Episode
    {
        return $this->episode;
    }

    public function setEpisode(Episode $episode): void
    {
        $this->episode = $episode;
    }
}