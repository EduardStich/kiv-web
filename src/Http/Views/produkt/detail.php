<h1><?= e($product['product_name']) ?></h1>
<p><img class="img-fluid rounded" src="<?= e($product['image_path'] ?: '/images/product-placeholder.svg') ?>" alt="Obrázek produktu <?= e($product['product_name']) ?>" width="500" height="500"></p>
<dl>
    <dt>Prodejce</dt><dd><a href="/prodejce/<?= e($product['company_id']) ?>"><?= e($product['company_name']) ?></a></dd>
    <dt>Popis</dt><dd><?= e($product['description']) ?></dd>
    <dt>Skladem</dt><dd><?= e($product['quantity']) ?></dd>
</dl>
<?php if ((bool) $product['active'] && (bool) $product['company_active'] && (int) $product['quantity'] > 0): ?>
    <?php if (!empty($_SESSION['user'])): ?>
        <form action="/produkt/objednat" method="post">
            <input type="hidden" name="company_id" value="<?= e($product['company_id']) ?>">
            <label for="quantity">Počet kusů</label>
            <input id="quantity" name="items[<?= e($product['id']) ?>]" type="number" min="1" max="<?= e($product['quantity']) ?>" value="1" required>
            <button type="submit">Objednat</button>
        </form>
    <?php else: ?>
        <p><a href="/vstup/prihlaseni">Přihlaste se</a> pro vytvoření objednávky.</p>
    <?php endif; ?>
<?php endif; ?>