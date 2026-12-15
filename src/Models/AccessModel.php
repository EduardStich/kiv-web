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
        ];
        foreach ($roles as [$name, $definition]) {
            $this->query(
                'INSERT IGNORE INTO roles (role_name, role_definition) VALUES (:name, :definition)',
                ['name' => $name, 'definition' => $definition]
            );
        }
    }

    /** Ověří, zda má uživatel uvedenou roli. */
    public function hasRole(int $userId, string $role): bool
    {
        return $this->row(
            'SELECT 1 FROM roles_users ru JOIN roles r ON r.id = ru.role_id WHERE ru.user_id = :user_id AND r.role_name = :role LIMIT 1',
            ['user_id' => $userId, 'role' => $role]
        ) !== null;
    }

    /** Ověří, zda má uživatel administrátorskou nebo superadministrátorskou roli. */
    public function isAdmin(int $userId): bool
    {
        return $this->hasAnyRole($userId, ['ADMIN', 'ADMIN_ADMIN']);
    }

    /** Ověří, zda má uživatel roli superadministrátora. */
    public function isSuperAdmin(int $userId): bool
    {
        return $this->hasRole($userId, 'ADMIN_ADMIN');
    }

    /** Ověří, zda účet neexistuje nebo je blokován či odstraněn. */
    public function isBlocked(int $userId): bool
    {
        return $this->row('SELECT id FROM users WHERE id = :user_id', ['user_id' => $userId]) === null
            || $this->hasAnyRole($userId, ['BLOCKED', 'DELETED']);
    }

    /** Ověří, zda je profil dostupný veřejnému zobrazení. */
    public function isPublic(int $userId): bool
    {
        return $this->row(
            "SELECT u.id FROM users u WHERE u.id = :user_id AND NOT EXISTS (SELECT 1 FROM roles_users blocked_ru JOIN roles blocked_role ON blocked_role.id = blocked_ru.role_id WHERE blocked_ru.user_id = u.id AND blocked_role.role_name IN ('BLOCKED', 'DELETED')) LIMIT 1",
            ['user_id' => $userId]
        ) !== null;
    }

    /** Vrátí seznam zvláštních rolí dostupných ke správě. */
    public function allRoles(): array
    {
        return $this->rows("SELECT id, role_name, role_definition FROM roles WHERE role_name <> 'USER' ORDER BY role_name");
    }

    /** Vrátí zvláštní role přiřazené uživateli. */
    public function userRoles(int $userId): array
    {
        return $this->rows(
            "SELECT r.id, r.role_name, r.role_definition FROM roles r JOIN roles_users ru ON ru.role_id = r.id WHERE ru.user_id = :user_id AND r.role_name <> 'USER' ORDER BY r.role_name",
            ['user_id' => $userId]
        );
    }

    /** Načte roli podle ID, nebo vrátí null. */
    public function role(int $roleId): ?array
    {
        return $this->row('SELECT id, role_name, role_definition FROM roles WHERE id = :id', ['id' => $roleId]);
    }

    /** Přiřadí uživateli roli a oznámí, zda vzniklo nové přiřazení. */
    public function assignRole(int $userId, int $roleId): bool
    {
        return $this->query('INSERT IGNORE INTO roles_users (role_id, user_id) VALUES (:role_id, :user_id)', [
            'role_id' => $roleId,
            'user_id' => $userId,
        ])->rowCount() > 0;
    }

    /** Odebere uživateli roli a oznámí, zda byla přiřazena. */
    public function removeRole(int $userId, int $roleId): bool
    {
        return $this->query('DELETE FROM roles_users WHERE user_id = :user_id AND role_id = :role_id', [
            'user_id' => $userId,
            'role_id' => $roleId,
        ])->rowCount() > 0;
    }

    /** Spočítá uživatele s danou rolí. */
    public function roleUserCount(int $roleId): int
    {
        $row = $this->row('SELECT COUNT(*) AS total FROM roles_users WHERE role_id = :role_id', ['role_id' => $roleId]);
        return (int) ($row['total'] ?? 0);
    }

    /** Ověří, zda má uživatel alespoň jednu z uvedených rolí. */
    private function hasAnyRole(int $userId, array $roles): bool
    {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        return $this->row(
            "SELECT 1 FROM roles_users ru JOIN roles r ON r.id = ru.role_id WHERE ru.user_id = ? AND r.role_name IN ($placeholders) LIMIT 1",
            array_merge([$userId], $roles)
        ) !== null;
    }
}