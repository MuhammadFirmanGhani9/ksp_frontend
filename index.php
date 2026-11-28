<?php
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect_to(is_super_admin() ? 'admin.php' : 'dashboard.php');
}

$error = null;
$usernameInput = trim((string)($_GET['username'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($usernameInput === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT p.id_pengguna, p.nama_lengkap, p.username, p.password_hash, p.aktif, r.nama_peran
             FROM pengguna p
             JOIN peran r ON r.id_peran = p.id_peran
             WHERE p.username = ?
             LIMIT 1'
        );
        $stmt->execute([$usernameInput]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Username tidak ditemukan. Belum punya akun? Silakan daftar terlebih dahulu.';
        } elseif ((int)$user['aktif'] !== 1) {
            $error = 'Akun Anda sedang dinonaktifkan. Hubungi Admin.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $error = 'Password yang Anda masukkan salah.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id_pengguna'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['nama_peran'];
            $_SESSION['real_role'] = $user['nama_peran'];
            set_flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . ' (' . $user['nama_peran'] . ').');
            redirect_to(is_super_admin() ? 'admin.php' : 'dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - KSP Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-card">
    <div class="text-center mb-3">
        <div class="auth-brand-icon">
            <i class="bi bi-bank2"></i>
        </div>
        <h4 class="fw-bold mb-1">KSP Digital</h4>
        <p class="text-muted small mb-0">Sistem Informasi Koperasi Simpan Pinjam</p>
    </div>

    <div class="auth-tabs">
        <a href="index.php" class="active"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
        <a href="register.php"><i class="bi bi-person-plus me-1"></i> Daftar Akun</a>
    </div>

    <?php render_flash(); ?>
    <?php if ($error): ?>
        <div class="alert alert-danger small py-2 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form action="index.php" method="POST" autocomplete="on">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control" value="<?= e($usernameInput) ?>" placeholder="Masukkan username" required autofocus>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                <button type="button" class="btn btn-toggle-pass" onclick="togglePassword('password', this)" aria-label="Tampilkan password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn-ksp-primary w-100">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
        </button>
    </form>

    <div class="auth-footer-note text-center">
        Belum punya akun? <a href="register.php">Daftar akun baru</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
