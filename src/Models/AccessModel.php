<?php

namespace Models;

class AccessModel extends BaseModel
{
    /** Zajistí pouze systémové role; nevytváří uživatelská data. */
    public function ensureSystemRoles(): void
    {
        $roles = [
            ['ADMIN', 'A'],
            ['ADMIN_ADMIN', 'AA'],
            ['BLOCKED', 'B'],
            ['DELETED', 'D'],
            ['USER', 'U'],
        ];
        foreach ($roles as [$name, $definition]) {
            $this->query(
                'INSERT IGNORE INTO roles (role_name, role_definition) VALUES (:name, :definition)',
                ['name' => $name, 'definition' => $definition]
            );
        }
    }

    public function hasRole(int $userId, string $role): bool
    {
        return $this->row(
            'SELECT 1 FROM roles_users ru JOIN roles r ON r.id = ru.role_id WHERE ru.user_id = :user_id AND r.role_name = :role LIMIT 1',
            ['user_id' => $userId, 'role' => $role]
        ) !== null;
    }

    public function isAdmin(int $userId): bool
    {
        return $this->hasAnyRole($userId, ['ADMIN', 'ADMIN_ADMIN']);
    }

    public function isSuperAdmin(int $userId): bool
    {
        return $this->hasRole($userId, 'ADMIN_ADMIN');
    }

    public function isBlocked(int $userId): bool
    {
        return $this->row('SELECT id FROM users WHERE id = :user_id AND active = 1', ['user_id' => $userId]) === null
            || $this->hasAnyRole($userId, ['BLOCKED', 'DELETED']);
    }

    public function isPublic(int $userId): bool
    {
        return $this->row(
            "SELECT u.id FROM users u JOIN roles_users ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id WHERE u.id = :user_id AND u.active = 1 AND r.role_name IN ('USER', 'ADMIN', 'ADMIN_ADMIN') AND NOT EXISTS (SELECT 1 FROM roles_users blocked_ru JOIN roles blocked_role ON blocked_role.id = blocked_ru.role_id WHERE blocked_ru.user_id = u.id AND blocked_role.role_name IN ('BLOCKED', 'DELETED')) LIMIT 1",
            ['user_id' => $userId]
        ) !== null;
    }

    public function allRoles(): array
    {
        return $this->rows('SELECT id, role_name, role_definition FROM roles ORDER BY role_name');
    }

    public function userRoles(int $userId): array
    {
        return $this->rows(
            'SELECT r.id, r.role_name, r.role_definition FROM roles r JOIN roles_users ru ON ru.role_id = r.id WHERE ru.user_id = :user_id ORDER BY r.role_name',
            ['user_id' => $userId]
        );
    }

    public function role(int $roleId): ?array
    {
        return $this->row('SELECT id, role_name, role_definition FROM roles WHERE id = :id', ['id' => $roleId]);
    }

    public function assignRole(int $userId, int $roleId): bool
    {
        return $this->query('INSERT IGNORE INTO roles_users (role_id, user_id) VALUES (:role_id, :user_id)', [
            'role_id' => $roleId,
            'user_id' => $userId,
        ])->rowCount() > 0;
    }

    public function removeRole(int $userId, int $roleId): bool
    {
        return $this->query('DELETE FROM roles_users WHERE user_id = :user_id AND role_id = :role_id', [
            'user_id' => $userId,
            'role_id' => $roleId,
        ])->rowCount() > 0;
    }

    public function roleUserCount(int $roleId): int
    {
        $row = $this->row('SELECT COUNT(*) AS total FROM roles_users WHERE role_id = :role_id', ['role_id' => $roleId]);
        return (int) ($row['total'] ?? 0);
    }

    private function hasAnyRole(int $userId, array $roles): bool
    {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        return $this->row(
            "SELECT 1 FROM roles_users ru JOIN roles r ON r.id = ru.role_id WHERE ru.user_id = ? AND r.role_name IN ($placeholders) LIMIT 1",
            array_merge([$userId], $roles)
        ) !== null;
    }
}