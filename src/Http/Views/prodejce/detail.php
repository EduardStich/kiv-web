<h1><?= e($company['company_name']) ?></h1>
<?php if (!(bool) $company['active']): ?>
    <p>Stav prodejce: Neaktivní.</p>
<?php endif; ?>
<?php if ($canRename): ?>
    <form action="/prodejce/jmenoProdejce" method="post">
        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
        <label for="company-name">Nový název</label>
        <input id="company-name" name="company_name" maxlength="100" required>
        <button class="mt-2" type="submit">Změnit název</button>
    </form>
<?php endif; ?>
<h2>Produkty</h2>
<?php if ($products === []): ?>
    <p>Prodejce zatím nenabízí žádné produkty.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr><th scope="col">Produkt</th><th scope="col">Popis</th><th scope="col">Skladem</th><?php if ($canManage): ?><th scope="col">Stav</th><th scope="col">Správa</th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <img src="<?= e($product['image_path'] ?: '/images/product-placeholder.svg') ?>" alt="Obrázek produktu <?= e($product['product_name']) ?>" width="100" height="100">
                            <a href="/produkt/<?= e($product['id']) ?>"><?= e($product['product_name']) ?></a>
                        </td>
                        <td><?= e($product['description']) ?></td>
                        <td><?= e($product['quantity']) ?></td>
                        <?php if ($canManage): ?>
                            <td>
                                <span><?= (bool) $product['active'] ? 'Aktivní' : 'Neaktivní' ?></span>
                                <form action="/prodejce/stavProduktu" method="post">
                                    <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                                    <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                    <input type="hidden" name="active" value="<?= (bool) $product['active'] ? '0' : '1' ?>">
                                    <button type="submit"><?= (bool) $product['active'] ? 'Deaktivovat' : 'Aktivovat' ?></button>
                                </form>
                            </td>
                            <td>
                                <div>
                                    <form action="/prodejce/pridatProdukt" method="post">
                                        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                        <button type="submit">Přidat kus</button>
                                    </form>
                                    <form action="/prodejce/odebratProdukt" method="post">
                                        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                        <button type="submit">Odebrat kus</button>
                                    </form>
                                    <form action="/prodejce/nahratObrazek" method="post" enctype="multipart/form-data">
                                        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                        <label for="product-image-<?= e($product['id']) ?>">Obrázek JPG 500 × 500</label>
                                        <input id="product-image-<?= e($product['id']) ?>" name="image" type="file" accept=".jpg,image/jpeg" required>
                                        <button type="submit">Nahrát obrázek</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php if ($canManage): ?>
    <h2>Přidat produkt</h2>
    <form action="/prodejce/vytvoritProdukt" method="post" enctype="multipart/form-data">
        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
        <div>
            <label for="product-name">Název</label>
            <input id="product-name" name="product_name" maxlength="100" required>
        </div>
        <div>
            <label for="description">Popis</label>
            <textarea id="description" name="description" maxlength="10000" required></textarea>
        </div>
        <div>
            <label for="quantity">Počáteční množství</label>
            <input id="quantity" name="quantity" type="number" min="0" required>
        </div>
        <div>
            <label for="new-product-image">Obrázek JPG 500 × 500 (nepovinný)</label>
            <input id="new-product-image" name="image" type="file" accept=".jpg,image/jpeg">
        </div>
        <button class="mt-2" type="submit">Vytvořit produkt</button>
    </form>
<?php endif; ?>