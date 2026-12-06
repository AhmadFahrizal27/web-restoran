<?php
require_once __DIR__ . '/../includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
require_permission($id ? 'menu.update' : 'menu.create');

$data = ['nama' => '', 'kategori' => 'Makanan', 'harga' => '', 'stok' => 0, 'deskripsi' => '', 'tersedia' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM menu WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) { flash('danger', 'Menu tidak ditemukan.'); redirect('menu/index.php'); }
}

$errors = [];
if (is_post()) {
    csrf_check();
    $data = [
        'nama'      => trim($_POST['nama'] ?? ''),
        'kategori'  => $_POST['kategori'] ?? '',
        'harga'     => $_POST['harga'] ?? '',
        'stok'      => $_POST['stok'] ?? '',
        'deskripsi' => trim($_POST['deskripsi'] ?? ''),
        'tersedia'  => isset($_POST['tersedia']) ? 1 : 0,
    ];
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) $errors[] = 'Nama menu wajib diisi (maks. 100 karakter).';
    if (!in_array($data['kategori'], ['Makanan', 'Minuman', 'Dessert'], true)) $errors[] = 'Kategori tidak valid.';
    if (!ctype_digit((string) $data['harga']) || (int) $data['harga'] <= 0) $errors[] = 'Harga harus berupa angka lebih dari 0.';
    if (!ctype_digit((string) $data['stok'])) $errors[] = 'Stok harus berupa angka 0 atau lebih.';

    if (!$errors) {
        $vals = [$data['nama'], $data['kategori'], (int) $data['harga'], (int) $data['stok'], $data['deskripsi'], $data['tersedia']];
        if ($id) {
            $vals[] = $id;
            db()->prepare('UPDATE menu SET nama=?, kategori=?, harga=?, stok=?, deskripsi=?, tersedia=? WHERE id=?')->execute($vals);
            flash('success', 'Menu berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO menu (nama, kategori, harga, stok, deskripsi, tersedia) VALUES (?,?,?,?,?,?)')->execute($vals);
            flash('success', 'Menu berhasil ditambahkan.');
        }
        redirect('menu/index.php');
    }
}

$pageTitle = $id ? 'Edit Menu' : 'Tambah Menu';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grid">
            <label>Nama Menu<input type="text" name="nama" required maxlength="100" value="<?= e($data['nama']) ?>"></label>
            <label>Kategori
                <select name="kategori">
                    <?php foreach (['Makanan', 'Minuman', 'Dessert'] as $k): ?>
                        <option <?= $data['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Harga (Rp)<input type="number" name="harga" min="1" required value="<?= e($data['harga']) ?>"></label>
            <label>Stok<input type="number" name="stok" min="0" required value="<?= e($data['stok']) ?>"></label>
        </div>
        <label>Deskripsi<textarea name="deskripsi" rows="3" maxlength="255"><?= e($data['deskripsi']) ?></textarea></label>
        <label class="checkbox"><input type="checkbox" name="tersedia" <?= $data['tersedia'] ? 'checked' : '' ?>> Tersedia untuk dipesan</label>
        <button class="btn" type="submit">Simpan</button>
        <a class="btn btn-outline" href="index.php">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php';
