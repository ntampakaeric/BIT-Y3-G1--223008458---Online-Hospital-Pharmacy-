<?php
declare(strict_types=1);
namespace App\Models;

final class User extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $st->execute([':email' => $email]);
        return $st->fetch() ?: null;
    }

    public function emailExists(string $email): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $st->execute([':email' => $email]);
        return (int)$st->fetchColumn() > 0;
    }

    public function usernameExists(string $username): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
        $st->execute([':username' => $username]);
        return (int)$st->fetchColumn() > 0;
    }

    public function create(string $username, string $email, string $passwordHash, string $role): int
    {
        $st = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :hash, :role)'
        );
        $st->execute([':username' => $username, ':email' => $email, ':hash' => $passwordHash, ':role' => $role]);
        return (int)$this->db->lastInsertId();
    }
}
