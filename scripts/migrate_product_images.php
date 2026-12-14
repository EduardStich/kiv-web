<?php

require_once __DIR__ . '/../src/Models/Database.php';

$pdo = Models\Database::getConnection();
$column = $pdo->query("SHOW COLUMNS FROM products LIKE 'image_path'")->fetch(PDO::FETCH_ASSOC);
if ($column === false) {
    $pdo->exec('ALTER TABLE products ADD COLUMN image_path VARCHAR(255) NULL AFTER active');
    fwrite(STDOUT, "Sloupec image_path byl vytvořen.\n");
} else {
    fwrite(STDOUT, "Sloupec image_path již existuje.\n");
}