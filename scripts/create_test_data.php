<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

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

$getUser = static function (string $name, string $email, string $password) use ($pdo): int {
    $find = $pdo->prepare('SELECT id FROM users WHERE user_name = :name');
    $find->execute(['name' => $name]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $insert = $pdo->prepare('INSERT INTO users (user_name, password, email, active) VALUES (:name, :password, :email, 1)');
    $insert->execute([
        'name' => $name,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'email' => $email,
    ]);
    return (int) $pdo->lastInsertId();
};

$testUsers = [
    ['name' => 'admin', 'email' => 'admin@example.test', 'password' => 'admin123', 'role' => 'ADMIN_ADMIN'],
    ['name' => 'admin2', 'email' => 'admin2@example.test', 'password' => 'admin234', 'role' => 'ADMIN'],
    ['name' => 'prodejce', 'email' => 'prodejce@example.test', 'password' => 'prodejce123', 'role' => 'USER'],
    ['name' => 'prodejce2', 'email' => 'prodejce2@example.test', 'password' => 'prodejce234', 'role' => 'USER'],
    ['name' => 'prodejce3', 'email' => 'prodejce3@example.test', 'password' => 'prodejce345', 'role' => 'USER'],
    ['name' => 'prodejce4', 'email' => 'prodejce4@example.test', 'password' => 'prodejce456', 'role' => 'USER'],
    ['name' => 'zakaznik', 'email' => 'zakaznik@example.test', 'password' => 'zakaznik123', 'role' => 'USER'],
    ['name' => 'zakaznik2', 'email' => 'zakaznik2@example.test', 'password' => 'zakaznik234', 'role' => 'USER'],
    ['name' => 'zakaznik3', 'email' => 'zakaznik3@example.test', 'password' => 'zakaznik345', 'role' => 'USER'],
];

$userIds = [];
foreach ($testUsers as $testUser) {
    $userId = $getUser($testUser['name'], $testUser['email'], $testUser['password']);
    $userIds[$testUser['name']] = $userId;
    $access->assignRole($userId, $roleIds[$testUser['role']]);
}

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
        'name' => 'Ukázkový prodejce',
        'members' => ['prodejce' => 'owner', 'prodejce2' => 'seller'],
        'products' => [
            ['name' => 'Instantní kaše', 'description' => 'Ukázkový produkt pro lokální testování.'],
            ['name' => 'Ovesné vločky', 'description' => 'Druhá ukázková položka první firmy.'],
        ],
    ],
    [
        'name' => 'Zelená farma',
        'members' => ['prodejce3' => 'owner'],
        'products' => [
            ['name' => 'Bio jablka', 'description' => 'Čerstvá jablka z ukázkové farmy.'],
            ['name' => 'Květový med', 'description' => 'Lokální med pro testování katalogu.'],
        ],
    ],
    [
        'name' => 'Městská pekárna',
        'members' => ['prodejce4' => 'owner'],
        'products' => [
            ['name' => 'Kváskový chléb', 'description' => 'Ukázkový chléb z místní pekárny.'],
            ['name' => 'Máslová houska', 'description' => 'Ukázkové pečivo pro testovací objednávky.'],
        ],
    ],
];

$companyIds = [];
$productIds = [];
$member = $pdo->prepare('INSERT IGNORE INTO company_users (company_id, user_id, role) VALUES (:company_id, :user_id, :role)');
foreach ($companies as $company) {
    $companyId = $getCompany($company['name']);
    $companyIds[$company['name']] = $companyId;
    foreach ($company['members'] as $userName => $companyRole) {
        $member->execute([
            'company_id' => $companyId,
            'user_id' => $userIds[$userName],
            'role' => $companyRole,
        ]);
    }
    foreach ($company['products'] as $product) {
        $productIds[$company['name']][$product['name']] = $getProduct($companyId, $product['name'], $product['description']);
    }
}

$orders = [
    ['buyer' => 'zakaznik', 'company' => 'Ukázkový prodejce', 'product' => 'Instantní kaše'],
    ['buyer' => 'zakaznik2', 'company' => 'Zelená farma', 'product' => 'Bio jablka'],
    ['buyer' => 'zakaznik3', 'company' => 'Městská pekárna', 'product' => 'Kváskový chléb'],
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