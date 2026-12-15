<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Načte třídy aplikace pro spuštění seedovacího skriptu. */
spl_autoload_register(static function (string $class): void {
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$pdo = Models\Database::getConnection();
$access = new Models\AccessModel($pdo);
$access->ensureSystemRoles();

$roleIds = [];
foreach ($access->allRoles() as $role) {
    $roleIds[$role['role_name']] = (int) $role['id'];
}

/** Najde testovací účet nebo jej vytvoří a vrátí jeho ID. */
$getUser = static function (string $name, string $email, string $password) use ($pdo): int {
    $find = $pdo->prepare('SELECT id FROM users WHERE user_name = :name');
    $find->execute(['name' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $insert = $pdo->prepare('INSERT INTO users (user_name, password, email) VALUES (:name, :password, :email)');
    $insert->execute([
        'name' => $name,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'email' => $email,
    ]);
    return (int) $pdo->lastInsertId();
};

$testUsers = [
    ['name' => 'Admin 1', 'email' => 'admin1@example.test', 'password' => 'admin123', 'role' => 'ADMIN_ADMIN'],
    ['name' => 'Admin 2', 'email' => 'admin2@example.test', 'password' => 'admin234', 'role' => 'ADMIN'],
    ['name' => 'Prodejce 1', 'email' => 'prodejce1@example.test', 'password' => 'prodejce123'],
    ['name' => 'Prodejce 2', 'email' => 'prodejce2@example.test', 'password' => 'prodejce234'],
    ['name' => 'Zákazník 1', 'email' => 'zakaznik1@example.test', 'password' => 'zakaznik123'],
];

$userIds = [];
foreach ($testUsers as $testUser) {
    $userId = $getUser($testUser['name'], $testUser['email'], $testUser['password']);
    $userIds[$testUser['name']] = $userId;
    if (isset($testUser['role'])) {
        $access->assignRole($userId, $roleIds[$testUser['role']]);
    }
}

/** Najde testovací firmu nebo ji vytvoří a vrátí její ID. */
$getCompany = static function (string $name) use ($pdo): int {
    $find = $pdo->prepare('SELECT id FROM companies WHERE company_name = :name');
    $find->execute(['name' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $insert = $pdo->prepare('INSERT INTO companies (company_name, active) VALUES (:name, 1)');
    $insert->execute(['name' => $name]);
    return (int) $pdo->lastInsertId();
};

/** Najde produkt firmy nebo jej vytvoří a vrátí jeho ID. */
$getProduct = static function (int $companyId, string $name, string $description) use ($pdo): int {
    $find = $pdo->prepare('SELECT id FROM products WHERE company_id = :company_id AND product_name = :name');
    $find->execute(['company_id' => $companyId, 'name' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $insert = $pdo->prepare('INSERT INTO products (company_id, product_name, description, quantity, active) VALUES (:company_id, :name, :description, 10, 1)');
    $insert->execute(['company_id' => $companyId, 'name' => $name, 'description' => $description]);
    return (int) $pdo->lastInsertId();
};

$companies = [
    [
        'name' => 'Firma 1',
        'members' => ['Prodejce 1'],
        'products' => [
            ['name' => 'Produkt 1', 'description' => 'Testovací produkt 1.'],
            ['name' => 'Produkt 2', 'description' => 'Testovací produkt 2.'],
        ],
    ],
    [
        'name' => 'Firma 2',
        'members' => ['Prodejce 2'],
        'products' => [
            ['name' => 'Produkt 3', 'description' => 'Testovací produkt 3.'],
            ['name' => 'Produkt 4', 'description' => 'Testovací produkt 4.'],
        ],
    ],
];

$companyIds = [];
$productIds = [];
$member = $pdo->prepare('INSERT IGNORE INTO company_users (company_id, user_id) VALUES (:company_id, :user_id)');
foreach ($companies as $company) {
    $companyId = $getCompany($company['name']);
    $companyIds[$company['name']] = $companyId;
    foreach ($company['members'] as $userName) {
        $member->execute([
            'company_id' => $companyId,
            'user_id' => $userIds[$userName],
        ]);
    }
    foreach ($company['products'] as $product) {
        $productIds[$company['name']][$product['name']] = $getProduct($companyId, $product['name'], $product['description']);
    }
}

$orders = [
    ['buyer' => 'Zákazník 1', 'company' => 'Firma 1', 'product' => 'Produkt 1'],
    ['buyer' => 'Zákazník 1', 'company' => 'Firma 2', 'product' => 'Produkt 3'],
];
$existingOrder = $pdo->prepare('SELECT id FROM orders WHERE user_id = :user_id AND company_id = :company_id LIMIT 1');
$stock = $pdo->prepare('SELECT quantity FROM products WHERE id = :id');
foreach ($orders as $order) {
    $buyerId = $userIds[$order['buyer']];
    $companyId = $companyIds[$order['company']];
    $productId = $productIds[$order['company']][$order['product']];
    $existingOrder->execute(['user_id' => $buyerId, 'company_id' => $companyId]);
    if ($existingOrder->fetchColumn() !== false) {
        continue;
    }
    $stock->execute(['id' => $productId]);
    if ((int) $stock->fetchColumn() > 0) {
        (new Models\OrderModel($pdo))->create($buyerId, $companyId, [$productId => 1]);
    }
}

fwrite(STDOUT, "Testovací data jsou připravena.\n");
foreach ($testUsers as $testUser) {
    fwrite(STDOUT, $testUser['name'] . ' / ' . $testUser['password'] . "\n");
}