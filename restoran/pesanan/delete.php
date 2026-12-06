<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pesanan_helper.php';
require_permission('pesanan.delete');

if (is_post()) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p) {
            if ($p['status'] !== 'dibatalkan') {
                kembalikan_stok($pdo, $id);
            }
            if (in_array($p['status'], ['baru', 'diproses', 'siap'], true)) {
                set_status_meja($pdo, (int) $p['meja_id'], 'tersedia');
            }
            $pdo->prepare('DELETE FROM pesanan WHERE id = ?')->execute([$id]); // item ikut terhapus (CASCADE)
        }
        $pdo->commit();
        flash('success', 'Pesanan berhasil dihapus.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('danger', 'Pesanan gagal dihapus.');
    }
}
redirect('pesanan/index.php');
