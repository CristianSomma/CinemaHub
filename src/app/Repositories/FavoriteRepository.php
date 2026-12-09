<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\Favorite;
use CinemaHub\Models\MovieCard;
use mysqli;

/** Gestisce i film salvati dagli utenti. */
final class FavoriteRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Aggiunge un film ai preferiti dell'utente. */
    public function create(Favorite $favorite): bool
    {
        $statement = $this->connection->prepare(
            'INSERT INTO favorites (user_id, movie_id) VALUES (?, ?)'
        );
        try {
            $userId = $favorite->getUserId();
            $movieId = $favorite->getMovieId();
            $statement->bind_param('ii', $userId, $movieId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Rimuove un film dai preferiti dell'utente. */
    public function delete(int $userId, int $movieId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM favorites WHERE user_id = ? AND movie_id = ?'
        );
        try {
            $statement->bind_param('ii', $userId, $movieId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Verifica se un film è già presente tra i preferiti dell'utente. */
    public function exists(int $userId, int $movieId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT user_id FROM favorites WHERE user_id = ? AND movie_id = ?'
        );
        try {
            $statement->bind_param('ii', $userId, $movieId);
            $statement->execute();
            $statement->store_result();
            return $statement->num_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Recupera la lista dei preferiti con gli stessi dati sintetici del catalogo. */
    public function findCardsByUserId(int $userId): array
    {
        $statement = $this->connection->prepare(
            'SELECT m.id, m.title, m.description,
                    CONCAT(d.first_name, " ", d.last_name) AS director_name,
                    GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ", ") AS genre,
                    m.release_year, m.duration_minutes AS duration,
                    COALESCE(mr.average_rating, 0) AS average_rating,
                    COALESCE(mr.reviews_count, 0) AS reviews_count,
                    m.poster_url
             FROM favorites f
             INNER JOIN movies m ON m.id = f.movie_id
             INNER JOIN directors d ON d.id = m.director_id
             LEFT JOIN movie_genre mg ON mg.movie_id = m.id
             LEFT JOIN genres g ON g.id = mg.genre_id
             LEFT JOIN movie_ratings mr ON mr.movie_id = m.id
             WHERE f.user_id = ?
             GROUP BY m.id, m.title, m.description, m.release_year, m.duration_minutes,
                      m.poster_url, d.first_name, d.last_name, mr.average_rating, mr.reviews_count
             ORDER BY MAX(f.created_at) DESC'
        );
        try {
            $statement->bind_param('i', $userId);
            $statement->execute();
            $result = $statement->get_result();
            $cards = [];
            while ($row = $result->fetch_assoc()) {
                $cards[] = MovieCard::fromDatabaseRow($row);
            }
            $result->free();
            return $cards;
        } finally {
            $statement->close();
        }
    }

    /** Restituisce il numero di film salvati dall'utente. */
    public function countByUser(int $userId): int
    {
        $statement = $this->connection->prepare('SELECT COUNT(*) AS total FROM favorites WHERE user_id = ?');
        try {
            $statement->bind_param('i', $userId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return (int) ($row['total'] ?? 0);
        } finally {
            $statement->close();
        }
    }
}
