<?php

namespace Http\Controllers;

use Http\BaseController;

class VstupController extends BaseController
{
    public function __construct()
    {
        parent::__construct('vstup');
    }

    protected function items(): array
    {
        return ['index', 'registrace', 'prihlaseni'];
    }

    public function item(string $item): void
    {
        parent::item($item);
        if ($this->userId() !== null && in_array($item, ['registrace', 'prihlaseni'], true)) {
            $this->redirect('/uzivatel/' . $this->userId());
        }
        $this->render('vstup/' . $item, ['item' => $item, 'title' => 'Objednávky a produkty']);
    }
}