<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\Movie;
use CinemaHub\Models\MovieCard;
use mysqli;

/** Gestisce le query SQL del catalogo dei film. */
final class MovieRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Inserisce un film e lascia al chiamante la gestione della transazione. */
    public function create(Movie $movie): bool
    {
        $sql = 'INSERT INTO movies (
                    title, director_id, release_year, duration_minutes,
                    usa_rating, it_rating, description, poster_url
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $statement = $this->connection->prepare($sql);

        try {
            $title = $movie->getTitle();
            $directorId = $movie->getDirectorId();
            $releaseYear = $movie->getReleaseYear();
            $duration = $movie->getDurationMinutes();
            $usaRating = $movie->getUsaRating();
            $italianRating = $movie->getItalianRating();
            $description = $movie->getDescription();
            $posterPath = $movie->getPosterPath();
            $statement->bind_param(
                'siiissss',
                $title,
                $directorId,
                $releaseYear,
                $duration,
                $usaRating,
                $italianRating,
                $description,
                $posterPath
            );
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Aggiorna i dati di un film già presente nel catalogo. */
    public function update(Movie $movie): bool
    {
        if ($movie->getId() === null) {
            throw new \InvalidArgumentException('Identificativo del film mancante.');
        }

        $sql = 'UPDATE movies
                SET title = ?, director_id = ?, release_year = ?, duration_minutes = ?,
                    usa_rating = ?, it_rating = ?, description = ?, poster_url = ?
                WHERE id = ?';
        $statement = $this->connection->prepare($sql);

        try {
            $id = $movie->getId();
            $title = $movie->getTitle();
            $directorId = $movie->getDirectorId();
            $releaseYear = $movie->getReleaseYear();
            $duration = $movie->getDurationMinutes();
            $usaRating = $movie->getUsaRating();
            $italianRating = $movie->getItalianRating();
            $description = $movie->getDescription();
            $posterPath = $movie->getPosterPath();
            $statement->bind_param(
                'siiissssi',
                $title,
                $directorId,
                $releaseYear,
                $duration,
                $usaRating,
                $italianRating,
                $description,
                $posterPath,
                $id
            );
            $statement->execute();
            return $statement->affected_rows >= 0;
        } finally {
            $statement->close();
        }
    }

    /** Elimina un film; le relazioni e le recensioni collegate seguono i vincoli SQL. */
    public function delete(int $movieId): bool
    {
        $statement = $this->connection->prepare('DELETE FROM movies WHERE id = ?');
        try {
            $statement->bind_param('i', $movieId);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Recupera un film tramite ID oppure null se non esiste. */
    public function findById(int $movieId): ?Movie
    {
        $statement = $this->connection->prepare(
            'SELECT id, title, director_id, release_year, duration_minutes,
                    usa_rating, it_rating, description, poster_url
             FROM movies WHERE id = ? LIMIT 1'
        );
        try {
            $statement->bind_param('i', $movieId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row === null ? null : Movie::fromDatabaseRow($row);
        } finally {
            $statement->close();
        }
    }

    /** Recupera i dati completi da mostrare nella pagina di dettaglio di un film. */
    public function findDetailsById(int $movieId): ?array
    {
        $sql = 'SELECT m.id, m.title, m.director_id, m.release_year,
                       m.duration_minutes, m.usa_rating, m.it_rating,
                       m.description, m.poster_url,
                       CONCAT(d.first_name, " ", d.last_name) AS director_name,
                       GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ", ") AS genres,
                       COALESCE(mr.average_rating, 0) AS average_rating,
                       COALESCE(mr.reviews_count, 0) AS reviews_count
                FROM movies m
                INNER JOIN directors d ON d.id = m.director_id
                LEFT JOIN movie_genre mg ON mg.movie_id = m.id
                LEFT JOIN genres g ON g.id = mg.genre_id
                LEFT JOIN movie_ratings mr ON mr.movie_id = m.id
                WHERE m.id = ?
                GROUP BY m.id, m.title, m.director_id, m.release_year, m.duration_minutes,
                         m.usa_rating, m.it_rating, m.description, m.poster_url,
                         d.first_name, d.last_name, mr.average_rating, mr.reviews_count
                LIMIT 1';
        $statement = $this->connection->prepare($sql);
        try {
            $statement->bind_param('i', $movieId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row ?: null;
        } finally {
            $statement->close();
        }
    }

    /** Restituisce i film del catalogo, applicando i filtri di ricerca disponibili. */
    public function searchCards(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $sql = 'SELECT m.id, m.title, m.description,
                       CONCAT(d.first_name, " ", d.last_name) AS director_name,
                       GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ", ") AS genre,
                       m.release_year, m.duration_minutes AS duration,
                       COALESCE(mr.average_rating, 0) AS average_rating,
                       COALESCE(mr.reviews_count, 0) AS reviews_count,
                       m.poster_url
                FROM movies m
                INNER JOIN directors d ON d.id = m.director_id
                LEFT JOIN movie_genre mg ON mg.movie_id = m.id
                LEFT JOIN genres g ON g.id = mg.genre_id
                LEFT JOIN movie_ratings mr ON mr.movie_id = m.id
                WHERE 1 = 1';
        $params = [];

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $sql .= ' AND (m.title LIKE ? OR m.description LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $genreId = filter_var($filters['genre_id'] ?? null, FILTER_VALIDATE_INT);
        if ($genreId !== false && $genreId !== null && $genreId > 0) {
            $sql .= ' AND EXISTS (SELECT 1 FROM movie_genre mgf WHERE mgf.movie_id = m.id AND mgf.genre_id = ?)';
            $params[] = $genreId;
        }

        $yearFrom = filter_var($filters['year_from'] ?? null, FILTER_VALIDATE_INT);
        if ($yearFrom !== false && $yearFrom !== null && $yearFrom > 0) {
            $sql .= ' AND m.release_year >= ?';
            $params[] = $yearFrom;
        }

        $yearTo = filter_var($filters['year_to'] ?? null, FILTER_VALIDATE_INT);
        if ($yearTo !== false && $yearTo !== null && $yearTo > 0) {
            $sql .= ' AND m.release_year <= ?';
            $params[] = $yearTo;
        }

        $durationMin = filter_var($filters['duration_min'] ?? null, FILTER_VALIDATE_INT);
        if ($durationMin !== false && $durationMin !== null && $durationMin > 0) {
            $sql .= ' AND m.duration_minutes >= ?';
            $params[] = $durationMin;
        }

        $sql .= ' GROUP BY m.id, m.title, m.description, m.release_year, m.duration_minutes,
                           m.poster_url, d.first_name, d.last_name,
                           mr.average_rating, mr.reviews_count
                  ORDER BY m.title ASC LIMIT ? OFFSET ?';
        $params[] = max(1, min($limit, 200));
        $params[] = max(0, $offset);

        $result = $this->connection->execute_query($sql, $params);
        try {
            $cards = [];
            while ($row = $result->fetch_assoc()) {
                $cards[] = MovieCard::fromDatabaseRow($row);
            }
            return $cards;
        } finally {
            $result->free();
        }
    }

    /** Legge i dati usati dal pannello di amministrazione, compresi gli ID dei generi. */
    public function getAllForManagement(): array
    {
        $sql = 'SELECT m.id, m.title, m.director_id, m.release_year,
                       m.duration_minutes, m.usa_rating, m.it_rating,
                       m.description, m.poster_url,
                       CONCAT(d.first_name, " ", d.last_name) AS director_name,
                       GROUP_CONCAT(DISTINCT mg.genre_id ORDER BY mg.genre_id) AS genre_ids
                FROM movies m
                INNER JOIN directors d ON d.id = m.director_id
                LEFT JOIN movie_genre mg ON mg.movie_id = m.id
                GROUP BY m.id, m.title, m.director_id, m.release_year, m.duration_minutes,
                         m.usa_rating, m.it_rating, m.description, m.poster_url,
                         d.first_name, d.last_name
                ORDER BY m.title';
        $result = $this->connection->query($sql);
        try {
            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $result->free();
        }
    }

    /** Mantiene compatibilità con il metodo originario usato dal progetto. */
    public function getPaginated(int $limit, int $offset): array
    {
        return $this->searchCards([], $limit, $offset);
    }

    /** Restituisce tutti i film come modelli Movie. */
    public function getAll(): array
    {
        $result = $this->connection->query(
            'SELECT id, title, director_id, release_year, duration_minutes,
                    usa_rating, it_rating, description, poster_url
             FROM movies ORDER BY title'
        );
        try {
            $movies = [];
            while ($row = $result->fetch_assoc()) {
                $movies[] = Movie::fromDatabaseRow($row);
            }
            return $movies;
        } finally {
            $result->free();
        }
    }
}
