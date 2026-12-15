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

    /** Připraví databázi, oprávnění a označení sekce pro šablony. */
    public function __construct(string $section)
    {
        $this->section = $section;
        $this->database = Database::getConnection();
        $this->access = new AccessModel($this->database);
        $this->access->ensureSystemRoles();
    }

    /** Vrátí seznam akcí dostupných v konkrétním controlleru. */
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

    /** Vrátí ID přihlášeného uživatele, případně null. */
    protected function userId(): ?int
    {
        return isset($_SESSION['user']) ? (int) $_SESSION['user'] : null;
    }

    /** Vyžaduje přihlášení a vrátí ID aktuálního uživatele. */
    protected function requireLogin(): int
    {
        $userId = $this->userId();
        if ($userId === null) {
            $this->redirect('/vstup/prihlaseni');
        }
        return $userId;
    }

    /** Vyžaduje přihlášeného administrátora a vrátí jeho ID. */
    protected function requireAdmin(): int
    {
        $userId = $this->requireLogin();
        if (!$this->access->isAdmin($userId)) {
            $this->redirect('/chyba/403');
        }
        return $userId;
    }

    /** Odmítne požadavek, který nebyl odeslán metodou POST. */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/chyba/400');
        }
    }

    /** Načte zadaný pohled v rámci společného layoutu. */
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

    /** Přidá jednorázovou zprávu pro následující stránku. */
    protected function flash(string $message): void
    {
        $_SESSION['popup'][] = $message;
    }

    /** Přesměruje požadavek a ukončí jeho zpracování. */
    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    /** Sestaví odkazy navigace podle přihlášení a oprávnění uživatele. */
    private function navigation(): array
    {
        $links = [
            '/vstup/index' => 'Úvod',
            '/produkt/index' => 'Produkty',
            '/prodejce/index' => 'Prodejci',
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