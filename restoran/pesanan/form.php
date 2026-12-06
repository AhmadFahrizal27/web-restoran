<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pesanan_helper.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
require_permission($id ? 'pesanan.update' : 'pesanan.create');
$pdo = db();

$pesanan = ['meja_id' => 0, 'nama_pelanggan' => '', 'catatan' => ''];
$qty = []; // menu_id => qty
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = ?');
    $stmt->execute([$id]);
    $pesanan = $stmt->fetch();
    if (!$pesanan) { flash('danger', 'Pesanan tidak ditemukan.'); redirect('pesanan/index.php'); }
    if ($pesanan['status'] !== 'baru' || $pesanan['status_bayar'] !== 'belum') {
        flash('danger', 'Hanya pesanan berstatus "baru" dan belum dibayar yang dapat diubah.');
        redirect('pesanan/detail.php?id=' . $id);
    }
    $it = $pdo->prepare('SELECT menu_id, qty FROM pesanan_item WHERE pesanan_id = ?');
    $it->execute([$id]);
    foreach ($it->fetchAll() as $row) { $qty[$row['menu_id']] = (int) $row['qty']; }
}

$errors = [];
if (is_post()) {
    csrf_check();
    $mejaId = (int) ($_POST['meja_id'] ?? 0);
    $nama = trim($_POST['nama_pelanggan'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $qty = [];
    foreach (($_POST['qty'] ?? []) as $mid => $q) {
        if (ctype_digit((string) $q) && (int) $q > 0 && (int) $q <= 99) { $qty[(int) $mid] = (int) $q; }
    }
    $pesanan = ['meja_id' => $mejaId, 'nama_pelanggan' => $nama, 'catatan' => $catatan];

    $cekMeja = $pdo->prepare('SELECT * FROM meja WHERE id = ?');
    $cekMeja->execute([$mejaId]);
    $meja = $cekMeja->fetch();
    $mejaLama = $id ? (int) $pdo->query('SELECT meja_id FROM pesanan WHERE id=' . $id)->fetchColumn() : 0;

    if (!$meja) {
        $errors[] = 'Pilih meja terlebih dahulu.';
    } elseif ($meja['status'] !== 'tersedia' && $mejaId !== $mejaLama) {
        $errors[] = 'Meja ' . $meja['nomor'] . ' sedang tidak tersedia.';
    }
    if (mb_strlen($nama) > 100) $errors[] = 'Nama pelanggan maksimal 100 karakter.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id) {
                kembalikan_stok($pdo, $id);
                $pdo->prepare('DELETE FROM pesanan_item WHERE pesanan_id = ?')->execute([$id]);
                $total = simpan_item($pdo, $id, $qty);
                $pdo->prepare('UPDATE pesanan SET meja_id=?, nama_pelanggan=?, catatan=?, total=? WHERE id=?')
                    ->execute([$mejaId, $nama ?: null, $catatan ?: null, $total, $id]);
                if ($mejaLama !== $mejaId) {
                    set_status_meja($pdo, $mejaLama, 'tersedia');
                    set_status_meja($pdo, $mejaId, 'terisi');
                }
                $msg = 'Pesanan berhasil diperbarui.';
            } else {
                $pdo->prepare('INSERT INTO pesanan (kode, meja_id, user_id, nama_pelanggan, catatan, total) VALUES (?,?,?,?,?,0)')
                    ->execute([kode_pesanan($pdo), $mejaId, current_user()['id'], $nama ?: null, $catatan ?: null]);
                $id = (int) $pdo->lastInsertId();
                $total = simpan_item($pdo, $id, $qty);
                $pdo->prepare('UPDATE pesanan SET total=? WHERE id=?')->execute([$total, $id]);
                set_status_meja($pdo, $mejaId, 'terisi');
                $msg = 'Pesanan berhasil dibuat.';
            }
            $pdo->commit();
            flash('success', $msg);
            redirect('pesanan/detail.php?id=' . $id);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
            if (!isset($_POST['id']) || (int) $_POST['id'] === 0) { $id = 0; }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat menyimpan pesanan.';
            if (!isset($_POST['id']) || (int) $_POST['id'] === 0) { $id = 0; }
        }
    }
}

$mejaList = $pdo->prepare("SELECT * FROM meja WHERE status = 'tersedia' OR id = ? ORDER BY nomor");
$mejaList->execute([(int) $pesanan['meja_id']]);
$mejaList = $mejaList->fetchAll();
$keep = array_map('intval', array_keys($qty)) ?: [0]; // menu yang sudah ada di pesanan ini tetap tampil
$menuStmt = $pdo->prepare('SELECT * FROM menu WHERE (tersedia = 1 AND stok > 0) OR id IN (' . implode(',', $keep) . ') ORDER BY kategori, nama');
$menuStmt->execute();
$menus = $menuStmt->fetchAll();
$byKat = [];
foreach ($menus as $m) { $byKat[$m['kategori']][] = $m; }

$pageTitle = $id ? 'Edit Pesanan' : 'Pesanan Baru';
require __DIR__ . '/../includes/header.php';
?>
<form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="card">
        <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <div class="form-grid">
            <label>Meja
                <select name="meja_id" required>
                    <option value="">-- pilih meja --</option>
                    <?php foreach ($mejaList as $mj): ?>
                        <option value="<?= (int) $mj['id'] ?>" <?= (int) $pesanan['meja_id'] === (int) $mj['id'] ? 'selected' : '' ?>>
                            <?= e($mj['nomor']) ?> (<?= (int) $mj['kapasitas'] ?> orang)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nama Pelanggan (opsional)<input type="text" name="nama_pelanggan" maxlength="100" value="<?= e($pesanan['nama_pelanggan']) ?>"></label>
        </div>
        <label>Catatan<textarea name="catatan" rows="2" maxlength="255" placeholder="Contoh: tidak pedas"><?= e($pesanan['catatan']) ?></textarea></label>
    </div>

    <?php foreach ($byKat as $kategori => $list): ?>
    <div class="card">
        <h2><?= e($kategori) ?></h2>
        <div class="menu-pick">
            <?php foreach ($list as $m): ?>
            <div class="item">
                <div><strong><?= e($m['nama']) ?></strong>
                    <small><?= e(rupiah($m['harga'])) ?> &middot; stok <?= (int) $m['stok'] ?></small></div>
                <input type="number" name="qty[<?= (int) $m['id'] ?>]" min="0" max="99" value="<?= (int) ($qty[$m['id']] ?? 0) ?>" aria-label="Jumlah <?= e($m['nama']) ?>">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$byKat): ?><div class="alert alert-info">Belum ada menu yang tersedia.</div><?php endif; ?>

    <button class="btn" type="submit">Simpan Pesanan</button>
    <a class="btn btn-outline" href="index.php">Batal</a>
</form>
<?php require __DIR__ . '/../includes/footer.php';
