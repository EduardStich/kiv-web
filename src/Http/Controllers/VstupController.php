<?php

namespace Http\Controllers;

use Http\BaseController;

class VstupController extends BaseController
{
    /** Nastaví sekci vstupních a úvodních stránek. */
    public function __construct()
    {
        parent::__construct('vstup');
    }

    /** Vrátí veřejné stránky vstupu. */
    protected function items(): array
    {
        return ['index', 'registrace', 'prihlaseni'];
    }

    /** Přesměruje přihlášené uživatele a zobrazí požadovanou stránku. */
    public function item(string $item): void
    {
        parent::item($item);
        if ($this->userId() !== null && in_array($item, ['registrace', 'prihlaseni'], true)) {
            $this->redirect('/uzivatel/' . $this->userId());
        }
        $this->render('vstup/' . $item, ['item' => $item, 'title' => 'Objednávky a produkty']);
    }
}