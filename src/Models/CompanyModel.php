<?php

namespace Models;

class CompanyModel extends BaseModel
{
    public function visibleTo(?int $userId, bool $admin = false): array
    {
        if ($admin) {
            return $this->rows('SELECT id, company_name, active FROM companies ORDER BY company_name');
        }
        if ($userId === null) {
            return $this->rows('SELECT id, company_name, active FROM companies WHERE active = 1 ORDER BY company_name');
        }
        return $this->rows(
            'SELECT c.id, c.company_name, c.active FROM companies c WHERE c.active = 1 OR EXISTS (SELECT 1 FROM company_users cu WHERE cu.company_id = c.id AND cu.user_id = :user_id) ORDER BY c.company_name',
            ['user_id' => $userId]
        );
    }

    public function allForAdmin(): array
    {
        return $this->rows(
            "SELECT c.id, c.company_name, c.active, GROUP_CONCAT(u.user_name ORDER BY u.user_name SEPARATOR ', ') AS owners FROM companies c LEFT JOIN company_users cu ON cu.company_id = c.id AND cu.role = 'owner' LEFT JOIN users u ON u.id = cu.user_id GROUP BY c.id ORDER BY c.company_name"
        );
    }

    public function managedBy(int $userId): array
    {
        return $this->rows(
            'SELECT c.id, c.company_name, c.active, cu.role FROM companies c JOIN company_users cu ON cu.company_id = c.id WHERE cu.user_id = :user_id ORDER BY c.company_name',
            ['user_id' => $userId]
        );
    }

    public function find(int $companyId): ?array
    {
        return $this->row('SELECT id, company_name, active FROM companies WHERE id = :id', ['id' => $companyId]);
    }

    public function isManager(int $companyId, int $userId): bool
    {
        return $this->row(
            'SELECT 1 FROM company_users WHERE company_id = :company_id AND user_id = :user_id LIMIT 1',
            ['company_id' => $companyId, 'user_id' => $userId]
        ) !== null;
    }

    public function isOwner(int $companyId, int $userId): bool
    {
        return $this->row(
            "SELECT 1 FROM company_users WHERE company_id = :company_id AND user_id = :user_id AND role = 'owner' LIMIT 1",
            ['company_id' => $companyId, 'user_id' => $userId]
        ) !== null;
    }

    public function createForUser(int $userId, string $name): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->query('INSERT INTO companies (company_name) VALUES (:name)', ['name' => $name]);
            $companyId = (int) $this->pdo->lastInsertId();
            $this->query(
                "INSERT INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, 'owner')",
                ['company_id' => $companyId, 'user_id' => $userId]
            );
            $this->pdo->commit();
            return $companyId;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function rename(int $companyId, string $name): void
    {
        $this->query('UPDATE companies SET company_name = :name WHERE id = :id', ['name' => $name, 'id' => $companyId]);
    }

    public function toggleActive(int $companyId): void
    {
        $this->query('UPDATE companies SET active = 1 - active WHERE id = :id', ['id' => $companyId]);
    }
}