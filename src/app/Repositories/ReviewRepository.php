<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\Review;
use mysqli;

/** Gestisce la lettura, la pubblicazione e la modifica delle recensioni. */
final class ReviewRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Inserisce una recensione; l'unicità utente-film è garantita dal database. */
    public function create(Review $review): bool
    {
        $statement = $this->connection->prepare(
            'INSERT INTO reviews (user_id, movie_id, rating, content) VALUES (?, ?, ?, ?)'
        );
        try {
            $userId = $review->getUserId();
            $movieId = $review->getMovieId();
            $rating = $review->getRating();
            $content = $review->getContent();
            $statement->bind_param('iiis', $userId, $movieId, $rating, $content);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Trova la recensione di un utente per uno specifico film. */
    public function findByUserAndMovie(int $userId, int $movieId): ?Review
    {
        $statement = $this->connection->prepare(
            'SELECT id, user_id, movie_id, rating, content
             FROM reviews WHERE user_id = ? AND movie_id = ? LIMIT 1'
        );
        try {
            $statement->bind_param('ii', $userId, $movieId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row === null ? null : Review::fromDatabaseRow($row);
        } finally {
            $statement->close();
        }
    }

    /** Elenca le recensioni di un film con i dati pubblici dell'autore. */
    public function findDetailedByMovie(int $movieId): array
    {
        $statement = $this->connection->prepare(
            'SELECT r.id, r.user_id, r.movie_id, r.rating, r.content, r.created_at,
                    u.username, u.first_name, u.last_name, u.role
             FROM reviews r INNER JOIN users u ON u.id = r.user_id
             WHERE r.movie_id = ? ORDER BY r.created_at DESC, r.id DESC'
        );
        try {
            $statement->bind_param('i', $movieId);
            $statement->execute();
            $result = $statement->get_result();
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
            return $rows;
        } finally {
            $statement->close();
        }
    }

    /** Elenca le recensioni scritte da un utente, insieme ai dati dei film. */
    public function findDetailedByUser(int $userId): array
    {
        $statement = $this->connection->prepare(
            'SELECT r.id, r.user_id, r.movie_id, r.rating, r.content, r.created_at,
                    m.title AS movie_title, m.release_year, m.poster_url
             FROM reviews r INNER JOIN movies m ON m.id = r.movie_id
             WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC'
        );
        try {
            $statement->bind_param('i', $userId);
            $statement->execute();
            $result = $statement->get_result();
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
            return $rows;
        } finally {
            $statement->close();
        }
    }

    /** Recupera una recensione con film e autore, per la pagina di lettura. */
    public function findDetailedById(int $reviewId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT r.id, r.user_id, r.movie_id, r.rating, r.content, r.created_at,
                    u.username, u.first_name, u.last_name,
                    m.title AS movie_title, m.release_year
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN movies m ON m.id = r.movie_id
             WHERE r.id = ? LIMIT 1'
        );
        try {
            $statement->bind_param('i', $reviewId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row ?: null;
        } finally {
            $statement->close();
        }
    }

    /** Aggiorna una recensione soltanto se appartiene all'utente autenticato. */
    public function updateOwned(int $reviewId, int $userId, int $rating, string $content): bool
    {
        // Verifica prima la proprietà: affected_rows può essere zero anche quando i dati non cambiano.
        $check = $this->connection->prepare(
            'SELECT id FROM reviews WHERE id = ? AND user_id = ? LIMIT 1'
        );
        try {
            $check->bind_param('ii', $reviewId, $userId);
            $check->execute();
            $check->store_result();
            $isOwned = $check->num_rows === 1;
        } finally {
            $check->close();
        }

        if (!$isOwned) {
            return false;
        }

        $statement = $this->connection->prepare(
            'UPDATE reviews SET rating = ?, content = ? WHERE id = ? AND user_id = ?'
        );
        try {
            $statement->bind_param('isii', $rating, $content, $reviewId, $userId);
            $statement->execute();
            return true;
        } finally {
            $statement->close();
        }
    }

    /** Elimina una recensione soltanto se appartiene all'utente autenticato. */
    public function deleteOwned(int $reviewId, int $userId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM reviews WHERE id = ? AND user_id = ?'
        );
        try {
            $statement->bind_param('ii', $reviewId, $userId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Restituisce quante recensioni ha pubblicato un utente. */
    public function countByUser(int $userId): int
    {
        $statement = $this->connection->prepare('SELECT COUNT(*) AS total FROM reviews WHERE user_id = ?');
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

    /** Mantiene il metodo preesistente per eliminazioni interne tramite ID. */
    public function delete(int $reviewId): bool
    {
        $statement = $this->connection->prepare('DELETE FROM reviews WHERE id = ?');
        try {
            $statement->bind_param('i', $reviewId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }
}
