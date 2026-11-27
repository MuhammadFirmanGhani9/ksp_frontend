<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO) - KSP Digital
 * Sesuaikan kredensial di bawah jika konfigurasi Laragon/XAMPP berbeda.
 */

define('DB_HOST', getenv('KSP_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('KSP_DB_PORT') ?: '3306');
define('DB_NAME', getenv('KSP_DB_NAME') ?: 'koperasi_db');
define('DB_USER', getenv('KSP_DB_USER') ?: 'root');
define('DB_PASS', getenv('KSP_DB_PASS') !== false ? getenv('KSP_DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Koneksi Database Gagal</title>"
            . "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'></head>"
            . "<body class='bg-light d-flex align-items-center justify-content-center min-vh-100'>"
            . "<div class='card shadow-sm border-0 p-4' style='max-width:560px'>"
            . "<h5 class='text-danger fw-bold mb-2'>Koneksi ke Database <code>" . htmlspecialchars(DB_NAME) . "</code> Gagal</h5>"
            . "<p class='small text-muted mb-3'>Pastikan layanan MySQL/MariaDB (Laragon/XAMPP) sudah berjalan, database <code>koperasi_db</code> sudah dibuat, dan file <code>database/koperasi_db.sql</code> serta <code>database/seed.sql</code> sudah di-import.</p>"
            . "<div class='alert alert-danger small mb-3'><code>{$msg}</code></div>"
            . "<p class='small mb-0 text-muted'>Konfigurasi saat ini: Host <code>" . DB_HOST . ":" . DB_PORT . "</code> | User <code>" . DB_USER . "</code> | File: <code>config/database.php</code></p>"
            . "</div></body></html>";
        exit;
    }
}
