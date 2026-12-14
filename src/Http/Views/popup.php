<?php if (!empty($_SESSION['popup'])): ?>
    <aside aria-label="Oznámení" class="alert alert-info" role="status">
        <ul class="mb-0">
            <?php foreach ($_SESSION['popup'] as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php $_SESSION['popup'] = []; ?>
    </aside>
<?php endif; ?>