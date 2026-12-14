<?php

namespace Http;

use Models\AccessModel;
use Models\Database;
use PDO;

abstract class BaseController
{
    protected PDO $database;
    protected AccessModel $access;
    protected string $section;

    public function __construct(string $section)
    {
        $this->section = $section;
        $this->database = Database::getConnection();
        $this->access = new AccessModel($this->database);
        $this->access->ensureSystemRoles();
    }

    abstract protected function items(): array;

    /** Ověří trasu a zneplatní zablokovanou session. */
    public function item(string $item): void
    {
        if (!in_array($item, $this->items(), true) && !ctype_digit($item)) {
            $this->redirect('/chyba/404');
        }
        $userId = $this->userId();
        if ($userId !== null && $this->access->isBlocked($userId)) {
            $_SESSION['user'] = null;
            session_regenerate_id(true);
            $this->redirect('/chyba/403');
        }
    }

    protected function userId(): ?int
    {
        return isset($_SESSION['user']) ? (int) $_SESSION['user'] : null;
    }

    protected function requireLogin(): int
    {
        $userId = $this->userId();
        if ($userId === null) {
            $this->redirect('/vstup/prihlaseni');
        }
        return $userId;
    }

    protected function requireAdmin(): int
    {
        $userId = $this->requireLogin();
        if (!$this->access->isAdmin($userId)) {
            $this->redirect('/chyba/403');
        }
        return $userId;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/chyba/400');
        }
    }

    protected function render(string $view, array $data = []): void
    {
        $content = __DIR__ . '/Views/' . $view . '.php';
        if (!is_file($content)) {
            $this->redirect('/chyba/404');
        }
        $title = $data['title'] ?? ucfirst($this->section);
        $links = $this->navigation();
        extract($data, EXTR_SKIP);
        require __DIR__ . '/Views/layout.php';
    }

    protected function flash(string $message): void
    {
        $_SESSION['popup'][] = $message;
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    private function navigation(): array
    {
        $links = [
            '/vstup/index' => 'Úvod',
            '/produkt/index' => 'Produkty',
            '/prodejce/index' => 'Prodejci',
            '/uzivatel/index' => 'Uživatelé',
        ];
        $userId = $this->userId();
        if ($userId === null) {
            $links['/vstup/prihlaseni'] = 'Přihlášení';
            $links['/vstup/registrace'] = 'Registrace';
            return $links;
        }
        $links['/objednavka/index'] = 'Objednávky';
        $links['/uzivatel/' . $userId] = 'Můj profil';
        if ($this->access->isAdmin($userId)) {
            $links['/administrace/index'] = 'Administrace';
        }
        return $links;
    }
}