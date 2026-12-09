<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\MovieGenre;
use mysqli;

/** Gestisce la relazione molti-a-molti tra film e generi. */
final class MovieGenreRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Associa un genere a un film. */
    public function create(MovieGenre $movieGenre): bool
    {
        $statement = $this->connection->prepare(
            'INSERT INTO movie_genre (movie_id, genre_id) VALUES (?, ?)'
        );
        try {
            $movieId = $movieGenre->getMovieId();
            $genreId = $movieGenre->getGenreId();
            $statement->bind_param('ii', $movieId, $genreId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Sostituisce in blocco i generi associati a un film. */
    public function sync(int $movieId, array $genreIds): void
    {
        $delete = $this->connection->prepare('DELETE FROM movie_genre WHERE movie_id = ?');
        try {
            $delete->bind_param('i', $movieId);
            $delete->execute();
        } finally {
            $delete->close();
        }

        $insert = $this->connection->prepare(
            'INSERT INTO movie_genre (movie_id, genre_id) VALUES (?, ?)'
        );
        try {
            foreach (array_unique(array_map('intval', $genreIds)) as $genreId) {
                if ($genreId <= 0) {
                    continue;
                }
                $insert->bind_param('ii', $movieId, $genreId);
                $insert->execute();
            }
        } finally {
            $insert->close();
        }
    }

    /** Recupera gli ID dei generi associati a un film. */
    public function findGenreIdsByMovie(int $movieId): array
    {
        $statement = $this->connection->prepare(
            'SELECT genre_id FROM movie_genre WHERE movie_id = ? ORDER BY genre_id'
        );
        try {
            $statement->bind_param('i', $movieId);
            $statement->execute();
            $result = $statement->get_result();
            $ids = [];
            while ($row = $result->fetch_assoc()) {
                $ids[] = (int) $row['genre_id'];
            }
            $result->free();
            return $ids;
        } finally {
            $statement->close();
        }
    }

    /** Rimuove una singola associazione film-genere. */
    public function delete(int $movieId, int $genreId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM movie_genre WHERE movie_id = ? AND genre_id = ?'
        );
        try {
            $statement->bind_param('ii', $movieId, $genreId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }
}
