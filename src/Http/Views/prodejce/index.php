<h1>Prodejci</h1>
<?php if ($companies === []): ?>
    <p>Žádní prodejci zatím nejsou k dispozici.</p>
<?php else: ?>
    <ul class="list-group mb-3">
        <?php foreach ($companies as $company): ?>
            <li class="list-group-item">
                <a href="/prodejce/<?= e($company['id']) ?>"><?= e($company['company_name']) ?></a>
                <?php if (!(bool) $company['active']): ?>
                    <span>Neaktivní</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($canRegister): ?>
    <h2>Zaregistrovat prodejce</h2>
    <form action="/prodejce/pridatProdejce" method="post">
        <label class="form-label" for="company-name">Název prodejce</label>
        <input id="company-name" name="company_name" maxlength="100" required>
        <button class="btn btn-primary mt-2" type="submit">Zaregistrovat</button>
    </form>
<?php else: ?>
    <p><a href="/vstup/prihlaseni">Přihlaste se</a> pro registraci prodejce.</p>
<?php endif; ?>