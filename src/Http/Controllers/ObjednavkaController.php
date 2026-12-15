<?php

namespace Http\Controllers;

use Http\BaseController;
use Models\CompanyModel;
use Models\OrderModel;

class ObjednavkaController extends BaseController
{
    private CompanyModel $companies;
    private OrderModel $orders;

    /** Inicializuje modely objednávek a firem. */
    public function __construct()
    {
        parent::__construct('objednavka');
        $this->companies = new CompanyModel($this->database);
        $this->orders = new OrderModel($this->database);
    }

    /** Vrátí dostupné stránky a akce objednávek. */
    protected function items(): array
    {
        return ['index', 'stav'];
    }

    /** Zobrazí seznam/detail objednávek nebo předá změnu stavu. */
    public function item(string $item): void
    {
        parent::item($item);
        $userId = $this->requireLogin();
        if ($item === 'stav') {
            $this->changeStatus($userId);
        }
        if ($item === 'index') {
            $this->render('objednavka/index', [
                'item' => $item,
                'orders' => $this->access->isAdmin($userId) ? $this->orders->all() : $this->orders->visibleTo($userId),
                'statuses' => OrderModel::STATUSES,
            ]);
            return;
        }
        $order = $this->orders->find((int) $item);
        if ($order === null) {
            $this->redirect('/chyba/404');
        }
        $canManage = $this->access->isAdmin($userId) || $this->companies->isManager((int) $order['company_id'], $userId);
        if ((int) $order['user_id'] !== $userId && !$canManage) {
            $this->redirect('/chyba/403');
        }
        $this->render('objednavka/detail', [
            'item' => 'detail',
            'order' => $order,
            'canManage' => $canManage,
            'statuses' => OrderModel::STATUSES,
        ]);
    }

    /** Ověří oprávnění a změní stav objednávky z POST požadavku. */
    private function changeStatus(int $userId): never
    {
        $this->requirePost();
        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $order = $orderId === false ? null : $this->orders->find((int) $orderId);
        if ($order === null) {
            $this->redirect('/chyba/404');
        }
        if (!$this->access->isAdmin($userId) && !$this->companies->isManager((int) $order['company_id'], $userId)) {
            $this->redirect('/chyba/403');
        }
        $this->orders->setStatus((int) $orderId, (string) ($_POST['status'] ?? ''));
        $this->flash('Stav objednávky byl změněn.');
        $this->redirect('/objednavka/' . $orderId);
    }
}