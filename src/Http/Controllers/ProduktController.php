<?php

namespace Http\Controllers;

use Http\BaseController;
use Models\CatalogModel;
use Models\CompanyModel;
use Models\OrderModel;

class ProduktController extends BaseController
{
    private CatalogModel $catalog;
    private CompanyModel $companies;
    private OrderModel $orders;

    /** Inicializuje modely katalogu, firem a objednávek. */
    public function __construct()
    {
        parent::__construct('produkt');
        $this->catalog = new CatalogModel($this->database);
        $this->companies = new CompanyModel($this->database);
        $this->orders = new OrderModel($this->database);
    }

    /** Vrátí dostupné stránky a akce katalogu. */
    protected function items(): array
    {
        return ['index', 'hledat', 'objednat'];
    }

    /** Zobrazí produkty, detail produktu nebo zpracuje akci. */
    public function item(string $item): void
    {
        parent::item($item);
        if ($item === 'hledat') {
            $this->search();
        }
        if ($item === 'objednat') {
            $this->placeOrder();
        }
        if ($item === 'index') {
            $this->render('produkt/index', ['item' => $item, 'products' => $this->catalog->publicProducts()]);
            return;
        }
        $productId = (int) $item;
        $product = $this->catalog->find($productId);
        $userId = $this->userId();
        $canViewPrivate = $userId !== null && ($this->access->isAdmin($userId) || $this->companies->isManager((int) ($product['company_id'] ?? 0), $userId));
        if ($product === null || (!(bool) $product['active'] || !(bool) $product['company_active']) && !$canViewPrivate) {
            $this->redirect('/chyba/404');
        }
        $this->render('produkt/detail', ['item' => 'detail', 'product' => $product]);
    }

    /** Vrátí výsledky vyhledávání produktů ve formátu JSON. */
    private function search(): never
    {
        $term = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->catalog->search($term), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    /** Ověří vstup a vytvoří objednávku přihlášeného uživatele. */
    private function placeOrder(): never
    {
        $this->requirePost();
        $userId = $this->requireLogin();
        $companyId = filter_var($_POST['company_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $items = $_POST['items'] ?? [];
        if ($companyId === false || !is_array($items)) {
            $this->redirect('/chyba/400');
        }
        try {
            $orderId = $this->orders->create($userId, (int) $companyId, $items);
        } catch (\InvalidArgumentException $error) {
            $this->flash($error->getMessage());
            $this->redirect('/produkt/index');
        }
        $this->flash('Objednávka byla vytvořena.');
        $this->redirect('/objednavka/' . $orderId);
    }
}