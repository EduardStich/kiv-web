<h1><?= e($product['product_name']) ?></h1>
<div class="row g-4 align-items-start product-detail">
    <div class="col-12 col-md-5">
        <img class="product-detail-image rounded border bg-white" src="<?= e($product['image_path'] ?: '/images/product-placeholder.svg') ?>" alt="Obrázek produktu <?= e($product['product_name']) ?>" width="500" height="500">
    </div>
    <div class="col-12 col-md-7">
        <dl class="row">
            <dt class="col-sm-3">Prodejce</dt><dd class="col-sm-9"><a href="/prodejce/<?= e($product['company_id']) ?>"><?= e($product['company_name']) ?></a></dd>
            <dt class="col-sm-3">Popis</dt><dd class="col-sm-9 text-wrap-anywhere"><?= e($product['description']) ?></dd>
            <dt class="col-sm-3">Skladem</dt><dd class="col-sm-9"><?= e($product['quantity']) ?></dd>
        </dl>
<?php if ((bool) $product['active'] && (bool) $product['company_active'] && (int) $product['quantity'] > 0): ?>
    <?php if (!empty($_SESSION['user'])): ?>
        <form class="order-form" action="/produkt/objednat" method="post">
            <input type="hidden" name="company_id" value="<?= e($product['company_id']) ?>">
            <label class="form-label" for="quantity">Počet kusů</label>
            <input class="form-control product-quantity" id="quantity" name="items[<?= e($product['id']) ?>]" type="number" min="1" max="<?= e($product['quantity']) ?>" value="1" required>
            <button class="btn btn-primary mt-2" type="submit">Vytvořit objednávku tohoto produktu</button>
        </form>
    <?php else: ?>
        <p><a href="/vstup/prihlaseni">Přihlaste se</a> pro vytvoření objednávky.</p>
    <?php endif; ?>
<?php endif; ?>
    </div>
</div>