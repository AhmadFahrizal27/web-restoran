<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('meja.delete');

if (is_post()) {
    csrf_check();
    try {
        db()->prepare('DELETE FROM meja WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('success', 'Meja berhasil dihapus.');
    } catch (PDOException $e) {
        flash('danger', 'Meja tidak dapat dihapus karena memiliki riwayat pesanan.');
    }
}
redirect('meja/index.php');
