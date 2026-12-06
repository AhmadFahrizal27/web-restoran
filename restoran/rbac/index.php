<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('rbac.manage');

$pdo = db();
$roles = $pdo->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$roleId = (int) ($_GET['role'] ?? $_POST['role_id'] ?? $roles[0]['id']);
$role = null;
foreach ($roles as $r) { if ((int) $r['id'] === $roleId) $role = $r; }
if (!$role) { redirect('rbac/index.php'); }

$perms = $pdo->query('SELECT * FROM permissions ORDER BY modul, id')->fetchAll();

if (is_post()) {
    csrf_check();
    $checked = array_map('intval', $_POST['perm'] ?? []);
    $validIds = array_map('intval', array_column($perms, 'id'));
    $checked = array_values(array_intersect($checked, $validIds));

    // Proteksi: admin harus selalu memiliki izin kelola RBAC agar tidak terkunci
    if ($role['nama'] === 'admin') {
        $rbacId = (int) $pdo->query("SELECT id FROM permissions WHERE kode='rbac.manage'")->fetchColumn();
        if (!in_array($rbacId, $checked, true)) $checked[] = $rbacId;
    }

    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
    $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
    foreach ($checked as $pid) { $ins->execute([$roleId, $pid]); }
    $pdo->commit();

    flash('success', 'Hak akses role "' . $role['nama'] . '" berhasil disimpan.');
    redirect('rbac/index.php?role=' . $roleId);
}

$stmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
$stmt->execute([$roleId]);
$owned = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$grouped = [];
foreach ($perms as $p) { $grouped[$p['modul']][] = $p; }

$pageTitle = 'Kelola Hak Akses (RBAC)';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <form method="get">
        <select name="role" onchange="this.form.submit()">
            <?php foreach ($roles as $r): ?>
                <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $roleId ? 'selected' : '' ?>><?= e($r['nama']) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-outline" type="submit">Pilih</button></noscript>
    </form>
    <span class="muted"><?= e($role['deskripsi']) ?></span>
</div>
<form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="role_id" value="<?= $roleId ?>">
    <?php foreach ($grouped as $modul => $list): ?>
    <div class="rbac-module">
        <h3><?= e($modul) ?></h3>
        <div class="rbac-list">
            <?php foreach ($list as $p): ?>
            <label class="checkbox">
                <input type="checkbox" name="perm[]" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $owned, true) ? 'checked' : '' ?>>
                <span><code><?= e($p['kode']) ?></code><small><?= e($p['deskripsi']) ?></small></span>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <button class="btn" type="submit">Simpan Hak Akses</button>
    <?php if ($role['nama'] === 'admin'): ?><span class="muted"> Izin <code>rbac.manage</code> pada admin selalu dipertahankan.</span><?php endif; ?>
</form>
<?php require __DIR__ . '/../includes/footer.php';
