<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('meja.view');

$rows = db()->query('SELECT * FROM meja ORDER BY nomor')->fetchAll();
$pageTitle = 'Data Meja';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="muted">Total <?= count($rows) ?> meja</span>
    <?php if (can('meja.create')): ?><a class="btn" href="form.php">+ Tambah Meja</a><?php endif; ?>
</div>
<div class="card table-wrap">
<table>
    <tr><th>#</th><th>Nomor</th><th class="num">Kapasitas</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $i => $m): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><strong><?= e($m['nomor']) ?></strong></td>
        <td class="num"><?= (int) $m['kapasitas'] ?> orang</td>
        <td><span class="badge <?= e($m['status']) ?>"><?= e($m['status']) ?></span></td>
        <td class="actions">
            <?php if (can('meja.update')): ?><a class="btn btn-sm btn-outline" href="form.php?id=<?= (int) $m['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('meja.delete')): ?>
            <form method="post" action="delete.php" onsubmit="return confirm('Hapus meja ini?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="muted">Belum ada meja.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php';
