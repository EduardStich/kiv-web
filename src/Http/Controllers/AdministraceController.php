<?php

namespace Http\Controllers;

use Http\BaseController;
use Models\AccountModel;
use Models\CatalogModel;
use Models\CompanyModel;
use Models\OrderModel;

class AdministraceController extends BaseController
{
    private AccountModel $accounts;
    private CatalogModel $catalog;
    private CompanyModel $companies;
    private OrderModel $orders;

    public function __construct()
    {
        parent::__construct('administrace');
        $this->accounts = new AccountModel($this->database);
        $this->catalog = new CatalogModel($this->database);
        $this->companies = new CompanyModel($this->database);
        $this->orders = new OrderModel($this->database);
    }

    protected function items(): array
    {
        return ['index', 'objednavky', 'prodejci', 'produkty', 'uzivatele', 'stavProdejce', 'stavProduktu', 'stavUzivatele', 'stavObjednavky', 'pridaniRole', 'odebraniRole'];
    }

    public function item(string $item): void
    {
        parent::item($item);
        $adminId = $this->requireAdmin();
        if (in_array($item, ['stavProdejce', 'stavProduktu', 'stavUzivatele', 'stavObjednavky', 'pridaniRole', 'odebraniRole'], true)) {
            $this->requirePost();
            $this->update($item, $adminId);
            return;
        }

        $data = ['item' => $item];
        if ($item === 'prodejci') {
            $data['companies'] = $this->companies->allForAdmin();
        } elseif ($item === 'produkty') {
            $data['products'] = $this->catalog->allForAdmin();
        } elseif ($item === 'uzivatele') {
            $data['users'] = $this->accounts->allUsers();
            $data['roles'] = $this->access->allRoles();
            $data['canManageAdminRoles'] = $this->access->isSuperAdmin($adminId);
        } elseif ($item === 'objednavky') {
            $data['orders'] = $this->orders->all();
            $data['statuses'] = OrderModel::STATUSES;
        }
        $this->render('administrace/' . $item, $data);
    }

    private function update(string $action, int $adminId): void
    {
        if ($action === 'stavProdejce') {
            $this->companies->toggleActive($this->positiveId($_POST['company_id'] ?? null));
            $this->flash('Stav prodejce byl změněn.');
            $this->redirect('/administrace/prodejci');
        }
        if ($action === 'stavProduktu') {
            $this->catalog->toggleActive($this->positiveId($_POST['product_id'] ?? null));
            $this->flash('Stav produktu byl změněn.');
            $this->redirect('/administrace/produkty');
        }
        if ($action === 'stavUzivatele') {
            $userId = $this->positiveId($_POST['user_id'] ?? null);
            $this->protectSuperAdmin($userId);
            $this->accounts->setActive($userId);
            $this->flash('Stav uživatele byl změněn.');
            $this->redirect('/administrace/uzivatele');
        }
        if ($action === 'stavObjednavky') {
            $this->orders->setStatus(
                $this->positiveId($_POST['order_id'] ?? null),
                (string) ($_POST['status'] ?? '')
            );
            $this->flash('Stav objednávky byl změněn.');
            $this->redirect('/administrace/objednavky');
        }

        $userId = $this->positiveId($_POST['user_id'] ?? null);
        $roleId = $this->positiveId($_POST['role_id'] ?? null);
        $role = $this->access->role($roleId);
        if ($role === null || $this->accounts->profile($userId) === null) {
            $this->redirect('/chyba/404');
        }
        $this->protectRoleChange($adminId, $userId, $role['role_name']);
        if ($action === 'pridaniRole') {
            $changed = $this->access->assignRole($userId, $roleId);
            $this->flash($changed ? 'Role byla přidána.' : 'Uživatel již tuto roli má.');
        } else {
            if ($role['role_name'] === 'ADMIN_ADMIN' && $this->access->roleUserCount($roleId) <= 1) {
                $this->flash('Poslední hlavní administrátorskou roli nelze odebrat.');
                $this->redirect('/administrace/uzivatele');
            }
            $changed = $this->access->removeRole($userId, $roleId);
            $this->flash($changed ? 'Role byla odebrána.' : 'Uživatel tuto roli nemá.');
        }
        $this->redirect('/administrace/uzivatele');
    }

    private function protectRoleChange(int $adminId, int $userId, string $roleName): void
    {
        if (in_array($roleName, ['ADMIN', 'ADMIN_ADMIN'], true) && !$this->access->isSuperAdmin($adminId)) {
            $this->redirect('/chyba/403');
        }
        if (in_array($roleName, ['BLOCKED', 'DELETED'], true) && $this->access->isSuperAdmin($userId)) {
            $this->redirect('/chyba/403');
        }
        if (in_array($roleName, ['BLOCKED', 'DELETED'], true) && $this->access->isAdmin($userId) && !$this->access->isSuperAdmin($adminId)) {
            $this->redirect('/chyba/403');
        }
        if ($roleName === 'ADMIN_ADMIN' && !$this->access->isSuperAdmin($adminId)) {
            $this->redirect('/chyba/403');
        }
    }

    private function protectSuperAdmin(int $userId): void
    {
        if ($this->access->isSuperAdmin($userId)) {
            $this->redirect('/chyba/403');
        }
    }

    private function positiveId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->redirect('/chyba/400');
        }
        return (int) $id;
    }
}