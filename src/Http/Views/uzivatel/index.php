<h1>Veřejní uživatelé</h1>
<?php if ($users === []): ?>
    <p>Zatím nejsou dostupné žádné veřejné profily.</p>
<?php else: ?>
    <ul class="list-group mb-3">
        <?php foreach ($users as $user): ?>
            <li class="list-group-item"><a href="/uzivatel/<?= e($user['id']) ?>"><?= e($user['user_name']) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<h2>Administrátoři</h2>
<?php if ($admins === []): ?>
    <p>Administrátoři zatím nejsou uvedeni.</p>
<?php else: ?>
    <ul class="list-group mb-3">
        <?php foreach ($admins as $admin): ?>
            <li class="list-group-item"><?= e($admin['role_definition'] === 'AA' ? 'Hlavní administrátor' : 'Administrátor') ?>:
                <a href="/uzivatel/<?= e($admin['id']) ?>"><?= e($admin['user_name']) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>