<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('laporan.view');

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$valid = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
if (!$valid($dari)) $dari = date('Y-m-01');
if (!$valid($sampai)) $sampai = date('Y-m-d');

$pdo = db();
$harian = $pdo->prepare(
    "SELECT DATE(created_at) AS tgl, COUNT(*) AS jml, SUM(total) AS omzet
     FROM pesanan WHERE status_bayar='lunas' AND DATE(created_at) BETWEEN ? AND ?
     GROUP BY DATE(created_at) ORDER BY tgl DESC"
);
$harian->execute([$dari, $sampai]);
$harian = $harian->fetchAll();

$terlaris = $pdo->prepare(
    "SELECT m.nama, SUM(i.qty) AS terjual, SUM(i.subtotal) AS omzet
     FROM pesanan_item i JOIN pesanan p ON p.id=i.pesanan_id JOIN menu m ON m.id=i.menu_id
     WHERE p.status_bayar='lunas' AND DATE(p.created_at) BETWEEN ? AND ?
     GROUP BY m.id, m.nama ORDER BY terjual DESC LIMIT 5"
);
$terlaris->execute([$dari, $sampai]);
$terlaris = $terlaris->fetchAll();
$totalOmzet = array_sum(array_column($harian, 'omzet'));
$totalTrx = array_sum(array_column($harian, 'jml'));

$pageTitle = 'Laporan Penjualan';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar no-print">
    <form method="get">
        <input type="date" name="dari" value="<?= e($dari) ?>">
        <input type="date" name="sampai" value="<?= e($sampai) ?>">
        <button class="btn btn-outline" type="submit">Tampilkan</button>
    </form>
    <button class="btn btn-light" onclick="window.print()">Cetak</button>
</div>
<div class="stats">
    <div class="stat"><span>Total pendapatan (lunas)</span><strong><?= e(rupiah($totalOmzet)) ?></strong></div>
    <div class="stat"><span>Jumlah transaksi</span><strong><?= (int) $totalTrx ?></strong></div>
</div>
<div class="card table-wrap"><h2>Penjualan Harian</h2>
<table>
    <tr><th>Tanggal</th><th class="num">Transaksi</th><th class="num">Pendapatan</th></tr>
    <?php foreach ($harian as $h): ?>
    <tr><td><?= e(date('d/m/Y', strtotime($h['tgl']))) ?></td><td class="num"><?= (int) $h['jml'] ?></td><td class="num"><?= e(rupiah($h['omzet'])) ?></td></tr>
    <?php endforeach; if (!$harian): ?><tr><td colspan="3" class="muted">Tidak ada transaksi lunas pada periode ini.</td></tr><?php endif; ?>
</table></div>
<div class="card table-wrap"><h2>5 Menu Terlaris</h2>
<table>
    <tr><th>Menu</th><th class="num">Terjual</th><th class="num">Pendapatan</th></tr>
    <?php foreach ($terlaris as $t): ?>
    <tr><td><?= e($t['nama']) ?></td><td class="num"><?= (int) $t['terjual'] ?></td><td class="num"><?= e(rupiah($t['omzet'])) ?></td></tr>
    <?php endforeach; if (!$terlaris): ?><tr><td colspan="3" class="muted">Belum ada data.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/../includes/footer.php';
