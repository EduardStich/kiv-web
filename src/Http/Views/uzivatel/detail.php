<h1>Profil: <?= e($profile['user_name']) ?></h1>
<h2>Oprávnění</h2>
<ul>
    <li>Základní uživatelská oprávnění</li>
    <?php foreach ($profileRoles as $role): ?>
        <?php $roleLabel = match ($role['role_name']) {
            'ADMIN_ADMIN' => 'Superadministrátor',
            'ADMIN' => 'Administrátor',
            'BLOCKED' => 'Zablokovaný účet',
            'DELETED' => 'Zrušený účet',
            default => $role['role_name'],
        }; ?>
        <li><?= e($roleLabel) ?></li>
    <?php endforeach; ?>
    <?php foreach ($profileCompanies as $company): ?>
        <li>Prodejce: <?= e($company['company_name']) ?></li>
    <?php endforeach; ?>
</ul>
<?php if ($showPrivate): ?>
    <dl>
        <dt>E-mail</dt>
        <dd><?= e($profile['email']) ?></dd>
        <dt>Telefon</dt>
        <dd><?= e($profile['phone'] ?: 'Neuveden') ?></dd>
    </dl>
<?php endif; ?>
<?php if ($canEdit): ?>
    <h2>Upravit profil</h2>
    <form action="/uzivatel/jmenoUzivatele" method="post">
        <label for="user-name">Uživatelské jméno</label>
        <input id="user-name" name="user_name" value="<?= e($profile['user_name']) ?>" maxlength="100" required>
        <button type="submit" class="mt-2">Uložit jméno</button>
    </form>
    <form action="/uzivatel/emailUzivatele" method="post">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="<?= e($profile['email']) ?>" maxlength="254" required>
        <button type="submit" class="mt-2">Uložit e-mail</button>
    </form>
    <form action="/uzivatel/telefonUzivatele" method="post">
        <label for="phone">Telefon</label>
        <input id="phone" name="phone" type="tel" value="<?= e($profile['phone']) ?>" maxlength="20">
        <button type="submit" class="mt-2">Uložit telefon</button>
    </form>
    <form action="/uzivatel/hesloUzivatele" method="post">
        <label for="password-old">Současné heslo</label>
        <input id="password-old" name="password_old" type="password" required>
        <label for="password-new">Nové heslo</label>
        <input id="password-new" name="password" type="password" minlength="8" maxlength="255" required>
        <button type="submit" class="mt-2">Změnit heslo</button>
    </form>
    <form action="/uzivatel/smazatUzivatele" method="post">
        <label for="delete-password">Heslo pro zrušení účtu</label>
        <input id="delete-password" name="password" type="password" required>
        <button type="submit" class="mt-2">Zrušit účet</button>
    </form>
<?php endif; ?>