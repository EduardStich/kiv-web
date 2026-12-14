<h1>Správa objednávek</h1>
<?php if ($orders === []): ?>
    <p>Objednávky zatím nejsou vytvořeny.</p>
<?php else: ?>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>Číslo</th><th>Zákazník</th><th>Prodejce</th><th>Stav</th><th>Upravit stav</th></tr></thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><a href="/objednavka/<?= e($order['id']) ?>">#<?= e($order['id']) ?></a></td>
                    <td><?= e($order['user_name']) ?></td>
                    <td><?= e($order['company_name']) ?></td>
                    <td><?= e($statuses[$order['status']] ?? $order['status']) ?></td>
                    <td>
                        <form action="/administrace/stavObjednavky" method="post">
                            <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                            <label for="status-<?= e($order['id']) ?>">Nový stav</label>
                            <select id="status-<?= e($order['id']) ?>" name="status">
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= $order['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Uložit</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>