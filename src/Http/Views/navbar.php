<nav aria-label="Hlavní navigace" class="navbar p-0">
    <ul class="navbar-nav flex-row flex-wrap gap-2">
        <?php foreach ($links as $path => $label): ?>
            <li class="nav-item"><a class="nav-link px-2 py-1" href="<?= e($path) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <?php if (!empty($_SESSION['user'])): ?>
            <li class="nav-item">
                <form action="/uzivatel/odhlaseniUzivatele" method="post" class="m-0">
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Odhlásit se</button>
                </form>
            </li>
        <?php endif; ?>
    </ul>
</nav>