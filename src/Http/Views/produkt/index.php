<h1>Produkty</h1>
<p>Každá objednávka může obsahovat produkty pouze od jednoho prodejce.</p>
<div class="mb-3 search-field">
    <label class="form-label" for="product-search">Hledat produkt nebo prodejce</label>
    <input class="form-control" id="product-search" type="search" autocomplete="off">
</div>
<p class="small text-muted" id="search-status" aria-live="polite"></p>
<?php if ($products === []): ?>
    <p>Momentálně nejsou dostupné žádné produkty.</p>
<?php else: ?>
    <?php $groups = []; foreach ($products as $product) { $groups[$product['company_id']]['name'] = $product['company_name']; $groups[$product['company_id']]['products'][] = $product; } ?>
    <?php foreach ($groups as $companyId => $group): ?>
        <section class="card mb-4">
            <div class="card-body">
                <h2 class="h4 mb-3"><a href="/prodejce/<?= e($companyId) ?>"><?= e($group['name']) ?></a></h2>
                <?php if (!empty($_SESSION['user'])): ?>
                    <form action="/produkt/objednat" method="post">
                        <input type="hidden" name="company_id" value="<?= e($companyId) ?>">
                <?php endif; ?>
                <div class="product-list d-flex flex-column gap-2 mb-3">
                    <?php foreach ($group['products'] as $product): ?>
                        <article class="card product-card product-list-item" data-product-id="<?= e($product['id']) ?>">
                            <a class="product-image-link" href="/produkt/<?= e($product['id']) ?>">
                                <img class="card-img-top product-card-image" src="<?= e($product['image_path'] ?: '/images/product-placeholder.svg') ?>" alt="Obrázek produktu <?= e($product['product_name']) ?>" width="500" height="500">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h3 class="h5"><a href="/produkt/<?= e($product['id']) ?>"><?= e($product['product_name']) ?></a></h3>
                                <p class="product-description"><?= e($product['description']) ?></p>
                                <p class="small text-muted mb-2">Skladem <strong><?= e($product['quantity']) ?></strong> ks</p>
                                <?php if (!empty($_SESSION['user'])): ?>
                                    <label class="form-label mt-auto" for="quantity-<?= e($product['id']) ?>">Počet kusů</label>
                                    <input class="form-control product-quantity" id="quantity-<?= e($product['id']) ?>" aria-label="Počet kusů produktu <?= e($product['product_name']) ?>" name="items[<?= e($product['id']) ?>]" type="number" min="0" max="<?= e($product['quantity']) ?>" value="0">
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($_SESSION['user'])): ?>
                    <button class="btn btn-primary" type="submit">Vytvořit objednávku u tohoto prodejce</button>
                    </form>
                <?php else: ?>
                    <p><a href="/vstup/prihlaseni">Přihlaste se</a> pro vytvoření objednávky.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>