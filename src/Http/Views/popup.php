<?php if (!empty($_SESSION['popup'])): ?>
    <aside class="alert alert-info py-2" aria-label="Oznámení" role="status">
        <ul class="list-unstyled mb-0">
            <?php foreach ($_SESSION['popup'] as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php $_SESSION['popup'] = []; ?>
    </aside>
<?php endif; ?>