<?php
/**
 * Script Seeder Otomatis (Bisa dijalankan lewat browser: /setup_seed.php atau CLI: php setup_seed.php)
 * Mengisi data master referensi, akun pengguna (password: password123), dan contoh data operasional.
 * Aman dijalankan berulang kali (idempoten).
 */

require_once __DIR__ . '/config/database.php';

$pdo = db();
$sqlPath = __DIR__ . '/database/seed.sql';

if (!file_exists($sqlPath)) {
    die('File database/seed.sql tidak ditemukan.');
}

// Pastikan password hash valid untuk 'password123'
$hash = password_hash('password123', PASSWORD_BCRYPT);

try {
    $sql = file_get_contents($sqlPath);
    // Ganti hash placeholder Laravel ('password') dengan hash 'password123' yang baru digenerate
    $sql = str_replace('$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', $hash, $sql);

    // Eksekusi statement satu per satu (bersihkan komentar dulu sebelum pengecekan)
    $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)));
    foreach ($statements as $stmt) {
        $lines = array_filter(explode("\n", $stmt), fn($l) => strpos(trim($l), '--') !== 0);
        $clean = trim(implode("\n", $lines));
        if ($clean === '' || strtoupper($clean) === 'START TRANSACTION' || strtoupper($clean) === 'COMMIT') {
            continue;
        }
        $pdo->exec($clean);
    }

    // Jika sebelumnya sudah memakai admin_ksp, ubah otomatis menjadi admin
    $pdo->exec("UPDATE pengguna SET username = 'admin' WHERE username = 'admin_ksp'");

    // Pastikan password semua user demo diset ke password123
    $upd = $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE username IN (?, ?, ?, ?, ?)');
    $upd->execute([$hash, 'admin', 'kasir_rina', 'analis_dedi', 'manajer_hendra', 'payroll_sari']);

    if (PHP_SAPI === 'cli') {
        echo "Seeder berhasil dijalankan! Semua akun demo menggunakan password: password123\n";
    } else {
        echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Setup Seeder Berhasil</title>"
            . "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'></head>"
            . "<body class='bg-light p-5'><div class='container' style='max-width:640px'>"
            . "<div class='card border-0 shadow-sm p-4'>"
            . "<h4 class='fw-bold text-success mb-2'>Seeder Database Berhasil!</h4>"
            . "<p class='small text-muted'>Data master referensi, akun petugas, dan data contoh awal telah masuk ke database <code>koperasi_db</code>.</p>"
            . "<table class='table table-sm small mb-3'><thead><tr><th>Username</th><th>Password</th><th>Peran</th></tr></thead><tbody>"
            . "<tr><td><code>admin</code></td><td><code>password123</code></td><td>Admin</td></tr>"
            . "<tr><td><code>kasir_rina</code></td><td><code>password123</code></td><td>Kasir</td></tr>"
            . "<tr><td><code>analis_dedi</code></td><td><code>password123</code></td><td>Analis</td></tr>"
            . "<tr><td><code>manajer_hendra</code></td><td><code>password123</code></td><td>Manajer</td></tr>"
            . "<tr><td><code>payroll_sari</code></td><td><code>password123</code></td><td>Petugas Penggajian</td></tr>"
            . "</tbody></table>"
            . "<a href='index.php' class='btn btn-primary btn-sm'>Lanjut ke Halaman Login</a>"
            . "</div></div></body></html>";
    }
} catch (Throwable $e) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error seeder: ' . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    echo '<pre>Error seeder: ' . htmlspecialchars($e->getMessage()) . '</pre>';
}
