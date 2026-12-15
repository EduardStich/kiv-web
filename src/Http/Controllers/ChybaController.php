<?php

namespace Http\Controllers;

use Http\BaseController;

class ChybaController extends BaseController
{
    /** Nastaví sekci pro stránky s chybovými hlášeními. */
    public function __construct()
    {
        parent::__construct('chyba');
    }

    /** Vrátí podporované chybové stránky. */
    protected function items(): array
    {
        return ['index', '400', '403', '404', '500', '503'];
    }

    /** Nastaví HTTP kód a vykreslí odpovídající chybovou stránku. */
    public function item(string $item): void
    {
        parent::item($item);
        $messages = [
            'index' => 'Nastala neznámá chyba.',
            '400' => 'Požadavek není platný.',
            '403' => 'K této stránce nemáte přístup.',
            '404' => 'Požadovaná stránka nebyla nalezena.',
            '500' => 'Nastala vnitřní chyba serveru.',
            '503' => 'Služba je dočasně nedostupná.',
        ];
        if (!array_key_exists($item, $messages)) {
            $this->redirect('/chyba/404');
        }
        if ($item !== 'index') {
            http_response_code((int) $item);
        }
        $this->render('chyba/index', [
            'item' => $item,
            'code' => $item === 'index' ? '?' : $item,
            'message' => $messages[$item],
            'title' => 'Chyba ' . $item,
        ]);
    }
}