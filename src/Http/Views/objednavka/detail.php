<h1>Objednávka #<?= e($order['id']) ?></h1>
<dl class="row">
    <dt class="col-sm-3">Zákazník</dt><dd class="col-sm-9"><a href="/uzivatel/<?= e($order['user_id']) ?>"><?= e($order['user_name']) ?></a> (<?= e($order['customer_email']) ?>)</dd>
    <dt class="col-sm-3">Prodejce</dt><dd class="col-sm-9"><a href="/prodejce/<?= e($order['company_id']) ?>"><?= e($order['company_name']) ?></a> (<?= e($order['seller_emails'] ?: 'E-mail neuveden') ?>)</dd>
    <dt class="col-sm-3">Stav</dt><dd class="col-sm-9"><?= e($statuses[$order['status']] ?? $order['status']) ?></dd>
    <dt class="col-sm-3">Vytvořeno</dt><dd class="col-sm-9"><?= e($order['created_at']) ?></dd>
</dl>
<h2>Položky</h2>
<ul class="list-group mb-3">
    <?php foreach ($order['items'] as $product): ?>
        <li class="list-group-item"><?= e($product['product_name']) ?>: <?= e($product['quantity']) ?> ks</li>
    <?php endforeach; ?>
</ul>
<?php if ($canManage): ?>
    <form action="/objednavka/stav" method="post">
        <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
        <label class="form-label" for="status">Změnit stav</label>
        <select id="status" name="status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $order['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary mt-2" type="submit">Uložit stav</button>
    </form>
<?php endif; ?>