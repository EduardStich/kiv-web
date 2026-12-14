<h1>Objednávky</h1>
<?php if ($orders === []): ?>
    <p>Zatím zde nejsou žádné objednávky.</p>
<?php else: ?>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>Číslo</th><th>Zákazník</th><th>Prodejce</th><th>Stav</th><th>Vytvořeno</th></tr></thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><a href="/objednavka/<?= e($order['id']) ?>">#<?= e($order['id']) ?></a></td>
                    <td><?= e($order['user_name']) ?></td>
                    <td><?= e($order['company_name']) ?></td>
                    <td><?= e($statuses[$order['status']] ?? $order['status']) ?></td>
                    <td><?= e($order['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>