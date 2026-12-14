<h1>Produkty</h1>
<p>Každá objednávka může obsahovat produkty pouze od jednoho prodejce.</p>
<p>
    <label for="product-search">Hledat produkt nebo prodejce</label>
    <input id="product-search" type="search" autocomplete="off">
</p>
<p id="search-status" aria-live="polite"></p>
<?php if ($products === []): ?>
    <p>Momentálně nejsou dostupné žádné produkty.</p>
<?php else: ?>
    <?php $groups = []; foreach ($products as $product) { $groups[$product['company_id']]['name'] = $product['company_name']; $groups[$product['company_id']]['products'][] = $product; } ?>
    <?php foreach ($groups as $companyId => $group): ?>
        <section class="card p-3 p-md-4">
            <h2><a href="/prodejce/<?= e($companyId) ?>"><?= e($group['name']) ?></a></h2>
            <?php if (!empty($_SESSION['user'])): ?>
                <form action="/produkt/objednat" method="post">
                    <input type="hidden" name="company_id" value="<?= e($companyId) ?>">
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead><tr><th>Obrázek</th><th>Produkt</th><th>Popis</th><th>Skladem</th><?php if (!empty($_SESSION['user'])): ?><th>Počet</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($group['products'] as $product): ?>
                            <tr data-product-id="<?= e($product['id']) ?>">
                                <td><img class="img-fluid rounded" src="<?= e($product['image_path'] ?: '/images/product-placeholder.svg') ?>" alt="Obrázek produktu <?= e($product['product_name']) ?>" width="100" height="100"></td>
                                <td><a href="/produkt/<?= e($product['id']) ?>"><?= e($product['product_name']) ?></a></td>
                                <td><?= e($product['description']) ?></td>
                                <td><?= e($product['quantity']) ?></td>
                                <?php if (!empty($_SESSION['user'])): ?>
                                    <td><input aria-label="Počet kusů produktu <?= e($product['product_name']) ?>" name="items[<?= e($product['id']) ?>]" type="number" min="0" max="<?= e($product['quantity']) ?>" value="0"></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($_SESSION['user'])): ?>
                    <button type="submit">Vytvořit objednávku u tohoto prodejce</button>
                </form>
            <?php else: ?>
                <p><a href="/vstup/prihlaseni">Přihlaste se</a> pro vytvoření objednávky.</p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>