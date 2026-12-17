<?php

final class AuthModel
{
    public function __construct(private PDO $db)
    {
    }

    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, email, password, role, status, staff_application_status FROM users WHERE email = ?');
        $statement->execute([$email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function createUser(string $name, string $email, string $passwordHash, string $role = 'customer', string $staffApplicationStatus = 'none'): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO users(name, email, password, role, status, staff_application_status) VALUES(?, ?, ?, ?, 1, ?)'
        );
        $statement->execute([$name, $email, $passwordHash, $role, $staffApplicationStatus]);

        return (int)$this->db->lastInsertId();
    }
}
