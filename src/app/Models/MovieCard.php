<?php
declare(strict_types=1);

namespace CinemaHub\Models;

/** Modello leggero usato per mostrare un film nelle liste del catalogo. */
final class MovieCard
{
    public function __construct(
        private readonly int $id,
        private readonly string $title,
        private readonly string $description,
        private readonly string $directorName,
        private readonly string $genre,
        private readonly int $releaseYear,
        private readonly int $duration,
        private readonly float $averageRating,
        private readonly string $posterUrl,
        private readonly int $reviewCount = 0
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getDirectorName(): string { return $this->directorName; }
    public function getGenre(): string { return $this->genre; }
    public function getReleaseYear(): int { return $this->releaseYear; }
    public function getDuration(): int { return $this->duration; }
    public function getAverageRating(): float { return $this->averageRating; }
    public function getPosterUrl(): string { return $this->posterUrl; }
    public function getReviewCount(): int { return $this->reviewCount; }

    /** Trasforma una riga SQL nel modello usato dai componenti grafici. */
    public static function fromDatabaseRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['title'],
            (string) ($row['description'] ?? ''),
            (string) ($row['director_name'] ?? 'Regista sconosciuto'),
            (string) ($row['genre'] ?? ''),
            (int) $row['release_year'],
            (int) ($row['duration'] ?? $row['duration_minutes'] ?? 0),
            (float) ($row['average_rating'] ?? 0),
            (string) ($row['poster_url'] ?? ''),
            (int) ($row['reviews_count'] ?? 0)
        );
    }
}
