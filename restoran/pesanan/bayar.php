<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('pesanan.bayar');

if (!is_post()) { redirect('pesanan/index.php'); }
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$metode = $_POST['metode'] ?? '';
if (!in_array($metode, ['tunai', 'qris', 'kartu'], true)) {
    flash('danger', 'Metode pembayaran tidak valid.');
    redirect('pesanan/detail.php?id=' . $id);
}

$stmt = db()->prepare(
    "UPDATE pesanan SET status_bayar = 'lunas', metode_bayar = ?
     WHERE id = ? AND status_bayar = 'belum' AND status <> 'dibatalkan'"
);
$stmt->execute([$metode, $id]);
flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Pembayaran berhasil dicatat.' : 'Pembayaran tidak dapat diproses.');
redirect('pesanan/detail.php?id=' . $id);
