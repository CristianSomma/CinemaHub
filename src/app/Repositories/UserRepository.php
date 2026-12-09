<?php
declare(strict_types=1);

namespace CinemaHub\Repositories;

use CinemaHub\Models\User;
use mysqli;

/** Contiene le query SQL relative agli account. */
final class UserRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /** Cerca un utente usando username o indirizzo e-mail. */
    public function findByIdentifier(string $identifier): ?User
    {
        $sql = 'SELECT id, username, email, password_hash, first_name, last_name, role
                FROM users WHERE username = ? OR email = ? LIMIT 1';
        $statement = $this->connection->prepare($sql);
        try {
            $statement->bind_param('ss', $identifier, $identifier);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row === null ? null : User::fromDatabaseRow($row);
        } finally {
            $statement->close();
        }
    }

    /** Recupera il profilo e la data di registrazione di un utente. */
    public function findProfileById(int $userId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, username, email, first_name, last_name, role, created_at
             FROM users WHERE id = ? LIMIT 1'
        );
        try {
            $statement->bind_param('i', $userId);
            $statement->execute();
            $result = $statement->get_result();
            $row = $result->fetch_assoc();
            $result->free();
            return $row ?: null;
        } finally {
            $statement->close();
        }
    }

    /** Inserisce un account con password già protetta tramite password_hash(). */
    public function create(User $user): bool
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role)
                VALUES (?, ?, ?, ?, ?, ?)';
        $statement = $this->connection->prepare($sql);
        try {
            $username = $user->getUsername();
            $email = $user->getEmail();
            $passwordHash = $user->getPasswordHash();
            $firstName = $user->getFirstName();
            $lastName = $user->getLastName();
            $role = $user->getRole();
            $statement->bind_param('ssssss', $username, $email, $passwordHash, $firstName, $lastName, $role);
            $statement->execute();
            return $statement->affected_rows === 1;
        } finally {
            $statement->close();
        }
    }
}
