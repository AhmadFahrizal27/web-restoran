<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('pesanan.view');

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, m.nomor, u.nama_lengkap AS pelayan FROM pesanan p
     JOIN meja m ON m.id = p.meja_id JOIN users u ON u.id = p.user_id WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { flash('danger', 'Pesanan tidak ditemukan.'); redirect('pesanan/index.php'); }

$items = db()->prepare('SELECT i.*, m.nama FROM pesanan_item i JOIN menu m ON m.id = i.menu_id WHERE i.pesanan_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

// Alur status yang diperbolehkan
$next = [
    'baru'     => ['diproses' => 'Mulai Proses', 'dibatalkan' => 'Batalkan'],
    'diproses' => ['siap' => 'Tandai Siap', 'dibatalkan' => 'Batalkan'],
    'siap'     => ['selesai' => 'Selesaikan'],
    'selesai'  => [],
    'dibatalkan' => [],
];

$pageTitle = 'Detail Pesanan ' . $p['kode'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="detail-grid">
        <div><span>Kode</span><strong><?= e($p['kode']) ?></strong></div>
        <div><span>Meja</span><strong><?= e($p['nomor']) ?></strong></div>
        <div><span>Pelanggan</span><?= e($p['nama_pelanggan'] ?: '-') ?></div>
        <div><span>Dilayani oleh</span><?= e($p['pelayan']) ?></div>
        <div><span>Waktu</span><?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></div>
        <div><span>Status</span><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span></div>
        <div><span>Pembayaran</span><span class="badge <?= e($p['status_bayar']) ?>"><?= e($p['status_bayar']) ?></span>
            <?= $p['metode_bayar'] ? ' (' . e($p['metode_bayar']) . ')' : '' ?></div>
    </div>
    <?php if ($p['catatan']): ?><p><strong>Catatan:</strong> <?= e($p['catatan']) ?></p><?php endif; ?>

    <div class="table-wrap"><table>
        <tr><th>Menu</th><th class="num">Harga</th><th class="num">Qty</th><th class="num">Subtotal</th></tr>
        <?php foreach ($items as $it): ?>
        <tr><td><?= e($it['nama']) ?></td><td class="num"><?= e(rupiah($it['harga'])) ?></td>
            <td class="num"><?= (int) $it['qty'] ?></td><td class="num"><?= e(rupiah($it['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        <tr><th colspan="3" class="num">TOTAL</th><th class="num"><?= e(rupiah($p['total'])) ?></th></tr>
    </table></div>
</div>

<div class="card no-print">
    <div class="actions">
        <?php if (can('pesanan.status')): foreach ($next[$p['status']] as $aksi => $label): ?>
            <form method="post" action="status.php" onsubmit="return confirm('<?= e($label) ?> pesanan ini?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="<?= e($aksi) ?>">
                <button class="btn <?= $aksi === 'dibatalkan' ? 'btn-danger' : '' ?>" type="submit"><?= e($label) ?></button>
            </form>
        <?php endforeach; endif; ?>

        <?php if (can('pesanan.update') && $p['status'] === 'baru' && $p['status_bayar'] === 'belum'): ?>
            <a class="btn btn-outline" href="form.php?id=<?= $id ?>">Edit Pesanan</a>
        <?php endif; ?>
        <button class="btn btn-light" type="button" onclick="window.print()">Cetak Struk</button>
        <a class="btn btn-outline" href="index.php">Kembali</a>
    </div>

    <?php if (can('pesanan.bayar') && $p['status_bayar'] === 'belum' && $p['status'] !== 'dibatalkan'): ?>
    <hr>
    <form method="post" action="bayar.php" class="actions" style="align-items:end">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <label style="margin:0">Metode Pembayaran
            <select name="metode">
                <option value="tunai">Tunai</option><option value="qris">QRIS</option><option value="kartu">Kartu</option>
            </select>
        </label>
        <button class="btn btn-success" type="submit">Terima Pembayaran <?= e(rupiah($p['total'])) ?></button>
    </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php';
