<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('pengguna.delete');

if (is_post()) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === current_user()['id']) {
        flash('danger', 'Anda tidak dapat menghapus akun sendiri.');
    } else {
        try {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('success', 'Pengguna berhasil dihapus.');
        } catch (PDOException $e) {
            flash('danger', 'Pengguna tidak dapat dihapus karena memiliki riwayat pesanan. Nonaktifkan saja lewat Edit.');
        }
    }
}
redirect('pengguna/index.php');
