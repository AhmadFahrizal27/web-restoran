<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('dashboard.view');

$pdo = db();
$stat = [
    'pesanan_hari_ini' => $pdo->query("SELECT COUNT(*) FROM pesanan WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'pendapatan_hari_ini' => $pdo->query("SELECT COALESCE(SUM(total),0) FROM pesanan WHERE DATE(created_at)=CURDATE() AND status_bayar='lunas'")->fetchColumn(),
    'antrean' => $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('baru','diproses')")->fetchColumn(),
    'meja_terisi' => $pdo->query("SELECT COUNT(*) FROM meja WHERE status<>'tersedia'")->fetchColumn(),
    'total_meja' => $pdo->query("SELECT COUNT(*) FROM meja")->fetchColumn(),
    'total_menu' => $pdo->query("SELECT COUNT(*) FROM menu WHERE tersedia=1")->fetchColumn(),
];
$terbaru = $pdo->query(
    "SELECT p.*, m.nomor FROM pesanan p JOIN meja m ON m.id=p.meja_id ORDER BY p.id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<p class="muted">Selamat datang, <strong><?= e(current_user()['nama']) ?></strong> (role: <?= e(current_user()['role']) ?>).</p>
<div class="stats">
    <div class="stat"><span>Pesanan hari ini</span><strong><?= (int) $stat['pesanan_hari_ini'] ?></strong></div>
    <div class="stat"><span>Pendapatan hari ini (lunas)</span><strong><?= e(rupiah($stat['pendapatan_hari_ini'])) ?></strong></div>
    <div class="stat"><span>Antrean dapur</span><strong><?= (int) $stat['antrean'] ?></strong></div>
    <div class="stat"><span>Meja terpakai</span><strong><?= (int) $stat['meja_terisi'] ?> / <?= (int) $stat['total_meja'] ?></strong></div>
    <div class="stat"><span>Menu aktif</span><strong><?= (int) $stat['total_menu'] ?></strong></div>
</div>
<?php if (can('pesanan.view')): ?>
<div class="card">
    <h2>Pesanan Terbaru</h2>
    <div class="table-wrap"><table>
        <tr><th>Kode</th><th>Meja</th><th>Status</th><th>Bayar</th><th class="num">Total</th></tr>
        <?php foreach ($terbaru as $p): ?>
        <tr>
            <td><a href="<?= e(url('pesanan/detail.php?id=' . $p['id'])) ?>"><?= e($p['kode']) ?></a></td>
            <td><?= e($p['nomor']) ?></td>
            <td><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td><span class="badge <?= e($p['status_bayar']) ?>"><?= e($p['status_bayar']) ?></span></td>
            <td class="num"><?= e(rupiah($p['total'])) ?></td>
        </tr>
        <?php endforeach; if (!$terbaru): ?><tr><td colspan="5" class="muted">Belum ada pesanan.</td></tr><?php endif; ?>
    </table></div>
</div>
<?php endif;
require __DIR__ . '/includes/footer.php';
