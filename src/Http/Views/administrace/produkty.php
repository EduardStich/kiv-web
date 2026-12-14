<h1>Správa produktů</h1>
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
    <thead><tr><th>ID</th><th>Produkt</th><th>Prodejce</th><th>Skladem</th><th>Stav</th><th>Akce</th></tr></thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= e($product['id']) ?></td>
                <td><a href="/produkt/<?= e($product['id']) ?>"><?= e($product['product_name']) ?></a></td>
                <td><?= e($product['company_name']) ?></td>
                <td><?= e($product['quantity']) ?></td>
                <td><?= (bool) $product['active'] ? 'Aktivní' : 'Skrytý' ?></td>
                <td>
                    <form action="/administrace/stavProduktu" method="post">
                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                        <button type="submit"><?= (bool) $product['active'] ? 'Skrýt' : 'Zveřejnit' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>