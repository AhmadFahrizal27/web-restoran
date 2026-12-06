<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('pesanan.view');

$status = $_GET['status'] ?? '';
$allStatus = ['baru', 'diproses', 'siap', 'selesai', 'dibatalkan'];
$sql = 'SELECT p.*, m.nomor, u.nama_lengkap AS pelayan FROM pesanan p
        JOIN meja m ON m.id = p.meja_id JOIN users u ON u.id = p.user_id';
$params = [];
if (in_array($status, $allStatus, true)) { $sql .= ' WHERE p.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY p.id DESC LIMIT 200';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Data Pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <form method="get">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach ($allStatus as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-outline" type="submit">Filter</button></noscript>
    </form>
    <?php if (can('pesanan.create')): ?><a class="btn" href="form.php">+ Pesanan Baru</a><?php endif; ?>
</div>
<div class="card table-wrap">
<table>
    <tr><th>Kode</th><th>Waktu</th><th>Meja</th><th>Pelanggan</th><th>Status</th><th>Bayar</th><th class="num">Total</th><th>Aksi</th></tr>
    <?php foreach ($rows as $p): ?>
    <tr>
        <td><strong><?= e($p['kode']) ?></strong></td>
        <td><?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></td>
        <td><?= e($p['nomor']) ?></td>
        <td><?= e($p['nama_pelanggan'] ?: '-') ?></td>
        <td><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
        <td><span class="badge <?= e($p['status_bayar']) ?>"><?= e($p['status_bayar']) ?></span></td>
        <td class="num"><?= e(rupiah($p['total'])) ?></td>
        <td class="actions">
            <a class="btn btn-sm btn-outline" href="detail.php?id=<?= (int) $p['id'] ?>">Detail</a>
            <?php if (can('pesanan.update') && $p['status'] === 'baru' && $p['status_bayar'] === 'belum'): ?>
                <a class="btn btn-sm btn-outline" href="form.php?id=<?= (int) $p['id'] ?>">Edit</a>
            <?php endif; ?>
            <?php if (can('pesanan.delete')): ?>
            <form method="post" action="delete.php" onsubmit="return confirm('Hapus pesanan ini beserta itemnya?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted">Belum ada pesanan.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php';
