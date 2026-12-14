<h1>Správa prodejců</h1>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th scope="col">ID</th><th scope="col">Název</th><th scope="col">Prodejci</th><th scope="col">Stav</th><th scope="col">Akce</th></tr></thead>
        <tbody>
            <?php foreach ($companies as $company): ?>
                <tr>
                    <td><?= e($company['id']) ?></td>
                    <td><a href="/prodejce/<?= e($company['id']) ?>"><?= e($company['company_name']) ?></a></td>
                    <td><?= e($company['sellers'] ?: 'Žádný prodejce') ?></td>
                    <td><?= (bool) $company['active'] ? 'Aktivní' : 'Neaktivní' ?></td>
                    <td>
                        <form action="/administrace/stavProdejce" method="post">
                            <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                            <button type="submit"><?= (bool) $company['active'] ? 'Deaktivovat' : 'Aktivovat' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>