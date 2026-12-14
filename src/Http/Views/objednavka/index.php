<h1>Objednávky</h1>
<?php if ($orders === []): ?>
    <p>Zatím zde nejsou žádné objednávky.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead><tr><th scope="col">Číslo</th><th scope="col">Zákazník</th><th scope="col">E-mail zákazníka</th><th scope="col">Prodejce</th><th scope="col">E-mail prodejce</th><th scope="col">Stav</th><th scope="col">Vytvořeno</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><a href="/objednavka/<?= e($order['id']) ?>">#<?= e($order['id']) ?></a></td>
                        <td><?= e($order['user_name']) ?></td>
                        <td><?= e($order['customer_email']) ?></td>
                        <td><?= e($order['company_name']) ?></td>
                        <td><?= e($order['seller_emails'] ?: 'Neuveden') ?></td>
                        <td><?= e($statuses[$order['status']] ?? $order['status']) ?></td>
                        <td><?= e($order['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>