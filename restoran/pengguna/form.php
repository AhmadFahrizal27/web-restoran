<?php
require_once __DIR__ . '/../includes/auth.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
require_permission($id ? 'pengguna.update' : 'pengguna.create');
$roles = db()->query('SELECT id, nama FROM roles ORDER BY id')->fetchAll();

$data = ['nama_lengkap' => '', 'username' => '', 'role_id' => $roles[0]['id'] ?? 1, 'aktif' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT id, nama_lengkap, username, role_id, aktif FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('pengguna/index.php'); }
}
$isSelf = $id === current_user()['id'];

$errors = [];
if (is_post()) {
    csrf_check();
    $password = $_POST['password'] ?? '';
    $data = [
        'nama_lengkap' => trim($_POST['nama_lengkap'] ?? ''),
        'username'     => trim($_POST['username'] ?? ''),
        'role_id'      => (int) ($_POST['role_id'] ?? 0),
        'aktif'        => isset($_POST['aktif']) ? 1 : 0,
    ];
    if ($isSelf) { // cegah admin mengunci dirinya sendiri
        $data['role_id'] = current_user()['role_id'];
        $data['aktif'] = 1;
    }
    if ($data['nama_lengkap'] === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $data['username'])) $errors[] = 'Username 3-30 karakter (huruf, angka, titik, underscore).';
    if (!in_array($data['role_id'], array_map('intval', array_column($roles, 'id')), true)) $errors[] = 'Role tidak valid.';
    if (!$id && strlen($password) < 6) $errors[] = 'Password wajib diisi minimal 6 karakter.';
    if ($id && $password !== '' && strlen($password) < 6) $errors[] = 'Password baru minimal 6 karakter.';

    if (!$errors) {
        try {
            if ($id) {
                if ($password !== '') {
                    db()->prepare('UPDATE users SET nama_lengkap=?, username=?, role_id=?, aktif=?, password=? WHERE id=?')
                        ->execute([$data['nama_lengkap'], $data['username'], $data['role_id'], $data['aktif'], password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    db()->prepare('UPDATE users SET nama_lengkap=?, username=?, role_id=?, aktif=? WHERE id=?')
                        ->execute([$data['nama_lengkap'], $data['username'], $data['role_id'], $data['aktif'], $id]);
                }
                flash('success', 'Pengguna berhasil diperbarui.');
            } else {
                db()->prepare('INSERT INTO users (nama_lengkap, username, password, role_id, aktif) VALUES (?,?,?,?,?)')
                    ->execute([$data['nama_lengkap'], $data['username'], password_hash($password, PASSWORD_DEFAULT), $data['role_id'], $data['aktif']]);
                flash('success', 'Pengguna berhasil ditambahkan.');
            }
            redirect('pengguna/index.php');
        } catch (PDOException $e) {
            $errors[] = 'Username sudah digunakan.';
        }
    }
}

$pageTitle = $id ? 'Edit Pengguna' : 'Tambah Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php if ($errors): ?><ul class="error-list"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grid">
            <label>Nama Lengkap<input type="text" name="nama_lengkap" required value="<?= e($data['nama_lengkap']) ?>"></label>
            <label>Username<input type="text" name="username" required value="<?= e($data['username']) ?>"></label>
            <label>Password <?= $id ? '<small class="muted">(kosongkan jika tidak diubah)</small>' : '' ?>
                <input type="password" name="password" <?= $id ? '' : 'required' ?> minlength="6"></label>
            <label>Role
                <select name="role_id" <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (int) $data['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label class="checkbox"><input type="checkbox" name="aktif" <?= $data['aktif'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Akun aktif</label>
        <?php if ($isSelf): ?><p class="muted">Role dan status akun Anda sendiri tidak dapat diubah.</p><?php endif; ?>
        <button class="btn" type="submit">Simpan</button>
        <a class="btn btn-outline" href="index.php">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php';
