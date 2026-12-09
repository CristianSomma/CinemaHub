<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\Director;
use mysqli;

/** Contiene le query SQL relative ai registi. */
final class DirectorRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Verifica l'esistenza di un regista tramite ID. */
    public function existsById(int $directorId): bool
    {
        $statement = $this->connection->prepare('SELECT id FROM directors WHERE id = ?');
        try {
            $statement->bind_param('i', $directorId);
            $statement->execute();
            $statement->store_result();
            return $statement->num_rows === 1;
        } finally {
            $statement->close();
        }
    }

    /** Restituisce tutti i registi disponibili per il modulo di inserimento film. */
    public function findAll(): array
    {
        $result = $this->connection->query(
            'SELECT id, first_name, last_name, birth_date, death_date,
                    nationality, biography, photo_url
             FROM directors ORDER BY last_name, first_name'
        );
        try {
            $directors = [];
            while ($row = $result->fetch_assoc()) {
                $directors[] = Director::fromDatabaseRow($row);
            }
            return $directors;
        } finally {
            $result->free();
        }
    }

    /** Recupera un regista completo oppure null. */
    public function findById(int $directorId): ?Director
    {
        $statement = $this->connection->prepare(
            'SELECT id, first_name, last_name, birth_date, death_date,
                    nationality, biography, photo_url
             FROM directors WHERE id = ? LIMIT 1'
        );
        try {
            $statement->bind_param('i', $directorId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row === null ? null : Director::fromDatabaseRow($row);
        } finally {
            $statement->close();
        }
    }
}
