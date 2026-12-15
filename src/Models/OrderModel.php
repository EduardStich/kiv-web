<?php

namespace Models;

class OrderModel extends BaseModel
{
    public const STATUSES = [
        'pending' => 'Nová',
        'processing' => 'Zpracovává se',
        'ready' => 'Připravená',
        'completed' => 'Dokončená',
    ];

    /** Vrátí všechny objednávky včetně údajů o zákaznících a prodejcích. */
    public function all(): array
    {
        return $this->rows(
            "SELECT o.id, o.user_id, o.company_id, o.status, o.created_at, u.user_name, u.email AS customer_email, c.company_name, (SELECT GROUP_CONCAT(DISTINCT seller_user.email ORDER BY seller_user.email SEPARATOR ', ') FROM company_users seller_link JOIN users seller_user ON seller_user.id = seller_link.user_id WHERE seller_link.company_id = o.company_id) AS seller_emails FROM orders o JOIN users u ON u.id = o.user_id JOIN companies c ON c.id = o.company_id ORDER BY o.created_at DESC, o.id DESC"
        );
    }

    /** Vrátí objednávky vytvořené uživatelem nebo spravované jeho firmou. */
    public function visibleTo(int $userId): array
    {
        return $this->rows(
            "SELECT DISTINCT o.id, o.user_id, o.company_id, o.status, o.created_at, u.user_name, u.email AS customer_email, c.company_name, (SELECT GROUP_CONCAT(DISTINCT seller_user.email ORDER BY seller_user.email SEPARATOR ', ') FROM company_users seller_link JOIN users seller_user ON seller_user.id = seller_link.user_id WHERE seller_link.company_id = o.company_id) AS seller_emails FROM orders o JOIN users u ON u.id = o.user_id JOIN companies c ON c.id = o.company_id WHERE o.user_id = :buyer_id OR EXISTS (SELECT 1 FROM company_users cu WHERE cu.company_id = o.company_id AND cu.user_id = :seller_id) ORDER BY o.created_at DESC, o.id DESC",
            ['buyer_id' => $userId, 'seller_id' => $userId]
        );
    }

    /** Načte objednávku včetně položek, případně vrátí null. */
    public function find(int $orderId): ?array
    {
        $order = $this->row(
            "SELECT o.id, o.user_id, o.company_id, o.status, o.created_at, u.user_name, u.email AS customer_email, c.company_name, (SELECT GROUP_CONCAT(DISTINCT seller_user.email ORDER BY seller_user.email SEPARATOR ', ') FROM company_users seller_link JOIN users seller_user ON seller_user.id = seller_link.user_id WHERE seller_link.company_id = o.company_id) AS seller_emails FROM orders o JOIN users u ON u.id = o.user_id JOIN companies c ON c.id = o.company_id WHERE o.id = :id",
            ['id' => $orderId]
        );
        if ($order !== null) {
            $order['items'] = $this->rows(
                'SELECT product_id, product_name, quantity FROM order_items WHERE order_id = :order_id ORDER BY product_name',
                ['order_id' => $orderId]
            );
        }
        return $order;
    }

    /** Vytvoří objednávku v transakci a ověří sklad i jediného prodejce. */
    public function create(int $userId, int $companyId, array $requestedItems): int
    {
        $items = [];
        foreach ($requestedItems as $productId => $quantity) {
            $productId = filter_var($productId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($productId && $quantity && $quantity > 0) {
                $items[(int) $productId] = (int) $quantity;
            }
        }
        if ($items === []) {
            throw new \InvalidArgumentException('Vyberte alespoň jeden produkt.');
        }

        $this->pdo->beginTransaction();
        try {
            $company = $this->row('SELECT id FROM companies WHERE id = :id AND active = 1 FOR UPDATE', ['id' => $companyId]);
            if ($company === null) {
                throw new \InvalidArgumentException('Prodejce není dostupný.');
            }

            $products = [];
            foreach ($items as $productId => $quantity) {
                $product = $this->row(
                    'SELECT id, product_name, quantity FROM products WHERE id = :id AND company_id = :company_id AND active = 1 FOR UPDATE',
                    ['id' => $productId, 'company_id' => $companyId]
                );
                if ($product === null || (int) $product['quantity'] < $quantity) {
                    throw new \InvalidArgumentException('Produkt nebo jeho skladové množství již není dostupné.');
                }
                $products[$productId] = [$product, $quantity];
            }

            $this->query('INSERT INTO orders (user_id, company_id) VALUES (:user_id, :company_id)', [
                'user_id' => $userId,
                'company_id' => $companyId,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            foreach ($products as $productId => [$product, $quantity]) {
                $this->query('UPDATE products SET quantity = quantity - :quantity WHERE id = :id', [
                    'quantity' => $quantity,
                    'id' => $productId,
                ]);
                $this->query(
                    'INSERT INTO order_items (order_id, product_id, product_name, quantity) VALUES (:order_id, :product_id, :name, :quantity)',
                    [
                        'order_id' => $orderId,
                        'product_id' => $productId,
                        'name' => $product['product_name'],
                        'quantity' => $quantity,
                    ]
                );
            }

            $this->pdo->commit();
            return $orderId;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    /** Ověří a uloží nový stav objednávky. */
    public function setStatus(int $orderId, string $status): void
    {
        if (!array_key_exists($status, self::STATUSES)) {
            throw new \InvalidArgumentException('Neplatný stav objednávky.');
        }
        $this->query('UPDATE orders SET status = :status WHERE id = :id', ['status' => $status, 'id' => $orderId]);
    }
}