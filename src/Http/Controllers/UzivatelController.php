<?php

namespace Http\Controllers;

use Http\BaseController;
use Models\AccountModel;
use Models\CompanyModel;
use PDOException;

class UzivatelController extends BaseController
{
    private AccountModel $accounts;
    private CompanyModel $companies;

    /** Inicializuje modely účtů a firem. */
    public function __construct()
    {
        parent::__construct('uzivatel');
        $this->accounts = new AccountModel($this->database);
        $this->companies = new CompanyModel($this->database);
    }

    /** Vrátí dostupné akce účtu a profilu. */
    protected function items(): array
    {
        return ['registraceUzivatele', 'prihlaseniUzivatele', 'odhlaseniUzivatele', 'jmenoUzivatele', 'hesloUzivatele', 'emailUzivatele', 'telefonUzivatele', 'smazatUzivatele'];
    }

    /** Zobrazí profil nebo předá autentizační a profilové akce. */
    public function item(string $item): void
    {
        parent::item($item);
        if ($item === 'registraceUzivatele') {
            $this->register();
        }
        if ($item === 'prihlaseniUzivatele') {
            $this->login();
        }
        if ($item === 'odhlaseniUzivatele') {
            if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'POST'], true)) {
                $this->redirect('/chyba/400');
            }
            $_SESSION['user'] = null;
            session_regenerate_id(true);
            $this->redirect('/vstup/index');
        }
        if (in_array($item, ['jmenoUzivatele', 'hesloUzivatele', 'emailUzivatele', 'telefonUzivatele', 'smazatUzivatele'], true)) {
            $this->updateProfile($item);
        }
        if (!ctype_digit($item)) {
            $this->redirect('/chyba/404');
        }
        $userId = (int) $item;
        $profile = $this->accounts->profile($userId);
        $viewerId = $this->userId();
        $isOwner = $viewerId === $userId;
        $isAdmin = $viewerId !== null && $this->access->isAdmin($viewerId);
        if ($profile === null || (!$isOwner && !$isAdmin && !$this->access->isPublic($userId))) {
            $this->redirect('/chyba/404');
        }
        $this->render('uzivatel/detail', [
            'item' => 'detail',
            'profile' => $profile,
            'profileRoles' => $this->access->userRoles($userId),
            'profileCompanies' => $this->companies->managedBy($userId),
            'canEdit' => $isOwner,
            'showPrivate' => $isOwner || $isAdmin,
        ]);
    }

    /** Ověří registrační údaje a vytvoří nový účet. */
    private function register(): void
    {
        $this->requirePost();
        if ($this->userId() !== null) {
            $this->redirect('/chyba/400');
        }
        $name = trim((string) ($_POST['user_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 255 || strlen($phone) > 20) {
            $this->flash('Zkontrolujte zadané údaje.');
            $this->redirect('/vstup/registrace');
        }
        try {
            $this->accounts->register($name, $email, $password, $phone === '' ? null : $phone);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $this->flash('Uživatelské jméno již existuje.');
                $this->redirect('/vstup/registrace');
            }
            throw $error;
        }
        $this->flash('Registrace byla dokončena. Nyní se můžete přihlásit.');
        $this->redirect('/vstup/prihlaseni');
    }

    /** Ověří přihlašovací údaje a založí uživatelskou session. */
    private function login(): void
    {
        $this->requirePost();
        if ($this->userId() !== null) {
            $this->redirect('/chyba/400');
        }
        $userId = $this->accounts->authenticate(
            trim((string) ($_POST['user_name'] ?? '')),
            (string) ($_POST['password'] ?? '')
        );
        if ($userId === null || $this->access->isBlocked($userId)) {
            $this->flash('Přihlášení se nezdařilo.');
            $this->redirect('/vstup/prihlaseni');
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $userId;
        $this->redirect('/uzivatel/' . $userId);
    }

    /** Změní profilové údaje, heslo nebo zruší účet. */
    private function updateProfile(string $action): void
    {
        $this->requirePost();
        $userId = $this->requireLogin();
        if ($action === 'smazatUzivatele') {
            if ($this->access->isSuperAdmin($userId)) {
                $this->flash('Účet superadministrátora nelze zrušit.');
                $this->redirect('/uzivatel/' . $userId);
            }
            if (!$this->accounts->passwordMatches($userId, (string) ($_POST['password'] ?? ''))) {
                $this->flash('Heslo není správné.');
                $this->redirect('/uzivatel/' . $userId);
            }
            $this->accounts->softDelete($userId);
            $_SESSION['user'] = null;
            session_regenerate_id(true);
            $this->redirect('/vstup/index');
        }
        if ($action === 'hesloUzivatele') {
            $newPassword = (string) ($_POST['password'] ?? '');
            if (strlen($newPassword) < 8 || strlen($newPassword) > 255) {
                $this->flash('Nové heslo musí mít 8 až 255 znaků.');
                $this->redirect('/uzivatel/' . $userId);
            }
            $changed = $this->accounts->changePassword(
                $userId,
                (string) ($_POST['password_old'] ?? ''),
                $newPassword
            );
            if (!$changed) {
                $this->flash('Heslo nebylo změněno; ověřte současné heslo a délku nového hesla.');
            } else {
                $this->flash('Heslo bylo změněno.');
            }
        } else {
            $field = match ($action) {
                'jmenoUzivatele' => 'user_name',
                'emailUzivatele' => 'email',
                default => 'phone',
            };
            $value = trim((string) ($_POST[$field] ?? ''));
            $maxLength = match ($field) {
                'email' => 254,
                'phone' => 20,
                default => 100,
            };
            if (($field === 'user_name' && $value === '') || ($field === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) || mb_strlen($value) > $maxLength) {
                $this->flash('Zadaná hodnota není platná.');
                $this->redirect('/uzivatel/' . $userId);
            }
            try {
                $this->accounts->updateProfile($userId, $field, $value);
            } catch (PDOException $error) {
                if ($error->getCode() !== '23000') {
                    throw $error;
                }
                $this->flash('Tato hodnota je již použita jiným uživatelem.');
                $this->redirect('/uzivatel/' . $userId);
            }
            $this->flash('Profil byl aktualizován.');
        }
        $this->redirect('/uzivatel/' . $userId);
    }
}