<?php

namespace Models;

class AccountModel extends BaseModel
{
    public function register(string $userName, string $email, string $password, ?string $phone): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->query(
                'INSERT INTO users (user_name, password, email, phone) VALUES (:name, :password, :email, :phone)',
                [
                    'name' => $userName,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'email' => $email,
                    'phone' => $phone,
                ]
            );
            $userId = (int) $this->pdo->lastInsertId();
            $this->query(
                "INSERT INTO roles_users (role_id, user_id) SELECT id, :user_id FROM roles WHERE role_name = 'USER'",
                ['user_id' => $userId]
            );
            $this->pdo->commit();
            return $userId;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function authenticate(string $userName, string $password): ?int
    {
        $user = $this->row('SELECT id, password, active FROM users WHERE user_name = :name', ['name' => $userName]);
        if ($user === null || !(bool) $user['active'] || !password_verify($password, $user['password'])) {
            return null;
        }
        return (int) $user['id'];
    }

    public function profile(int $userId): ?array
    {
        return $this->row(
            'SELECT id, user_name, email, phone, active, created_at FROM users WHERE id = :id',
            ['id' => $userId]
        );
    }

    public function publicUsers(): array
    {
        return $this->rows(
            "SELECT DISTINCT u.id, u.user_name FROM users u JOIN roles_users ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id WHERE u.active = 1 AND r.role_name IN ('USER', 'ADMIN', 'ADMIN_ADMIN') AND NOT EXISTS (SELECT 1 FROM roles_users bru JOIN roles br ON br.id = bru.role_id WHERE bru.user_id = u.id AND br.role_name IN ('BLOCKED', 'DELETED')) ORDER BY u.user_name"
        );
    }

    public function admins(): array
    {
        return $this->rows(
            "SELECT u.id, u.user_name, CASE WHEN MAX(r.role_name = 'ADMIN_ADMIN') = 1 THEN 'AA' ELSE 'A' END AS role_definition FROM users u JOIN roles_users ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id WHERE u.active = 1 AND r.role_name IN ('ADMIN', 'ADMIN_ADMIN') GROUP BY u.id ORDER BY u.user_name"
        );
    }

    public function allUsers(): array
    {
        return $this->rows(
            'SELECT u.id, u.user_name, u.email, u.phone, u.active, GROUP_CONCAT(r.role_name ORDER BY r.role_name SEPARATOR ", ") AS roles, GROUP_CONCAT(r.id ORDER BY r.id SEPARATOR ",") AS role_ids FROM users u LEFT JOIN roles_users ru ON ru.user_id = u.id LEFT JOIN roles r ON r.id = ru.role_id GROUP BY u.id ORDER BY u.id'
        );
    }

    public function updateProfile(int $userId, string $field, string $value): void
    {
        $columns = ['user_name' => 'user_name', 'email' => 'email', 'phone' => 'phone'];
        if (!isset($columns[$field])) {
            throw new \InvalidArgumentException('Unsupported profile field.');
        }
        $this->query("UPDATE users SET {$columns[$field]} = :value WHERE id = :id", ['value' => $value, 'id' => $userId]);
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $user = $this->row('SELECT password FROM users WHERE id = :id', ['id' => $userId]);
        if ($user === null || !password_verify($currentPassword, $user['password'])) {
            return false;
        }
        $this->query('UPDATE users SET password = :password WHERE id = :id', [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
        return true;
    }

    public function passwordMatches(int $userId, string $password): bool
    {
        $user = $this->row('SELECT password FROM users WHERE id = :id', ['id' => $userId]);
        return $user !== null && password_verify($password, $user['password']);
    }

    public function setActive(int $userId): void
    {
        $this->query('UPDATE users SET active = 1 - active WHERE id = :id', ['id' => $userId]);
    }

    public function softDelete(int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->query('UPDATE users SET active = 0 WHERE id = :id', ['id' => $userId]);
            $this->query(
                "INSERT IGNORE INTO roles_users (role_id, user_id) SELECT id, :user_id FROM roles WHERE role_name = 'DELETED'",
                ['user_id' => $userId]
            );
            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}