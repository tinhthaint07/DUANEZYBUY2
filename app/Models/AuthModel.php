<?php

final class AuthModel
{
    public function __construct(private PDO $db)
    {
    }

    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $statement->execute([$email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function createUser(string $name, string $email, string $passwordHash): int
    {
        $statement = $this->db->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)');
        $statement->execute([$name, $email, $passwordHash]);

        return (int)$this->db->lastInsertId();
    }
}
