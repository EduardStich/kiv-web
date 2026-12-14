<h1>Správa prodejců</h1>
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
    <thead><tr><th>ID</th><th>Název</th><th>Majitelé</th><th>Stav</th><th>Akce</th></tr></thead>
    <tbody>
        <?php foreach ($companies as $company): ?>
            <tr>
                <td><?= e($company['id']) ?></td>
                <td><a href="/prodejce/<?= e($company['id']) ?>"><?= e($company['company_name']) ?></a></td>
                <td><?= e($company['owners'] ?: 'Neuveden') ?></td>
                <td><?= (bool) $company['active'] ? 'Aktivní' : 'Čeká na schválení' ?></td>
                <td>
                    <form action="/administrace/stavProdejce" method="post">
                        <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                        <button type="submit"><?= (bool) $company['active'] ? 'Deaktivovat' : 'Schválit' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>