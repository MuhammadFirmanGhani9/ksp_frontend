<?php
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect_to('dashboard.php');
}

$error = null;
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($usernameInput === '' || $password === '') {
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
            $error = 'Username tidak ditemukan.';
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
            redirect_to('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KSP Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="text-center mb-4">
        <div class="bg-primary bg-opacity-10 text-primary d-inline-flex p-3 rounded-circle mb-2">
            <i class="bi bi-bank2 fs-2"></i>
        </div>
        <h4 class="fw-bold mb-1">KSP Digital</h4>
        <p class="text-muted small">Masuk ke Sistem Informasi Koperasi Simpan Pinjam</p>
    </div>

    <?php render_flash(); ?>
    <?php if ($error): ?>
        <div class="alert alert-danger small py-2"><?= e($error) ?></div>
    <?php endif; ?>

    <form action="index.php" method="POST">
        <div class="mb-3">
            <label class="form-label small fw-semibold">Username</label>
            <input type="text" name="username" class="form-control" value="<?= e($usernameInput) ?>" placeholder="Masukkan username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
        </button>
    </form>

    <div class="mt-4 pt-3 border-top small text-muted">
        <div class="fw-semibold mb-1">Akun Demo (password: <code>password123</code>):</div>
        <div><code>admin_ksp</code>, <code>kasir_rina</code>, <code>analis_dedi</code>, <code>manajer_hendra</code>, <code>payroll_sari</code></div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
