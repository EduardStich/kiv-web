<?php

namespace Models;

class CatalogModel extends BaseModel
{
    public function publicProducts(): array
    {
        return $this->rows(
            'SELECT p.id, p.company_id, p.product_name, p.description, p.quantity, p.image_path, c.company_name FROM products p JOIN companies c ON c.id = p.company_id WHERE p.active = 1 AND c.active = 1 AND p.quantity > 0 ORDER BY c.company_name, p.product_name'
        );
    }

    public function search(string $term): array
    {
        $like = '%' . $term . '%';
        return $this->rows(
            'SELECT p.id, p.product_name, c.company_name FROM products p JOIN companies c ON c.id = p.company_id WHERE p.active = 1 AND c.active = 1 AND p.quantity > 0 AND (p.product_name LIKE :product_query OR c.company_name LIKE :company_query) ORDER BY c.company_name, p.product_name',
            ['product_query' => $like, 'company_query' => $like]
        );
    }

    public function allForAdmin(): array
    {
        return $this->rows(
            'SELECT p.id, p.company_id, p.product_name, p.description, p.quantity, p.active, p.image_path, c.company_name FROM products p JOIN companies c ON c.id = p.company_id ORDER BY c.company_name, p.product_name'
        );
    }

    public function forCompany(int $companyId, bool $includeInactive = false): array
    {
        $sql = 'SELECT id, company_id, product_name, description, quantity, active, image_path FROM products WHERE company_id = :company_id';
        if (!$includeInactive) {
            $sql .= ' AND active = 1';
        }
        return $this->rows($sql . ' ORDER BY product_name', ['company_id' => $companyId]);
    }

    public function find(int $productId): ?array
    {
        return $this->row(
            'SELECT p.id, p.company_id, p.product_name, p.description, p.quantity, p.active, p.image_path, c.company_name, c.active AS company_active FROM products p JOIN companies c ON c.id = p.company_id WHERE p.id = :id',
            ['id' => $productId]
        );
    }

    public function create(int $companyId, string $name, string $description, int $quantity, ?string $imagePath = null): void
    {
        $this->query(
            'INSERT INTO products (company_id, product_name, description, quantity, image_path) VALUES (:company_id, :name, :description, :quantity, :image_path)',
            ['company_id' => $companyId, 'name' => $name, 'description' => $description, 'quantity' => $quantity, 'image_path' => $imagePath]
        );
    }

    public function adjustQuantity(int $companyId, int $productId, int $change): void
    {
        $this->query(
            'UPDATE products SET quantity = GREATEST(quantity + :change, 0) WHERE company_id = :company_id AND id = :product_id',
            ['change' => $change, 'company_id' => $companyId, 'product_id' => $productId]
        );
    }

    public function toggleActive(int $productId): void
    {
        $this->query('UPDATE products SET active = 1 - active WHERE id = :id', ['id' => $productId]);
    }

    public function setActive(int $companyId, int $productId, bool $active): void
    {
        $this->query(
            'UPDATE products SET active = :active WHERE company_id = :company_id AND id = :product_id',
            ['active' => (int) $active, 'company_id' => $companyId, 'product_id' => $productId]
        );
    }

    public function setImagePath(int $companyId, int $productId, string $imagePath): void
    {
        $this->query(
            'UPDATE products SET image_path = :image_path WHERE company_id = :company_id AND id = :product_id',
            ['image_path' => $imagePath, 'company_id' => $companyId, 'product_id' => $productId]
        );
    }
}