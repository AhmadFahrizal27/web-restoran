<?php
// Konfigurasi koneksi database & URL dasar aplikasi.
// Sesuaikan dengan lingkungan XAMPP/Laragon Anda.
define('DB_HOST', 'localhost');
define('DB_NAME', 'restoran_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Nama folder aplikasi di htdocs (tanpa slash di akhir). Contoh: http://localhost/restoran
define('BASE_URL', '/restoran');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL aktif dan database sudah diimport.');
        }
    }
    return $pdo;
}
