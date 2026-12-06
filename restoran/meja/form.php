<?php
require_once __DIR__ . '/../includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
require_permission($id ? 'meja.update' : 'meja.create');
$statusList = ['tersedia', 'terisi', 'dipesan'];

$data = ['nomor' => '', 'kapasitas' => 2, 'status' => 'tersedia'];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM meja WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) { flash('danger', 'Meja tidak ditemukan.'); redirect('meja/index.php'); }
}

$errors = [];
if (is_post()) {
    csrf_check();
    $data = [
        'nomor'     => strtoupper(trim($_POST['nomor'] ?? '')),
        'kapasitas' => $_POST['kapasitas'] ?? '',
        'status'    => $_POST['status'] ?? '',
    ];
    if ($data['nomor'] === '' || mb_strlen($data['nomor']) > 10) $errors[] = 'Nomor meja wajib diisi (maks. 10 karakter).';
    if (!ctype_digit((string) $data['kapasitas']) || (int) $data['kapasitas'] < 1) $errors[] = 'Kapasitas minimal 1 orang.';
    if (!in_array($data['status'], $statusList, true)) $errors[] = 'Status tidak valid.';

    if (!$errors) {
        try {
            if ($id) {
                db()->prepare('UPDATE meja SET nomor=?, kapasitas=?, status=? WHERE id=?')
                    ->execute([$data['nomor'], (int) $data['kapasitas'], $data['status'], $id]);
                flash('success', 'Meja berhasil diperbarui.');
            } else {
                db()->prepare('INSERT INTO meja (nomor, kapasitas, status) VALUES (?,?,?)')
                    ->execute([$data['nomor'], (int) $data['kapasitas'], $data['status']]);
                flash('success', 'Meja berhasil ditambahkan.');
            }
            redirect('meja/index.php');
        } catch (PDOException $e) {
            $errors[] = 'Nomor meja sudah digunakan.';
        }
    }
}

$pageTitle = $id ? 'Edit Meja' : 'Tambah Meja';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grid">
            <label>Nomor Meja<input type="text" name="nomor" required maxlength="10" value="<?= e($data['nomor']) ?>"></label>
            <label>Kapasitas (orang)<input type="number" name="kapasitas" min="1" required value="<?= e($data['kapasitas']) ?>"></label>
        </div>
        <label>Status
            <select name="status">
                <?php foreach ($statusList as $s): ?><option <?= $data['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="btn" type="submit">Simpan</button>
        <a class="btn btn-outline" href="index.php">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php';
