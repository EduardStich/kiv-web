<?php

namespace Http\Controllers;

use Http\BaseController;
use Models\CatalogModel;
use Models\CompanyModel;

class ProdejceController extends BaseController
{
    private CompanyModel $companies;
    private CatalogModel $catalog;

    /** Inicializuje modely firem a katalogu. */
    public function __construct()
    {
        parent::__construct('prodejce');
        $this->companies = new CompanyModel($this->database);
        $this->catalog = new CatalogModel($this->database);
    }

    /** Vrátí stránky a akce dostupné v sekci prodejců. */
    protected function items(): array
    {
        return ['index', 'pridatProdejce', 'jmenoProdejce', 'vytvoritProdukt', 'pridatProdukt', 'odebratProdukt', 'stavProduktu', 'nahratObrazek'];
    }

    /** Zobrazí prodejce nebo zpracuje akci správy firmy a produktů. */
    public function item(string $item): void
    {
        parent::item($item);
        if (in_array($item, ['pridatProdejce', 'jmenoProdejce', 'vytvoritProdukt', 'pridatProdukt', 'odebratProdukt', 'stavProduktu', 'nahratObrazek'], true)) {
            $this->manage($item);
            return;
        }
        if ($item === 'index') {
            $userId = $this->userId();
            $this->render('prodejce/index', [
                'item' => $item,
                'companies' => $this->companies->visibleTo($userId, $userId !== null && $this->access->isAdmin($userId)),
                'canRegister' => $userId !== null,
            ]);
            return;
        }
        $companyId = (int) $item;
        $company = $this->companies->find($companyId);
        $userId = $this->userId();
        $isManager = $userId !== null && $this->companies->isManager($companyId, $userId);
        $isAdmin = $userId !== null && $this->access->isAdmin($userId);
        if ($company === null || (!(bool) $company['active'] && !$isManager && !$isAdmin)) {
            $this->redirect('/chyba/404');
        }
        $this->render('prodejce/detail', [
            'item' => 'detail',
            'company' => $company,
            'products' => $this->catalog->forCompany($companyId, $isManager || $isAdmin),
            'canManage' => $isManager,
            'canRename' => $isManager,
        ]);
    }

    /** Zpracuje změny firmy, produktů, zásob a produktových obrázků. */
    private function manage(string $action): void
    {
        $this->requirePost();
        $userId = $this->requireLogin();
        if ($action === 'pridatProdejce') {
            $name = trim((string) ($_POST['company_name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) {
                $this->flash('Zadejte platný název prodejce.');
                $this->redirect('/prodejce/index');
            }
            $companyId = $this->companies->createForUser($userId, $name);
            $this->flash('Prodejce byl založen jako neaktivní a čeká na aktivaci administrátorem.');
            $this->redirect('/prodejce/' . $companyId);
        }

        $companyId = $this->positiveId($_POST['company_id'] ?? null);
        if (!$this->companies->isManager($companyId, $userId)) {
            $this->redirect('/chyba/403');
        }
        if ($action === 'jmenoProdejce') {
            $name = trim((string) ($_POST['company_name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) {
                $this->redirect('/chyba/400');
            }
            $this->companies->rename($companyId, $name);
            $this->flash('Název prodejce byl změněn.');
        } elseif ($action === 'vytvoritProdukt') {
            $name = trim((string) ($_POST['product_name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 10000 || $quantity === false || $quantity < 0) {
                $this->redirect('/chyba/400');
            }
            $imagePath = null;
            try {
                $imagePath = $this->receiveProductImage($_FILES['image'] ?? null, false);
                $this->catalog->create($companyId, $name, $description, (int) $quantity, $imagePath);
            } catch (\InvalidArgumentException $error) {
                $this->removeProductImage($imagePath);
                $this->flash($error->getMessage());
                $this->redirect('/prodejce/' . $companyId);
            } catch (\Throwable $error) {
                $this->removeProductImage($imagePath);
                throw $error;
            }
            $this->flash('Produkt byl vytvořen.');
        } elseif ($action === 'stavProduktu') {
            $productId = $this->positiveId($_POST['product_id'] ?? null);
            $active = $_POST['active'] ?? null;
            if (!in_array($active, ['0', '1'], true)) {
                $this->redirect('/chyba/400');
            }
            $this->catalog->setActive($companyId, $productId, $active === '1');
            $this->flash('Stav produktu byl změněn.');
        } elseif ($action === 'nahratObrazek') {
            $productId = $this->positiveId($_POST['product_id'] ?? null);
            $product = $this->catalog->find($productId);
            if ($product === null || (int) $product['company_id'] !== $companyId) {
                $this->redirect('/chyba/404');
            }
            try {
                $imagePath = $this->receiveProductImage($_FILES['image'] ?? null, true);
            } catch (\InvalidArgumentException $error) {
                $this->flash($error->getMessage());
                $this->redirect('/prodejce/' . $companyId);
            }
            try {
                $this->catalog->setImagePath($companyId, $productId, $imagePath);
            } catch (\Throwable $error) {
                $this->removeProductImage($imagePath);
                throw $error;
            }
            $this->removeProductImage($product['image_path'] ?? null);
            $this->flash('Obrázek produktu byl uložen.');
        } else {
            $productId = $this->positiveId($_POST['product_id'] ?? null);
            if ($action === 'pridatProdukt' || $action === 'odebratProdukt') {
                $this->catalog->adjustQuantity($companyId, $productId, $action === 'pridatProdukt' ? 1 : -1);
            }
            $this->flash('Produkt byl upraven.');
        }
        $this->redirect('/prodejce/' . $companyId);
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

    /** Ověří a uloží nahraný JPG obrázek produktu. */
    private function receiveProductImage(?array $file, bool $required): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new \InvalidArgumentException('Vyberte obrázek produktu ve formátu JPG 500 × 500.');
            }
            return null;
        }
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['name']) || !is_string($file['tmp_name']) || !is_string($file['name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Obrázek se nepodařilo nahrát. Vyberte soubor JPG 500 × 500.');
        }
        $size = filesize($file['tmp_name']);
        $image = @getimagesize($file['tmp_name']);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'jpg' || $size === false || $size > 2 * 1024 * 1024 || $mime !== 'image/jpeg' || $image === false || $image[2] !== IMAGETYPE_JPEG || $image[0] !== 500 || $image[1] !== 500) {
            throw new \InvalidArgumentException('Povolen je pouze obrázek JPG o rozměrech přesně 500 × 500 pixelů a velikosti nejvýše 2 MB.');
        }
        $directory = dirname(__DIR__, 3) . '/public/uploads/products';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \InvalidArgumentException('Adresář pro obrázky produktů není dostupný.');
        }
        $filename = bin2hex(random_bytes(16)) . '.jpg';
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            throw new \InvalidArgumentException('Obrázek produktu se nepodařilo uložit.');
        }
        return '/uploads/products/' . $filename;
    }

    /** Odstraní obrázek produktu, pokud odpovídá spravované cestě. */
    private function removeProductImage(?string $imagePath): void
    {
        if ($imagePath === null || preg_match('~^/uploads/products/[a-f0-9]{32}\.jpg$~D', $imagePath) !== 1) {
            return;
        }
        $path = dirname(__DIR__, 3) . '/public' . $imagePath;
        if (is_file($path)) {
            unlink($path);
        }
    }
}