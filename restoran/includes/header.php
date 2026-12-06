<?php
// Layout atas: sidebar dinamis berdasarkan permission (RBAC)
$user = current_user();
$flash = get_flash();
function nav_item(string $href, string $label, string $permission): void
{
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    if (!can($permission)) {
        return;
    }
    $dir = dirname($href);
    $active = ($dir === '.') ? (basename($scriptPath) === $href && dirname($scriptPath) === BASE_URL)
                             : (strpos($scriptPath, '/' . $dir . '/') !== false);
    echo '<a class="' . ($active ? 'active' : '') . '" href="' . e(url($href)) . '">' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Restoran') ?> | Sistem Informasi Restoran</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">Warung Nusantara<small>Sistem Informasi Restoran</small></div>
        <nav>
            <?php
            nav_item('dashboard.php', 'Dashboard', 'dashboard.view');
            nav_item('pesanan/index.php', 'Pesanan', 'pesanan.view');
            nav_item('menu/index.php', 'Menu', 'menu.view');
            nav_item('meja/index.php', 'Meja', 'meja.view');
            nav_item('laporan/index.php', 'Laporan', 'laporan.view');
            nav_item('pengguna/index.php', 'Pengguna', 'pengguna.view');
            nav_item('rbac/index.php', 'Kelola RBAC', 'rbac.manage');
            ?>
        </nav>
        <div class="userbox">
            <strong><?= e($user['nama']) ?></strong>
            <span class="badge role-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-light btn-block" type="submit">Keluar</button>
            </form>
        </div>
    </aside>
    <main class="content">
        <h1><?= e($pageTitle ?? '') ?></h1>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
