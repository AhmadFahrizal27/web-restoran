<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('pengguna.view');

$rows = db()->query(
    'SELECT u.*, r.nama AS role_nama FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id'
)->fetchAll();
$me = current_user()['id'];

$pageTitle = 'Data Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="muted">Total <?= count($rows) ?> pengguna</span>
    <?php if (can('pengguna.create')): ?><a class="btn" href="form.php">+ Tambah Pengguna</a><?php endif; ?>
</div>
<div class="card table-wrap">
<table>
    <tr><th>#</th><th>Nama Lengkap</th><th>Username</th><th>Role</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $i => $u): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($u['nama_lengkap']) ?><?= (int) $u['id'] === $me ? ' <small class="muted">(Anda)</small>' : '' ?></td>
        <td><code><?= e($u['username']) ?></code></td>
        <td><span class="badge"><?= e($u['role_nama']) ?></span></td>
        <td><span class="badge <?= $u['aktif'] ? 'ok' : 'off' ?>"><?= $u['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td class="actions">
            <?php if (can('pengguna.update')): ?><a class="btn btn-sm btn-outline" href="form.php?id=<?= (int) $u['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('pengguna.delete') && (int) $u['id'] !== $me): ?>
            <form method="post" action="delete.php" onsubmit="return confirm('Hapus pengguna ini?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php';
