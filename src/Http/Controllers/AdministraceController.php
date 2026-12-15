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

    /** Inicializuje modely používané administrací. */
    public function __construct()
    {
        parent::__construct('administrace');
        $this->accounts = new AccountModel($this->database);
        $this->catalog = new CatalogModel($this->database);
        $this->companies = new CompanyModel($this->database);
        $this->orders = new OrderModel($this->database);
    }

    /** Vyjmenuje stránky a změnové akce administrace. */
    protected function items(): array
    {
        return ['index', 'objednavky', 'prodejci', 'produkty', 'uzivatele', 'stavProdejce', 'stavProduktu', 'stavObjednavky', 'pridaniRole', 'odebraniRole', 'pridaniProdejce', 'odebraniProdejce'];
    }

    /** Zobrazí administrativní přehled nebo předá změnu ke zpracování. */
    public function item(string $item): void
    {
        parent::item($item);
        $adminId = $this->requireAdmin();
        if (in_array($item, ['stavProdejce', 'stavProduktu', 'stavObjednavky', 'pridaniRole', 'odebraniRole', 'pridaniProdejce', 'odebraniProdejce'], true)) {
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
            $data['companies'] = $this->companies->allForAdmin();
            $data['sellerCompaniesByUser'] = [];
            foreach ($this->companies->allSellerAssignments() as $assignment) {
                $userId = (int) $assignment['user_id'];
                $data['sellerCompaniesByUser'][$userId][] = [
                    'id' => (int) $assignment['company_id'],
                    'name' => $assignment['company_name'],
                ];
            }
        } elseif ($item === 'objednavky') {
            $data['orders'] = $this->orders->all();
            $data['statuses'] = OrderModel::STATUSES;
        }
        $this->render('administrace/' . $item, $data);
    }

    /** Zpracuje administrativní změny rolí, firem, produktů a objednávek. */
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
        if ($action === 'stavObjednavky') {
            $this->orders->setStatus(
                $this->positiveId($_POST['order_id'] ?? null),
                (string) ($_POST['status'] ?? '')
            );
            $this->flash('Stav objednávky byl změněn.');
            $this->redirect('/administrace/objednavky');
        }
        if (in_array($action, ['pridaniProdejce', 'odebraniProdejce'], true)) {
            $userId = $this->positiveId($_POST['user_id'] ?? null);
            $companyId = $this->positiveId($_POST['company_id'] ?? null);
            if ($this->accounts->profile($userId) === null || $this->companies->find($companyId) === null) {
                $this->redirect('/chyba/404');
            }
            if ($action === 'pridaniProdejce') {
                $changed = $this->companies->assignSeller($companyId, $userId);
                $this->flash($changed ? 'Uživatel byl přidán k firmě.' : 'Uživatel již patří k této firmě.');
            } else {
                $result = $this->companies->removeSeller($companyId, $userId);
                $message = match ($result) {
                    'removed' => 'Uživatel byl odebrán z firmy.',
                    'last_seller' => 'Firmě musí zůstat alespoň jeden prodejce. Nejprve přidejte jiného prodejce.',
                    default => 'Uživatel k této firmě nepatřil.',
                };
                $this->flash($message);
            }
            $this->redirect('/administrace/uzivatele');
        }

        $userId = $this->positiveId($_POST['user_id'] ?? null);
        $roleId = $this->positiveId($_POST['role_id'] ?? null);
        $role = $this->access->role($roleId);
        if ($role === null || $this->accounts->profile($userId) === null) {
            $this->redirect('/chyba/404');
        }
        $denial = $this->roleChangeDenial($adminId, $userId, $role['role_name']);
        if ($denial !== null) {
            $this->flash($denial);
            $this->redirect('/administrace/uzivatele');
        }
        if ($action === 'pridaniRole') {
            $changed = $this->access->assignRole($userId, $roleId);
            $this->flash($changed ? 'Role byla přidána.' : 'Uživatel již tuto roli má.');
        } else {
            $changed = $this->access->removeRole($userId, $roleId);
            $this->flash($changed ? 'Role byla odebrána.' : 'Uživatel tuto roli nemá.');
        }
        $this->redirect('/administrace/uzivatele');
    }

    /** Vrátí důvod zamítnutí změny role, nebo null při povolené změně. */
    private function roleChangeDenial(int $adminId, int $userId, string $roleName): ?string
    {
        $isSuperAdmin = $this->access->isSuperAdmin($adminId);
        if ($roleName === 'ADMIN_ADMIN') {
            return 'Roli superadministrátora nelze spravovat.';
        }
        if ($roleName === 'ADMIN' && !$isSuperAdmin) {
            return 'Administrátorské role může spravovat pouze superadministrátor.';
        }
        if ($roleName === 'DELETED' && !$isSuperAdmin) {
            return 'Roli DELETED může přidat nebo odebrat pouze superadministrátor.';
        }
        if (in_array($roleName, ['BLOCKED', 'DELETED'], true) && $this->access->isSuperAdmin($userId)) {
            return 'Role superadministrátora nelze tímto způsobem měnit.';
        }
        if (in_array($roleName, ['BLOCKED', 'DELETED'], true) && $this->access->isAdmin($userId) && !$isSuperAdmin) {
            return 'Role administrátora může měnit pouze superadministrátor.';
        }
        return null;
    }


    /** Ověří kladné celočíselné ID z uživatelského vstupu. */
    private function positiveId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->redirect('/chyba/400');
        }
        return (int) $id;
    }
}