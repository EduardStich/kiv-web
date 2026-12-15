<?php

namespace Models;

use PDO;

class BaseModel
{
    protected PDO $pdo;

    /** Uloží PDO připojení používané databázovými metodami. */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Spustí připravený dotaz a vrátí jeho výsledek. */
    protected function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Spustí dotaz a vrátí všechny řádky jako asociativní pole. */
    protected function rows(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Spustí dotaz a vrátí první řádek, případně null. */
    protected function row(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }

}