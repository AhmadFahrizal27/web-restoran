<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('menu.delete');

if (is_post()) {
    csrf_check();
    try {
        db()->prepare('DELETE FROM menu WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('success', 'Menu berhasil dihapus.');
    } catch (PDOException $e) {
        flash('danger', 'Menu tidak dapat dihapus karena sudah dipakai pada pesanan. Nonaktifkan saja lewat Edit.');
    }
}
redirect('menu/index.php');
