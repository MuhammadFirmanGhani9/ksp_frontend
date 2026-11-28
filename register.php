<?php
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect_to(is_super_admin() ? 'admin.php' : 'dashboard.php');
}

$pdo = db();

// Pastikan peran dasar tersedia termasuk 'Anggota'
foreach (['Admin', 'Kasir', 'Analis', 'Manajer', 'Petugas Penggajian', 'Anggota'] as $rName) {
    get_or_create_ref($pdo, 'peran', 'id_peran', 'nama_peran', $rName);
}

// Peran Admin dikecualikan dari registrasi publik agar akses Panel Admin tetap eksklusif milik akun 'admin'
$listPeran = $pdo->query("SELECT id_peran, nama_peran FROM peran WHERE nama_peran <> 'Admin' ORDER BY FIELD(nama_peran, 'Anggota', 'Kasir', 'Analis', 'Manajer', 'Petugas Penggajian'), id_peran ASC")->fetchAll();
$listUnit = $pdo->query('SELECT id_unit_kerja, nama_unit FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listPekerjaan = $pdo->query('SELECT id_pekerjaan, nama_pekerjaan FROM pekerjaan ORDER BY nama_pekerjaan')->fetchAll();

$errors = [];
$old = [
    'nama_lengkap'          => '',
    'username'              => '',
    'id_peran'              => !empty($listPeran) ? (int)$listPeran[0]['id_peran'] : 0,
    'daftar_anggota'        => '0',
    'nik'                   => '',
    'no_hp'                 => '',
    'email'                 => '',
    'nip_id_karyawan'       => '',
    'penghasilan_per_bulan' => '',
    'id_unit_kerja'         => !empty($listUnit) ? (int)$listUnit[0]['id_unit_kerja'] : 0,
    'id_pekerjaan'          => !empty($listPekerjaan) ? (int)$listPekerjaan[0]['id_pekerjaan'] : 0,
    'alamat'                => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_lengkap'] = trim((string)($_POST['nama_lengkap'] ?? ''));
    $old['username'] = trim((string)($_POST['username'] ?? ''));
    $old['id_peran'] = (int)($_POST['id_peran'] ?? 0);
    $old['daftar_anggota'] = isset($_POST['daftar_anggota']) ? '1' : '0';
    $old['nik'] = trim((string)($_POST['nik'] ?? ''));
    $old['no_hp'] = trim((string)($_POST['no_hp'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['nip_id_karyawan'] = trim((string)($_POST['nip_id_karyawan'] ?? ''));
    $old['penghasilan_per_bulan'] = trim((string)($_POST['penghasilan_per_bulan'] ?? ''));
    $old['id_unit_kerja'] = (int)($_POST['id_unit_kerja'] ?? 0);
    $old['id_pekerjaan'] = (int)($_POST['id_pekerjaan'] ?? 0);
    $old['alamat'] = trim((string)($_POST['alamat'] ?? ''));

    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirmation'] ?? '');

    if (!verify_csrf()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    }
    if (mb_strlen($old['nama_lengkap']) < 3 || mb_strlen($old['nama_lengkap']) > 100) {
        $errors[] = 'Nama lengkap harus diisi antara 3 hingga 100 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_.]{4,50}$/', $old['username'])) {
        $errors[] = 'Username harus 4–50 karakter dan hanya boleh berisi huruf, angka, titik (.), atau garis bawah (_).';
    }
    if (strtolower($old['username']) === 'admin') {
        $errors[] = 'Username "admin" dicadangkan untuk administrator sistem.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    $validPeranIds = array_map('intval', array_column($listPeran, 'id_peran'));
    if (!in_array($old['id_peran'], $validPeranIds, true)) {
        $errors[] = 'Silakan pilih peran akun yang valid (peran Admin tidak tersedia pada pendaftaran umum).';
    }

    if ($old['daftar_anggota'] === '1') {
        if (strlen($old['nik']) !== 16 || !ctype_digit($old['nik'])) {
            $errors[] = 'NIK harus terdiri dari 16 digit angka jika sekalian mendaftar sebagai Anggota Koperasi.';
        }
        if ($old['no_hp'] === '' || $old['nip_id_karyawan'] === '') {
            $errors[] = 'No. HP dan NIP/ID Karyawan wajib diisi untuk pendaftaran Anggota Koperasi.';
        }
    }

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM pengguna WHERE username = ?');
        $chk->execute([$old['username']]);
        if ((int)$chk->fetchColumn() > 0) {
            $errors[] = 'Username "' . $old['username'] . '" sudah digunakan. Silakan pilih username lain.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $ts = now_ts();
            $today = today_date();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare(
                'INSERT INTO pengguna (id_peran, nama_lengkap, username, password_hash, aktif, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 1, ?, ?)'
            )->execute([
                $old['id_peran'],
                $old['nama_lengkap'],
                $old['username'],
                $hash,
                $ts,
                $ts,
            ]);
            $idPenggunaBaru = (int)$pdo->lastInsertId();

            // Jika sekalian mendaftar sebagai anggota koperasi, buatkan data anggota + rekening simpanan
            if ($old['daftar_anggota'] === '1') {
                $dup = $pdo->prepare('SELECT no_anggota FROM anggota WHERE nik = ? OR nip_id_karyawan = ? LIMIT 1');
                $dup->execute([$old['nik'], $old['nip_id_karyawan']]);
                if ($ex = $dup->fetch()) {
                    throw new RuntimeException('NIK atau NIP/ID Karyawan sudah terdaftar atas nomor anggota ' . $ex['no_anggota'] . '.');
                }

                $idKawin = get_or_create_ref($pdo, 'status_perkawinan', 'id_status_perkawinan', 'nama_status', 'Belum Kawin');
                $idStatusMenunggu = get_or_create_ref($pdo, 'status_keanggotaan', 'id_status_keanggotaan', 'nama_status', 'Menunggu Verifikasi');
                $idUnit = $old['id_unit_kerja'] > 0 ? $old['id_unit_kerja'] : get_or_create_ref($pdo, 'unit_kerja', 'id_unit_kerja', 'nama_unit', 'Divisi Operasional');
                $idPek = $old['id_pekerjaan'] > 0 ? $old['id_pekerjaan'] : get_or_create_ref($pdo, 'pekerjaan', 'id_pekerjaan', 'nama_pekerjaan', 'Karyawan Tetap');

                $noAnggota = generate_code($pdo, 'anggota', 'no_anggota', 'ANG-' . date('Y') . '-', 4);
                $noFormulir = generate_code($pdo, 'pendaftaran_anggota', 'no_formulir', 'REG-' . date('Ym') . '-', 3);
                $noBukti = generate_code($pdo, 'pendaftaran_anggota', 'no_bukti_pendaftaran', 'BKT-REG-' . date('Ym') . '-', 3);
                $emailAng = $old['email'] !== '' ? $old['email'] : strtolower($old['username']) . '@anggota.ksp.local';

                $pdo->prepare(
                    'INSERT INTO anggota (
                        no_anggota, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin,
                        id_status_perkawinan, alamat, no_hp, email, id_pekerjaan, id_unit_kerja,
                        nip_id_karyawan, penghasilan_per_bulan, id_status_keanggotaan, tanggal_aktif,
                        created_at, updated_at
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $noAnggota, $old['nik'], $old['nama_lengkap'], 'Padang', '1998-01-01', 'L',
                    $idKawin, $old['alamat'] !== '' ? $old['alamat'] : '-', $old['no_hp'], $emailAng,
                    $idPek, $idUnit, $old['nip_id_karyawan'], (float)($old['penghasilan_per_bulan'] ?: 0),
                    $idStatusMenunggu, $today, $ts, $ts,
                ]);
                $idAnggotaBaru = (int)$pdo->lastInsertId();

                $pdo->prepare(
                    'INSERT INTO pendaftaran_anggota (no_formulir, no_bukti_pendaftaran, id_anggota, id_pengguna_penerima, tanggal_daftar, catatan, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$noFormulir, $noBukti, $idAnggotaBaru, $idPenggunaBaru, $today, 'Registrasi mandiri dari halaman pendaftaran akun', $ts, $ts]);

                foreach ($pdo->query('SELECT id_jenis_simpanan FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll(PDO::FETCH_COLUMN) as $idJs) {
                    get_or_create_rekening($pdo, $idAnggotaBaru, (int)$idJs);
                }
            }

            $pdo->commit();
            set_flash('success', 'Akun "' . $old['username'] . '" berhasil dibuat! Silakan masuk menggunakan username dan password Anda.');
            redirect_to('index.php?username=' . urlencode($old['username']));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal mendaftarkan akun: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - KSP Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-card auth-card-wide">
    <div class="text-center mb-3">
        <div class="auth-brand-icon">
            <i class="bi bi-bank2"></i>
        </div>
        <h4 class="fw-bold mb-1">Buat Akun KSP Digital</h4>
        <p class="text-muted small mb-0">Daftarkan akun untuk masuk ke sistem koperasi</p>
    </div>

    <div class="auth-tabs">
        <a href="index.php"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
        <a href="register.php" class="active"><i class="bi bi-person-plus me-1"></i> Daftar Akun</a>
    </div>

    <?php render_flash(); ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger small py-2">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="nama_lengkap" class="form-label">Nama Lengkap *</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= e($old['nama_lengkap']) ?>" placeholder="Contoh: Budi Santoso" minlength="3" maxlength="100" required autofocus>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label for="username" class="form-label">Username *</label>
                <input type="text" id="username" name="username" class="form-control" value="<?= e($old['username']) ?>" placeholder="contoh: budi_anggota" pattern="[a-zA-Z0-9_.]{4,50}" minlength="4" maxlength="50" required>
            </div>
            <div class="col-sm-6">
                <label for="id_peran" class="form-label">Peran / Jabatan *</label>
                <select id="id_peran" name="id_peran" class="form-select" required>
                    <?php foreach ($listPeran as $pr): ?>
                        <option value="<?= (int)$pr['id_peran'] ?>" <?= $old['id_peran'] === (int)$pr['id_peran'] ? 'selected' : '' ?>>
                            <?= e($pr['nama_peran']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label for="password" class="form-label">Password *</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 karakter" minlength="6" required>
                    <button type="button" class="btn btn-toggle-pass" onclick="togglePassword('password', this)" aria-label="Tampilkan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Konfirmasi Password *</label>
                <div class="input-group">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password" minlength="6" required>
                    <button type="button" class="btn btn-toggle-pass" onclick="togglePassword('password_confirmation', this)" aria-label="Tampilkan konfirmasi password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="chkAnggota" name="daftar_anggota" value="1" <?= $old['daftar_anggota'] === '1' ? 'checked' : '' ?> onchange="toggleBiodataAnggota()">
            <label class="form-check-label small fw-semibold text-secondary" for="chkAnggota">
                Sekalian daftarkan ke Data Keanggotaan Koperasi (opsional)
            </label>
        </div>

        <div id="boxBiodataAnggota" class="p-3 bg-light rounded border mb-3 <?= $old['daftar_anggota'] === '1' ? '' : 'd-none' ?>">
            <div class="row g-2">
                <div class="col-sm-6">
                    <label class="form-label small">NIK (16 Digit) *</label>
                    <input type="text" name="nik" class="form-control form-control-sm" maxlength="16" value="<?= e($old['nik']) ?>" placeholder="1371xxxxxxxxxxxx">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small">NIP / ID Karyawan *</label>
                    <input type="text" name="nip_id_karyawan" class="form-control form-control-sm" value="<?= e($old['nip_id_karyawan']) ?>" placeholder="EMP-xxxx">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small">No. HP *</label>
                    <input type="tel" name="no_hp" class="form-control form-control-sm" value="<?= e($old['no_hp']) ?>" placeholder="08xxxxxxxxxx">
                </div>
                <div class="col-sm-6">
                    <label class="form-label small">Penghasilan / Bln (Rp)</label>
                    <input type="number" name="penghasilan_per_bulan" class="form-control form-control-sm" value="<?= e($old['penghasilan_per_bulan']) ?>" placeholder="5000000">
                </div>
                <?php if (!empty($listUnit)): ?>
                    <div class="col-sm-6">
                        <label class="form-label small">Unit Kerja</label>
                        <select name="id_unit_kerja" class="form-select form-select-sm">
                            <?php foreach ($listUnit as $u): ?>
                                <option value="<?= (int)$u['id_unit_kerja'] ?>" <?= $old['id_unit_kerja'] === (int)$u['id_unit_kerja'] ? 'selected' : '' ?>><?= e($u['nama_unit']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if (!empty($listPekerjaan)): ?>
                    <div class="col-sm-6">
                        <label class="form-label small">Pekerjaan</label>
                        <select name="id_pekerjaan" class="form-select form-select-sm">
                            <?php foreach ($listPekerjaan as $p): ?>
                                <option value="<?= (int)$p['id_pekerjaan'] ?>" <?= $old['id_pekerjaan'] === (int)$p['id_pekerjaan'] ? 'selected' : '' ?>><?= e($p['nama_pekerjaan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn-ksp-primary w-100">
            <i class="bi bi-person-check me-1"></i> Daftar Sekarang
        </button>
    </form>

    <div class="auth-footer-note text-center">
        Sudah punya akun? <a href="index.php">Masuk di sini</a>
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
function toggleBiodataAnggota() {
    const chk = document.getElementById('chkAnggota');
    const box = document.getElementById('boxBiodataAnggota');
    box.classList.toggle('d-none', !chk.checked);
}
</script>
</body>
</html>
