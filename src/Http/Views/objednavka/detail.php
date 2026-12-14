<h1>Objednávka #<?= e($order['id']) ?></h1>
<dl>
    <dt>Zákazník</dt><dd><a href="/uzivatel/<?= e($order['user_id']) ?>"><?= e($order['user_name']) ?></a></dd>
    <dt>Prodejce</dt><dd><a href="/prodejce/<?= e($order['company_id']) ?>"><?= e($order['company_name']) ?></a></dd>
    <dt>Stav</dt><dd><?= e($statuses[$order['status']] ?? $order['status']) ?></dd>
    <dt>Vytvořeno</dt><dd><?= e($order['created_at']) ?></dd>
</dl>
<h2>Položky</h2>
<ul>
    <?php foreach ($order['items'] as $product): ?>
        <li><?= e($product['product_name']) ?>: <?= e($product['quantity']) ?> ks</li>
    <?php endforeach; ?>
</ul>
<?php if ($canManage): ?>
    <form action="/objednavka/stav" method="post">
        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
        <label for="status">Změnit stav</label>
        <select id="status" name="status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $order['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Uložit stav</button>
    </form>
<?php endif; ?>