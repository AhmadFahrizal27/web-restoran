<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pesanan_helper.php';
require_permission('pesanan.status');

if (!is_post()) { redirect('pesanan/index.php'); }
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$allowed = [
    'baru'     => ['diproses', 'dibatalkan'],
    'diproses' => ['siap', 'dibatalkan'],
    'siap'     => ['selesai'],
];

$pdo = db();
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) { throw new RuntimeException('Pesanan tidak ditemukan.'); }
    if (!in_array($aksi, $allowed[$p['status']] ?? [], true)) {
        throw new RuntimeException('Perubahan status tidak diperbolehkan dari "' . $p['status'] . '" ke "' . $aksi . '".');
    }

    $pdo->prepare('UPDATE pesanan SET status = ? WHERE id = ?')->execute([$aksi, $id]);
    if ($aksi === 'dibatalkan') {
        kembalikan_stok($pdo, $id);
        set_status_meja($pdo, (int) $p['meja_id'], 'tersedia');
    } elseif ($aksi === 'selesai') {
        set_status_meja($pdo, (int) $p['meja_id'], 'tersedia');
    }
    $pdo->commit();
    flash('success', 'Status pesanan diubah menjadi "' . $aksi . '".');
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    flash('danger', $ex->getMessage());
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', 'Gagal mengubah status pesanan.');
}
redirect('pesanan/detail.php?id=' . $id);
