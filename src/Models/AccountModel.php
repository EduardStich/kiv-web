<?php

namespace Models;

class AccountModel extends BaseModel
{
    /** Vytvoří účet a vrátí jeho ID. */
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
            $this->pdo->commit();
            return $userId;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    /** Ověří přihlašovací údaje a vrátí ID uživatele, nebo null. */
    public function authenticate(string $userName, string $password): ?int
    {
        $user = $this->row('SELECT id, password FROM users WHERE user_name = :name', ['name' => $userName]);
        if ($user === null || !password_verify($password, $user['password'])) {
            return null;
        }
        return (int) $user['id'];
    }

    /** Načte veřejné profilové údaje uživatele. */
    public function profile(int $userId): ?array
    {
        return $this->row(
            'SELECT id, user_name, email, phone, created_at FROM users WHERE id = :id',
            ['id' => $userId]
        );
    }

    /** Vrátí veřejně viditelné účty bez blokovaných a odstraněných. */
    public function publicUsers(): array
    {
        return $this->rows(
            "SELECT u.id, u.user_name FROM users u WHERE NOT EXISTS (SELECT 1 FROM roles_users bru JOIN roles br ON br.id = bru.role_id WHERE bru.user_id = u.id AND br.role_name IN ('BLOCKED', 'DELETED')) ORDER BY u.user_name"
        );
    }

    /** Vrátí seznam administrátorů a jejich zobrazené role. */
    public function admins(): array
    {
        return $this->rows(
            "SELECT u.id, u.user_name, CASE WHEN MAX(r.role_name = 'ADMIN_ADMIN') = 1 THEN 'AA' ELSE 'A' END AS role_definition FROM users u JOIN roles_users ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id WHERE r.role_name IN ('ADMIN', 'ADMIN_ADMIN') AND NOT EXISTS (SELECT 1 FROM roles_users deleted_ru JOIN roles deleted_role ON deleted_role.id = deleted_ru.role_id WHERE deleted_ru.user_id = u.id AND deleted_role.role_name = 'DELETED') GROUP BY u.id ORDER BY u.user_name"
        );
    }

    /** Vrátí uživatele včetně jejich zvláštních rolí. */
    public function allUsers(): array
    {
        return $this->rows(
            "SELECT u.id, u.user_name, u.email, GROUP_CONCAT(r.role_name ORDER BY r.role_name SEPARATOR ', ') AS roles, GROUP_CONCAT(r.id ORDER BY r.id SEPARATOR ',') AS role_ids FROM users u LEFT JOIN roles_users ru ON ru.user_id = u.id LEFT JOIN roles r ON r.id = ru.role_id AND r.role_name <> 'USER' GROUP BY u.id ORDER BY u.id"
        );
    }

    /** Aktualizuje povolené profilové pole uživatele. */
    public function updateProfile(int $userId, string $field, string $value): void
    {
        $columns = ['user_name' => 'user_name', 'email' => 'email', 'phone' => 'phone'];
        if (!isset($columns[$field])) {
            throw new \InvalidArgumentException('Unsupported profile field.');
        }
        $this->query("UPDATE users SET {$columns[$field]} = :value WHERE id = :id", ['value' => $value, 'id' => $userId]);
    }

    /** Změní heslo po ověření současného hesla. */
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

    /** Ověří zadané heslo proti uloženému hashi. */
    public function passwordMatches(int $userId, string $password): bool
    {
        $user = $this->row('SELECT password FROM users WHERE id = :id', ['id' => $userId]);
        return $user !== null && password_verify($password, $user['password']);
    }

    /** Označí účet jako odstraněný přiřazením systémové role. */
    public function softDelete(int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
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