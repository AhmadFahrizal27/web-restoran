<?php
require_once __DIR__ . '/functions.php';

/* =========================================================
 *  AUTENTIKASI
 * ========================================================= */
function login_user(string $username, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT u.*, r.nama AS role_nama FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.username = ? AND u.aktif = 1 LIMIT 1'
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'nama'     => $user['nama_lengkap'],
            'username' => $user['username'],
            'role_id'  => (int) $user['role_id'],
            'role'     => $user['role_nama'],
        ];
        return true;
    }
    return false;
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('login.php');
    }
}

/* =========================================================
 *  RBAC (Role Based Access Control)
 *  Hak akses dibaca dari tabel role_permissions pada setiap
 *  request, sehingga perubahan dari menu "Kelola RBAC"
 *  langsung berlaku tanpa perlu login ulang.
 * ========================================================= */
function user_permissions(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $user = current_user();
    if (!$user) {
        return $cache = [];
    }
    $stmt = db()->prepare(
        'SELECT p.kode FROM role_permissions rp
         JOIN permissions p ON p.id = rp.permission_id
         WHERE rp.role_id = ?'
    );
    $stmt->execute([$user['role_id']]);
    return $cache = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/** Cek apakah user saat ini punya permission tertentu */
function can(string $permission): bool
{
    return in_array($permission, user_permissions(), true);
}

/** Wajib login + punya permission, jika tidak tampil halaman 403 */
function require_permission(string $permission): void
{
    require_login();
    if (!can($permission)) {
        http_response_code(403);
        $pageTitle = 'Akses Ditolak';
        require __DIR__ . '/header.php';
        echo '<div class="card center"><h2>403 - Akses Ditolak</h2>
              <p>Role <strong>' . e(current_user()['role']) . '</strong> tidak memiliki izin
              <code>' . e($permission) . '</code>.</p>
              <a class="btn" href="' . e(url('dashboard.php')) . '">Kembali ke Dashboard</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}
