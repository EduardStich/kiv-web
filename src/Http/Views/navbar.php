<nav class="navbar navbar-expand-md navbar-light site-navigation" aria-label="Hlavní navigace">
    <button class="navbar-toggler" id="site-navigation-toggle" type="button" aria-controls="site-navigation-menu" aria-expanded="false" aria-label="Přepnout navigaci">
        <span class="navbar-toggler-icon" aria-hidden="true"></span>
    </button>
    <div class="collapse navbar-collapse" id="site-navigation-menu">
        <ul class="navbar-nav flex-column flex-md-row flex-wrap justify-content-md-end gap-1">
            <?php foreach ($links as $path => $label): ?>
                <li class="nav-item"><a class="nav-link py-1 px-2" href="<?= e($path) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
            <?php if (!empty($_SESSION['user'])): ?>
                <li class="nav-item"><a class="nav-link py-1 px-2" href="/uzivatel/odhlaseniUzivatele">Odhlásit se</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>