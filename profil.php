<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();
$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('profil.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profil') {
        $namaBaru = trim((string)($_POST['nama_lengkap'] ?? ''));
        if (mb_strlen($namaBaru) < 3 || mb_strlen($namaBaru) > 100) {
            set_flash('danger', 'Nama lengkap harus antara 3 sampai 100 karakter.');
        } else {
            $pdo->prepare('UPDATE pengguna SET nama_lengkap = ?, updated_at = ? WHERE id_pengguna = ?')
                ->execute([$namaBaru, now_ts(), $userId]);
            $_SESSION['nama_lengkap'] = $namaBaru;
            set_flash('success', 'Nama profil berhasil diperbarui.');
        }
        redirect_to('profil.php');
    }

    if ($action === 'ubah_password') {
        $passLama = (string)($_POST['password_lama'] ?? '');
        $passBaru = (string)($_POST['password_baru'] ?? '');
        $passKonf = (string)($_POST['password_konfirmasi'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM pengguna WHERE id_pengguna = ?');
        $stmt->execute([$userId]);
        $currentHash = (string)$stmt->fetchColumn();

        if (!password_verify($passLama, $currentHash)) {
            set_flash('danger', 'Password lama yang Anda masukkan tidak sesuai.');
        } elseif (strlen($passBaru) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($passBaru !== $passKonf) {
            set_flash('danger', 'Konfirmasi password baru tidak cocok.');
        } else {
            $newHash = password_hash($passBaru, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE pengguna SET password_hash = ?, updated_at = ? WHERE id_pengguna = ?')
                ->execute([$newHash, now_ts(), $userId]);
            set_flash('success', 'Password akun Anda berhasil diperbarui.');
        }
        redirect_to('profil.php');
    }
}

$stmtU = $pdo->prepare(
    'SELECT p.*, r.nama_peran
     FROM pengguna p
     JOIN peran r ON r.id_peran = p.id_peran
     WHERE p.id_pengguna = ? LIMIT 1'
);
$stmtU->execute([$userId]);
$user = $stmtU->fetch();

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Profil & Keamanan Akun</h4>
    <p class="text-muted small mb-0">Kelola informasi akun petugas dan ubah kata sandi Anda.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <form class="stat-card" method="POST" action="profil.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profil">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary"><i class="bi bi-person-vcard me-1"></i> Informasi Akun</h6>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Username</label>
                <input type="text" class="form-control bg-light" value="<?= e($user['username'] ?? '') ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Peran / Hak Akses</label>
                <input type="text" class="form-control bg-light" value="<?= e($user['nama_peran'] ?? '') ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= e($user['nama_lengkap'] ?? '') ?>" minlength="3" maxlength="100" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
            </button>
        </form>
    </div>

    <div class="col-lg-6">
        <form class="stat-card" method="POST" action="profil.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ubah_password">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary"><i class="bi bi-shield-lock me-1"></i> Ubah Password</h6>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password Lama *</label>
                <input type="password" name="password_lama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password Baru (min. 6 karakter) *</label>
                <input type="password" name="password_baru" class="form-control" minlength="6" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Konfirmasi Password Baru *</label>
                <input type="password" name="password_konfirmasi" class="form-control" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-key me-1"></i> Perbarui Password
            </button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
