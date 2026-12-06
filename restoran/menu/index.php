<?php
require_once __DIR__ . '/../includes/auth.php';
require_permission('menu.view');

$q = trim($_GET['q'] ?? '');
$kat = $_GET['kategori'] ?? '';
$sql = 'SELECT * FROM menu WHERE 1=1';
$params = [];
if ($q !== '') { $sql .= ' AND nama LIKE ?'; $params[] = "%$q%"; }
if (in_array($kat, ['Makanan', 'Minuman', 'Dessert'], true)) { $sql .= ' AND kategori = ?'; $params[] = $kat; }
$sql .= ' ORDER BY kategori, nama';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Data Menu';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <form method="get">
        <input type="text" name="q" placeholder="Cari nama menu..." value="<?= e($q) ?>">
        <select name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (['Makanan', 'Minuman', 'Dessert'] as $k): ?>
                <option <?= $kat === $k ? 'selected' : '' ?>><?= e($k) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Filter</button>
    </form>
    <?php if (can('menu.create')): ?><a class="btn" href="form.php">+ Tambah Menu</a><?php endif; ?>
</div>
<div class="card table-wrap">
<table>
    <tr><th>#</th><th>Nama</th><th>Kategori</th><th class="num">Harga</th><th class="num">Stok</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $i => $m): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><strong><?= e($m['nama']) ?></strong><br><small class="muted"><?= e($m['deskripsi']) ?></small></td>
        <td><?= e($m['kategori']) ?></td>
        <td class="num"><?= e(rupiah($m['harga'])) ?></td>
        <td class="num"><?= (int) $m['stok'] ?></td>
        <td><span class="badge <?= $m['tersedia'] ? 'ok' : 'off' ?>"><?= $m['tersedia'] ? 'Tersedia' : 'Habis' ?></span></td>
        <td class="actions">
            <?php if (can('menu.update')): ?><a class="btn btn-sm btn-outline" href="form.php?id=<?= (int) $m['id'] ?>">Edit</a><?php endif; ?>
            <?php if (can('menu.delete')): ?>
            <form method="post" action="delete.php" onsubmit="return confirm('Hapus menu ini?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">Data tidak ditemukan.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php';
