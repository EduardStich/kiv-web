<h1>Správa uživatelů</h1>
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
    <thead><tr><th scope="col">ID</th><th scope="col">Uživatel</th><th scope="col">E-mail</th><th scope="col">Role</th><th scope="col">Správa rolí</th><th scope="col">Firmy</th><th scope="col">Upravit firmy</th></tr></thead>
    <tbody>
        <?php foreach ($users as $user): ?>
            <?php
            $userRoleIds = array_map('intval', array_filter(explode(',', (string) $user['role_ids']), 'strlen'));
            $userRoleNames = array_filter(array_map('trim', explode(',', (string) $user['roles'])));
            $targetIsSuperAdmin = in_array('ADMIN_ADMIN', $userRoleNames, true);
            /** Určí, zda smí aktuální administrátor měnit danou roli uživatele. */
            $canManageRole = static function (array $role) use ($canManageAdminRoles, $targetIsSuperAdmin, $userRoleNames): bool {
                if ($role['role_name'] === 'ADMIN_ADMIN') {
                    return false;
                }
                if (in_array($role['role_name'], ['ADMIN', 'DELETED'], true) && !$canManageAdminRoles) {
                    return false;
                }
                if (in_array($role['role_name'], ['BLOCKED', 'DELETED'], true) && $targetIsSuperAdmin) {
                    return false;
                }
                return !in_array($role['role_name'], ['BLOCKED', 'DELETED'], true)
                    || $canManageAdminRoles
                    || !in_array('ADMIN', $userRoleNames, true);
            };
            // Vyberou role, které lze uživateli přidat nebo odebrat.
            $addableRoles = array_filter($roles, static fn(array $role): bool => !in_array((int) $role['id'], $userRoleIds, true) && $canManageRole($role));
            $removableRoles = array_filter($roles, static fn(array $role): bool => in_array((int) $role['id'], $userRoleIds, true) && $canManageRole($role));
            $userId = (int) $user['id'];
            $assignedCompanies = $sellerCompaniesByUser[$userId] ?? [];
            $assignedCompanyIds = array_column($assignedCompanies, 'id');
            // Vybere firmy, ke kterým uživatel zatím není přiřazen.
            $availableCompanies = array_filter($companies, static fn(array $company): bool => !in_array((int) $company['id'], $assignedCompanyIds, true));
            ?>
            <tr>
                <td><?= e($user['id']) ?></td>
                <td><a href="/uzivatel/<?= e($user['id']) ?>"><?= e($user['user_name']) ?></a></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['roles'] ?: 'Běžný uživatel') ?></td>
                <td>
                    <div>
                        <?php if ($addableRoles !== []): ?>
                            <form action="/administrace/pridaniRole" method="post">
                                <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                <select id="add-role-<?= e($user['id']) ?>" name="role_id" aria-label="Přidat roli uživateli <?= e($user['user_name']) ?>" required>
                                    <option value="" selected disabled>Přidat roli</option>
                                    <?php foreach ($addableRoles as $role): ?>
                                        <option value="<?= e($role['id']) ?>"><?= e($role['role_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Přidat</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($removableRoles !== []): ?>
                            <form action="/administrace/odebraniRole" method="post">
                                <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                <select id="remove-role-<?= e($user['id']) ?>" name="role_id" aria-label="Odebrat roli uživateli <?= e($user['user_name']) ?>" required>
                                    <option value="" selected disabled>Odebrat roli</option>
                                    <?php foreach ($removableRoles as $role): ?>
                                        <option value="<?= e($role['id']) ?>"><?= e($role['role_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Odebrat</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if ($addableRoles === [] && $removableRoles === []): ?>
                        <span>Žádné spravovatelné role</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div>
                        <?php foreach ($assignedCompanies as $company): ?>
                            <form action="/administrace/odebraniProdejce" method="post">
                                <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                <input type="hidden" name="company_id" value="<?= e($company['id']) ?>">
                                <a href="/prodejce/<?= e($company['id']) ?>"><?= e($company['name']) ?></a>
                                <button type="submit">Odebrat</button>
                            </form>
                        <?php endforeach; ?>
                        <?php if ($assignedCompanies === []): ?>
                            <span>Žádná firma</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td>
                    <?php if ($availableCompanies !== []): ?>
                        <form action="/administrace/pridaniProdejce" method="post">
                            <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                            <select id="add-company-<?= e($user['id']) ?>" name="company_id" aria-label="Přidat uživatele <?= e($user['user_name']) ?> k firmě" required>
                                <option value="" selected disabled>Přidat k firmě</option>
                                <?php foreach ($availableCompanies as $company): ?>
                                    <option value="<?= e($company['id']) ?>"><?= e($company['company_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Přidat</button>
                        </form>
                    <?php else: ?>
                        <span>Všechny firmy jsou přiřazeny</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>