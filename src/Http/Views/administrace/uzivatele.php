<h1>Správa uživatelů</h1>
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
    <thead><tr><th>ID</th><th>Uživatel</th><th>E-mail</th><th>Role</th><th>Stav</th><th>Upravit</th></tr></thead>
    <tbody>
        <?php foreach ($users as $user): ?>
            <?php
            $userRoleIds = array_map('intval', array_filter(explode(',', (string) $user['role_ids']), 'strlen'));
            $addableRoles = array_filter($roles, static fn(array $role): bool => !in_array((int) $role['id'], $userRoleIds, true) && ($canManageAdminRoles || !in_array($role['role_name'], ['ADMIN', 'ADMIN_ADMIN'], true)));
            $removableRoles = array_filter($roles, static fn(array $role): bool => in_array((int) $role['id'], $userRoleIds, true) && ($canManageAdminRoles || !in_array($role['role_name'], ['ADMIN', 'ADMIN_ADMIN'], true)));
            ?>
            <tr>
                <td><?= e($user['id']) ?></td>
                <td><a href="/uzivatel/<?= e($user['id']) ?>"><?= e($user['user_name']) ?></a></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['roles'] ?: 'Bez role') ?></td>
                <td><?= (bool) $user['active'] ? 'Aktivní' : 'Neaktivní' ?></td>
                <td>
                    <form action="/administrace/stavUzivatele" method="post">
                        <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                        <button type="submit"><?= (bool) $user['active'] ? 'Deaktivovat' : 'Aktivovat' ?></button>
                    </form>
                    <?php if ($addableRoles !== []): ?>
                        <form action="/administrace/pridaniRole" method="post">
                            <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                            <label for="add-role-<?= e($user['id']) ?>">Přidat roli</label>
                            <select id="add-role-<?= e($user['id']) ?>" name="role_id" required>
                                <option value="" selected disabled>Vyberte roli</option>
                                <?php foreach ($addableRoles as $role): ?>
                                    <option value="<?= e($role['id']) ?>"><?= e($role['role_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Přidat</button>
                        </form>
                    <?php else: ?>
                        <p>Žádné další role k přidání.</p>
                    <?php endif; ?>
                    <?php if ($removableRoles !== []): ?>
                        <form action="/administrace/odebraniRole" method="post">
                            <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                            <label for="remove-role-<?= e($user['id']) ?>">Odebrat roli</label>
                            <select id="remove-role-<?= e($user['id']) ?>" name="role_id" required>
                                <option value="" selected disabled>Vyberte roli</option>
                                <?php foreach ($removableRoles as $role): ?>
                                    <option value="<?= e($role['id']) ?>"><?= e($role['role_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Odebrat</button>
                        </form>
                    <?php else: ?>
                        <p>Žádné odebratelné role.</p>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>