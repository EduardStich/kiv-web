<?php

namespace Models;

class CompanyModel extends BaseModel
{
    /** Vrátí firmy viditelné uživateli podle jeho oprávnění. */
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

    /** Vrátí firmy včetně přiřazených prodejců pro administraci. */
    public function allForAdmin(): array
    {
        return $this->rows(
            "SELECT c.id, c.company_name, c.active, GROUP_CONCAT(DISTINCT u.user_name ORDER BY u.user_name SEPARATOR ', ') AS sellers FROM companies c LEFT JOIN company_users cu ON cu.company_id = c.id LEFT JOIN users u ON u.id = cu.user_id GROUP BY c.id ORDER BY c.company_name"
        );
    }

    /** Vrátí přiřazení prodejců k firmám. */
    public function allSellerAssignments(): array
    {
        return $this->rows(
            'SELECT cu.company_id, cu.user_id, c.company_name FROM company_users cu JOIN companies c ON c.id = cu.company_id ORDER BY c.company_name'
        );
    }

    /** Vrátí firmy spravované zadaným uživatelem. */
    public function managedBy(int $userId): array
    {
        return $this->rows(
            'SELECT c.id, c.company_name, c.active FROM companies c JOIN company_users cu ON cu.company_id = c.id WHERE cu.user_id = :user_id ORDER BY c.company_name',
            ['user_id' => $userId]
        );
    }

    /** Načte firmu podle ID, nebo vrátí null. */
    public function find(int $companyId): ?array
    {
        return $this->row('SELECT id, company_name, active FROM companies WHERE id = :id', ['id' => $companyId]);
    }

    /** Ověří, zda má uživatel přiřazení k firmě a smí ji spravovat. */
    public function isManager(int $companyId, int $userId): bool
    {
        return $this->row(
            'SELECT 1 FROM company_users WHERE company_id = :company_id AND user_id = :user_id LIMIT 1',
            ['company_id' => $companyId, 'user_id' => $userId]
        ) !== null;
    }

    /** Přiřadí uživatele k firmě jako prodejce. */
    public function assignSeller(int $companyId, int $userId): bool
    {
        return $this->query(
            'INSERT IGNORE INTO company_users (company_id, user_id) VALUES (:company_id, :user_id)',
            ['company_id' => $companyId, 'user_id' => $userId]
        )->rowCount() > 0;
    }

    /** Odebere prodejce, pokud tím firmě nezůstane prázdné členství. */
    public function removeSeller(int $companyId, int $userId): string
    {
        $this->pdo->beginTransaction();
        try {
            $company = $this->row('SELECT id FROM companies WHERE id = :company_id FOR UPDATE', ['company_id' => $companyId]);
            if ($company === null) {
                $this->pdo->commit();
                return 'not_assigned';
            }

            $assignment = $this->row(
                'SELECT COUNT(*) AS member_count, COUNT(CASE WHEN user_id = :user_id THEN 1 END) AS assigned FROM company_users WHERE company_id = :company_id',
                ['user_id' => $userId, 'company_id' => $companyId]
            );
            if ((int) $assignment['assigned'] === 0) {
                $this->pdo->commit();
                return 'not_assigned';
            }
            if ((int) $assignment['member_count'] <= 1) {
                $this->pdo->commit();
                return 'last_seller';
            }

            $this->query(
                'DELETE FROM company_users WHERE company_id = :company_id AND user_id = :user_id',
                ['company_id' => $companyId, 'user_id' => $userId]
            );
            $this->pdo->commit();
            return 'removed';
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    /** Vytvoří firmu a přiřadí k ní zakládajícího uživatele. */
    public function createForUser(int $userId, string $name): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->query('INSERT INTO companies (company_name) VALUES (:name)', ['name' => $name]);
            $companyId = (int) $this->pdo->lastInsertId();
            $this->query(
                'INSERT INTO company_users (company_id, user_id) VALUES (:company_id, :user_id)',
                ['company_id' => $companyId, 'user_id' => $userId]
            );
            $this->pdo->commit();
            return $companyId;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    /** Změní název firmy. */
    public function rename(int $companyId, string $name): void
    {
        $this->query('UPDATE companies SET company_name = :name WHERE id = :id', ['name' => $name, 'id' => $companyId]);
    }

    /** Přepne aktivní stav firmy. */
    public function toggleActive(int $companyId): void
    {
        $this->query('UPDATE companies SET active = 1 - active WHERE id = :id', ['id' => $companyId]);
    }
}