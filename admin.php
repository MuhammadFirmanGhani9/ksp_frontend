<?php
require_once __DIR__ . '/config/app.php';
require_super_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin.php');
    $action = (string)($_POST['action'] ?? '');
    $ts = now_ts();

    try {
        if ($action === 'toggle_pengguna') {
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            if ($idPengguna === current_user_id()) {
                throw new RuntimeException('Akun admin utama tidak dapat dinonaktifkan.');
            }
            $pdo->prepare('UPDATE pengguna SET aktif = IF(aktif = 1, 0, 1), updated_at = ? WHERE id_pengguna = ?')
                ->execute([$ts, $idPengguna]);
            set_flash('success', 'Status aktif akun pengguna berhasil diperbarui.');
        } elseif ($action === 'edit_pengguna') {
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $idPeran = (int)($_POST['id_peran'] ?? 0);
            $newPass = (string)($_POST['password_baru'] ?? '');

            if ($idPengguna <= 0 || $nama === '' || $idPeran <= 0) {
                throw new RuntimeException('Nama lengkap dan peran wajib diisi.');
            }
            // Jangan izinkan user non-admin diberi peran Admin lewat form biasa kecuali memang akun 'admin'
            $stChk = $pdo->prepare('SELECT username FROM pengguna WHERE id_pengguna = ?');
            $stChk->execute([$idPengguna]);
            $targetUsername = strtolower((string)$stChk->fetchColumn());
            $stRole = $pdo->prepare('SELECT nama_peran FROM peran WHERE id_peran = ?');
            $stRole->execute([$idPeran]);
            $targetRoleName = (string)$stRole->fetchColumn();
            if ($targetUsername !== 'admin' && $targetRoleName === 'Admin') {
                throw new RuntimeException('Peran Admin hanya diperuntukkan bagi akun username "admin".');
            }

            if ($newPass !== '') {
                if (strlen($newPass) < 6) {
                    throw new RuntimeException('Password baru minimal 6 karakter.');
                }
                $pdo->prepare('UPDATE pengguna SET nama_lengkap = ?, id_peran = ?, password_hash = ?, updated_at = ? WHERE id_pengguna = ?')
                    ->execute([$nama, $idPeran, password_hash($newPass, PASSWORD_BCRYPT), $ts, $idPengguna]);
            } else {
                $pdo->prepare('UPDATE pengguna SET nama_lengkap = ?, id_peran = ?, updated_at = ? WHERE id_pengguna = ?')
                    ->execute([$nama, $idPeran, $ts, $idPengguna]);
            }
            set_flash('success', 'Data akun pengguna berhasil diperbarui.');
        } elseif ($action === 'hapus_pengguna') {
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            if ($idPengguna === current_user_id()) {
                throw new RuntimeException('Akun admin utama tidak dapat dihapus.');
            }
            $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?')->execute([$idPengguna]);
            set_flash('warning', 'Akun pengguna berhasil dihapus.');
        } elseif ($action === 'ubah_status_anggota') {
            $idAnggota = (int)($_POST['id_anggota'] ?? 0);
            $idStatusBaru = (int)($_POST['id_status_keanggotaan'] ?? 0);
            if ($idAnggota > 0 && $idStatusBaru > 0) {
                $pdo->prepare('UPDATE anggota SET id_status_keanggotaan = ?, updated_at = ? WHERE id_anggota = ?')
                    ->execute([$idStatusBaru, $ts, $idAnggota]);
                set_flash('success', 'Status keanggotaan berhasil diperbarui.');
            }
        } elseif ($action === 'jadikan_anggota') {
            $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
            $nik = trim((string)($_POST['nik'] ?? ''));
            $tempatLahir = trim((string)($_POST['tempat_lahir'] ?? 'Padang'));
            $tanggalLahir = trim((string)($_POST['tanggal_lahir'] ?? '1995-01-01'));
            $jk = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
            $noHp = trim((string)($_POST['no_hp'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $alamat = trim((string)($_POST['alamat'] ?? '-'));
            $nip = trim((string)($_POST['nip_id_karyawan'] ?? ''));
            $penghasilan = (float)($_POST['penghasilan_per_bulan'] ?? 0);
            $idUnit = (int)($_POST['id_unit_kerja'] ?? 0);
            $idPek = (int)($_POST['id_pekerjaan'] ?? 0);
            $idKawin = (int)($_POST['id_status_perkawinan'] ?? 0);

            if ($namaLengkap === '' || strlen($nik) !== 16 || !ctype_digit($nik) || $nip === '' || $noHp === '') {
                throw new RuntimeException('Lengkapi Nama, NIK (16 digit angka), NIP/ID Karyawan, dan No. HP.');
            }
            if ($email === '') {
                $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nip)) . '@anggota.ksp.local';
            }

            $pdo->beginTransaction();
            $dup = $pdo->prepare('SELECT no_anggota FROM anggota WHERE nik = ? OR nip_id_karyawan = ? LIMIT 1');
            $dup->execute([$nik, $nip]);
            if ($ex = $dup->fetch()) {
                throw new RuntimeException('NIK atau NIP sudah terdaftar sebagai anggota ' . $ex['no_anggota'] . '.');
            }

            $today = today_date();
            $idStatusAktif = get_or_create_ref($pdo, 'status_keanggotaan', 'id_status_keanggotaan', 'nama_status', 'Aktif');
            $noAnggota = generate_code($pdo, 'anggota', 'no_anggota', 'ANG-' . date('Y') . '-', 4);
            $noFormulir = generate_code($pdo, 'pendaftaran_anggota', 'no_formulir', 'REG-' . date('Ym') . '-', 3);
            $noBukti = generate_code($pdo, 'pendaftaran_anggota', 'no_bukti_pendaftaran', 'BKT-REG-' . date('Ym') . '-', 3);

            $pdo->prepare(
                'INSERT INTO anggota (
                    no_anggota, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin,
                    id_status_perkawinan, alamat, no_hp, email, id_pekerjaan, id_unit_kerja,
                    nip_id_karyawan, penghasilan_per_bulan, id_status_keanggotaan, tanggal_aktif,
                    created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $noAnggota, $nik, $namaLengkap, $tempatLahir ?: 'Padang', $tanggalLahir ?: '1995-01-01', $jk,
                $idKawin, $alamat ?: '-', $noHp, $email, $idPek, $idUnit,
                $nip, $penghasilan, $idStatusAktif, $today, $ts, $ts,
            ]);
            $idAnggotaBaru = (int)$pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO pendaftaran_anggota (no_formulir, no_bukti_pendaftaran, id_anggota, id_pengguna_penerima, tanggal_daftar, catatan, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noFormulir, $noBukti, $idAnggotaBaru, current_user_id(), $today, 'Didaftarkan melalui Panel Admin', $ts, $ts]);

            foreach ($pdo->query('SELECT id_jenis_simpanan FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll(PDO::FETCH_COLUMN) as $idJs) {
                get_or_create_rekening($pdo, $idAnggotaBaru, (int)$idJs);
            }

            $pdo->commit();
            set_flash('success', "User {$namaLengkap} berhasil didaftarkan menjadi Anggota Koperasi ({$noAnggota}) beserta 3 rekening simpanan.");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int)($e->errorInfo[1] ?? 0) === 1451) {
            set_flash('danger', 'Akun pengguna tidak dapat dihapus karena sudah tercatat pada riwayat transaksi. Gunakan tombol Nonaktifkan sebagai gantinya.');
        } else {
            set_flash('danger', 'Operasi database gagal: ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal memproses: ' . $e->getMessage());
    }
    redirect_to('admin.php');
}

// Pencarian global pada panel admin
$qUser = trim((string)($_GET['q_user'] ?? ''));
$qAnggota = trim((string)($_GET['q_anggota'] ?? ''));
$filterStatus = (int)($_GET['status'] ?? 0);

// 1. Seluruh akun pengguna terdaftar (terbaru di paling atas!)
$sqlUser = 'SELECT p.*, r.nama_peran,
            (SELECT a.no_anggota FROM anggota a WHERE LOWER(a.nama_lengkap) = LOWER(p.nama_lengkap) LIMIT 1) AS matched_no_anggota
            FROM pengguna p
            JOIN peran r ON r.id_peran = p.id_peran';
$userParams = [];
if ($qUser !== '') {
    $sqlUser .= ' WHERE (p.username LIKE ? OR p.nama_lengkap LIKE ? OR r.nama_peran LIKE ?)';
    $lk = '%' . $qUser . '%';
    array_push($userParams, $lk, $lk, $lk);
}
$sqlUser .= ' ORDER BY p.id_pengguna DESC';
$stUser = $pdo->prepare($sqlUser);
$stUser->execute($userParams);
$listPengguna = $stUser->fetchAll();

// 2. Seluruh data keanggotaan koperasi + agregasi simpanan & pinjaman
$sqlAng = 'SELECT a.*, uk.nama_unit, pk.nama_pekerjaan, sp.nama_status AS status_perkawinan, sk.nama_status AS status_keanggotaan,
                  COALESCE((SELECT SUM(rs.saldo) FROM rekening_simpanan rs WHERE rs.id_anggota = a.id_anggota AND rs.status = \'Aktif\'), 0) AS total_simpanan,
                  COALESCE((SELECT SUM(pn.sisa_pokok) FROM pinjaman pn JOIN status_pinjaman stp ON stp.id_status_pinjaman = pn.id_status_pinjaman WHERE pn.id_anggota = a.id_anggota AND stp.nama_status IN (\'Menunggu Pencairan\', \'Berjalan\')), 0) AS total_sisa_pinjaman,
                  (SELECT COUNT(*) FROM dokumen_anggota d WHERE d.id_anggota = a.id_anggota) AS jml_dokumen
           FROM anggota a
           JOIN unit_kerja uk ON uk.id_unit_kerja = a.id_unit_kerja
           JOIN pekerjaan pk ON pk.id_pekerjaan = a.id_pekerjaan
           JOIN status_perkawinan sp ON sp.id_status_perkawinan = a.id_status_perkawinan
           JOIN status_keanggotaan sk ON sk.id_status_keanggotaan = a.id_status_keanggotaan';
$angWhere = [];
$angParams = [];
if ($qAnggota !== '') {
    $angWhere[] = '(a.no_anggota LIKE ? OR a.nik LIKE ? OR a.nama_lengkap LIKE ? OR a.nip_id_karyawan LIKE ?)';
    $lk2 = '%' . $qAnggota . '%';
    array_push($angParams, $lk2, $lk2, $lk2, $lk2);
}
if ($filterStatus > 0) {
    $angWhere[] = 'a.id_status_keanggotaan = ?';
    $angParams[] = $filterStatus;
}
if ($angWhere) {
    $sqlAng .= ' WHERE ' . implode(' AND ', $angWhere);
}
$sqlAng .= ' ORDER BY a.id_anggota DESC';
$stAng = $pdo->prepare($sqlAng);
$stAng->execute($angParams);
$listAnggota = $stAng->fetchAll();

// Statistik KPI Admin
$totalAkun = (int)$pdo->query('SELECT COUNT(*) FROM pengguna')->fetchColumn();
$totalAnggota = (int)$pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$totalSimpanan = (float)$pdo->query("SELECT COALESCE(SUM(saldo), 0) FROM rekening_simpanan WHERE status = 'Aktif'")->fetchColumn();
$totalSisaPinjaman = (float)$pdo->query(
    "SELECT COALESCE(SUM(p.sisa_pokok), 0) FROM pinjaman p
     JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
     WHERE sp.nama_status IN ('Menunggu Pencairan', 'Berjalan')"
)->fetchColumn();

// Master referensi untuk modal
$listPeran = $pdo->query('SELECT * FROM peran ORDER BY id_peran')->fetchAll();
$listStatusKeanggotaan = $pdo->query('SELECT * FROM status_keanggotaan ORDER BY id_status_keanggotaan')->fetchAll();
$listUnit = $pdo->query('SELECT * FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listPekerjaan = $pdo->query('SELECT * FROM pekerjaan ORDER BY nama_pekerjaan')->fetchAll();
$listKawin = $pdo->query('SELECT * FROM status_perkawinan ORDER BY id_status_perkawinan')->fetchAll();

$activeTab = isset($_GET['q_anggota']) || isset($_GET['status']) ? 'anggota' : 'pengguna';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0">Panel Admin — Pusat Kendali Keanggotaan & Akun</h4>
            <span class="badge bg-dark"><i class="bi bi-shield-lock-fill me-1"></i> Akses Eksklusif: admin</span>
        </div>
        <p class="text-muted small mb-0 mt-1">Lihat & kelola seluruh akun user yang baru mendaftar, seluruh anggota koperasi, saldo simpanan, pinjaman, dan hak akses sistem.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="pendaftaran_anggota.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Daftar Anggota Baru</a>
        <a href="master_data.php" class="btn btn-outline-dark btn-sm"><i class="bi bi-gear me-1"></i> Data Master</a>
    </div>
</div>

<!-- KPI Admin -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-primary">
            <small class="text-muted fw-semibold">Total Akun User Terdaftar</small>
            <h3 class="fw-bold text-primary mt-1 mb-0"><?= $totalAkun ?></h3>
            <small class="text-muted">Termasuk semua pendaftaran baru</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-info">
            <small class="text-muted fw-semibold">Total Anggota Koperasi</small>
            <h3 class="fw-bold text-info mt-1 mb-0"><?= $totalAnggota ?></h3>
            <small class="text-muted">Seluruh status keanggotaan</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-success">
            <small class="text-muted fw-semibold">Total Saldo Simpanan</small>
            <h4 class="fw-bold text-success mt-1 mb-0"><?= rupiah($totalSimpanan) ?></h4>
            <small class="text-muted">Seluruh rekening aktif</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-warning">
            <small class="text-muted fw-semibold">Sisa Pokok Pinjaman Aktif</small>
            <h4 class="fw-bold text-warning mt-1 mb-0"><?= rupiah($totalSisaPinjaman) ?></h4>
            <small class="text-muted">Pinjaman berjalan & siap cair</small>
        </div>
    </div>
</div>

<!-- Tab Utama Panel Admin -->
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link <?= $activeTab === 'pengguna' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabAdminPengguna">
            <i class="bi bi-person-badge me-1"></i> Seluruh Akun User Terdaftar
            <span class="badge bg-primary ms-1"><?= count($listPengguna) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?= $activeTab === 'anggota' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabAdminAnggota">
            <i class="bi bi-people-fill me-1"></i> Seluruh Keanggotaan Koperasi
            <span class="badge bg-info text-dark ms-1"><?= count($listAnggota) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: SELURUH AKUN USER TERDAFTAR (pengguna) -->
    <div class="tab-pane fade <?= $activeTab === 'pengguna' ? 'show active' : '' ?>" id="tabAdminPengguna">
        <div class="table-card mb-4">
            <form method="GET" action="admin.php" class="p-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
                    <input type="text" name="q_user" value="<?= e($qUser) ?>" class="form-control form-control-sm" placeholder="Cari username, nama, atau peran...">
                    <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($qUser !== ''): ?>
                        <a href="admin.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <small class="text-muted">Diurutkan dari akun yang <strong>paling baru mendaftar</strong></small>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap & Username</th>
                            <th>Peran</th>
                            <th>Status Keanggotaan</th>
                            <th>Waktu Daftar</th>
                            <th>Status Akun</th>
                            <th class="text-end">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listPengguna)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada akun pengguna yang ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listPengguna as $u): ?>
                                <?php
                                $isMainAdmin = strtolower($u['username']) === 'admin';
                                $isNew = !empty($u['created_at']) && (time() - strtotime($u['created_at'])) <= 86400 * 2;
                                ?>
                                <tr>
                                    <td class="text-muted small">#<?= (int)$u['id_pengguna'] ?></td>
                                    <td>
                                        <div class="fw-semibold">
                                            <?= e($u['nama_lengkap']) ?>
                                            <?php if ($isNew && !$isMainAdmin): ?>
                                                <span class="badge bg-info text-dark ms-1">Baru</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted">Username: <code><?= e($u['username']) ?></code></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $u['nama_peran'] === 'Admin' ? 'bg-dark' : 'bg-primary' ?>">
                                            <?= e($u['nama_peran']) ?>
                                        </span>
                                    </td>
                                    <td class="small">
                                        <?php if (!empty($u['matched_no_anggota'])): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-check-circle me-1"></i> <?= e($u['matched_no_anggota']) ?>
                                            </span>
                                        <?php elseif ($isMainAdmin): ?>
                                            <span class="text-muted">Administrator Sistem</span>
                                        <?php else: ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-info py-0 px-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalJadikanAnggota"
                                                    onclick="isiJadikanAnggota('<?= e($u['nama_lengkap']) ?>', '<?= e($u['username']) ?>')">
                                                <i class="bi bi-person-plus"></i> Jadikan Anggota
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= e($u['created_at'] ?: '-') ?></td>
                                    <td>
                                        <span class="badge <?= (int)$u['aktif'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= (int)$u['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalAdminEditUser"
                                                onclick="isiAdminEditUser(<?= (int)$u['id_pengguna'] ?>, '<?= e($u['nama_lengkap']) ?>', '<?= e($u['username']) ?>', <?= (int)$u['id_peran'] ?>)">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <?php if (!$isMainAdmin): ?>
                                            <form method="POST" action="admin.php" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_pengguna">
                                                <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                    <?= (int)$u['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="admin.php" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="hapus_pengguna">
                                                <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus akun <?= e($u['username']) ?>?')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: SELURUH KEANGGOTAAN KOPERASI (anggota) -->
    <div class="tab-pane fade <?= $activeTab === 'anggota' ? 'show active' : '' ?>" id="tabAdminAnggota">
        <div class="table-card mb-4">
            <form method="GET" action="admin.php" class="p-3 border-bottom bg-white d-flex flex-wrap justify-content-between gap-2">
                <div class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
                    <input type="text" name="q_anggota" value="<?= e($qAnggota) ?>" class="form-control form-control-sm" placeholder="Cari No. Anggota / NIK / Nama / NIP...">
                    <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($qAnggota !== '' || $filterStatus > 0): ?>
                        <a href="admin.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="0">Semua Status Keanggotaan</option>
                        <?php foreach ($listStatusKeanggotaan as $sk): ?>
                            <option value="<?= (int)$sk['id_status_keanggotaan'] ?>" <?= $filterStatus === (int)$sk['id_status_keanggotaan'] ? 'selected' : '' ?>>
                                <?= e($sk['nama_status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <a href="data_anggota.php?export=csv" class="btn btn-sm btn-outline-success text-nowrap">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                    </a>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Anggota</th>
                            <th>Biodata & Kontak</th>
                            <th>Unit Kerja / Gaji</th>
                            <th>Total Simpanan</th>
                            <th>Sisa Pinjaman</th>
                            <th>Status</th>
                            <th class="text-end">Ubah Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listAnggota)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data anggota koperasi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listAnggota as $ang): ?>
                                <tr>
                                    <td class="fw-semibold text-primary">
                                        <?= e($ang['no_anggota']) ?>
                                        <br><small class="text-muted">Dok: <?= (int)$ang['jml_dokumen'] ?> file</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= e($ang['nama_lengkap']) ?></div>
                                        <small class="text-muted">NIK: <?= e($ang['nik']) ?> • HP: <?= e($ang['no_hp']) ?></small>
                                    </td>
                                    <td class="small">
                                        <div><?= e($ang['nama_unit']) ?> (<?= e($ang['nip_id_karyawan']) ?>)</div>
                                        <span class="text-muted"><?= rupiah($ang['penghasilan_per_bulan']) ?>/bln</span>
                                    </td>
                                    <td class="fw-semibold text-success"><?= rupiah($ang['total_simpanan']) ?></td>
                                    <td class="fw-semibold <?= (float)$ang['total_sisa_pinjaman'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                        <?= rupiah($ang['total_sisa_pinjaman']) ?>
                                    </td>
                                    <td>
                                        <?php
                                        $badge = match ($ang['status_keanggotaan']) {
                                            'Aktif' => 'bg-success',
                                            'Nonaktif' => 'bg-secondary',
                                            default => 'bg-warning text-dark',
                                        };
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= e($ang['status_keanggotaan']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="admin.php" class="d-inline-flex gap-1 align-items-center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="ubah_status_anggota">
                                            <input type="hidden" name="id_anggota" value="<?= (int)$ang['id_anggota'] ?>">
                                            <select name="id_status_keanggotaan" class="form-select form-select-sm w-auto">
                                                <?php foreach ($listStatusKeanggotaan as $sk): ?>
                                                    <option value="<?= (int)$sk['id_status_keanggotaan'] ?>" <?= (int)$ang['id_status_keanggotaan'] === (int)$sk['id_status_keanggotaan'] ? 'selected' : '' ?>>
                                                        <?= e($sk['nama_status']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary py-1">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="modal fade" id="modalAdminEditUser" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="admin.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_pengguna">
            <input type="hidden" name="id_pengguna" id="aeuId" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Akun & Reset Password</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" id="aeuUsername" class="form-control bg-light" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" id="aeuNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Peran *</label>
                    <select name="id_peran" id="aeuPeran" class="form-select" required>
                        <?php foreach ($listPeran as $r): ?>
                            <option value="<?= (int)$r['id_peran'] ?>"><?= e($r['nama_peran']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Reset Password Baru (Opsional)</label>
                    <input type="password" name="password_baru" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diubah">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Jadikan User sebagai Anggota Koperasi -->
<div class="modal fade" id="modalJadikanAnggota" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="admin.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="jadikan_anggota">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Daftarkan Akun User sebagai Anggota Koperasi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" id="jaNama" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIK (16 Digit) *</label>
                        <input type="text" name="nik" class="form-control" maxlength="16" minlength="16" pattern="\d{16}" placeholder="1371xxxxxxxxxxxx" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">NIP / ID Karyawan *</label>
                        <input type="text" name="nip_id_karyawan" id="jaNip" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. HP *</label>
                        <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email *</label>
                        <input type="email" name="email" id="jaEmail" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Unit Kerja</label>
                        <select name="id_unit_kerja" class="form-select">
                            <?php foreach ($listUnit as $u): ?>
                                <option value="<?= (int)$u['id_unit_kerja'] ?>"><?= e($u['nama_unit']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pekerjaan</label>
                        <select name="id_pekerjaan" class="form-select">
                            <?php foreach ($listPekerjaan as $p): ?>
                                <option value="<?= (int)$p['id_pekerjaan'] ?>"><?= e($p['nama_pekerjaan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Penghasilan / Bulan (Rp) *</label>
                        <input type="number" name="penghasilan_per_bulan" class="form-control" value="5000000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control" value="Padang">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" value="1998-01-01">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Perkawinan</label>
                        <select name="id_status_perkawinan" class="form-select">
                            <?php foreach ($listKawin as $k): ?>
                                <option value="<?= (int)$k['id_status_perkawinan'] ?>"><?= e($k['nama_status']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat domisili..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Aktifkan sebagai Anggota Koperasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function isiAdminEditUser(id, nama, username, idPeran) {
    document.getElementById('aeuId').value = id;
    document.getElementById('aeuUsername').value = username;
    document.getElementById('aeuNama').value = nama;
    document.getElementById('aeuPeran').value = idPeran;
}
function isiJadikanAnggota(nama, username) {
    document.getElementById('jaNama').value = nama;
    document.getElementById('jaNip').value = 'EMP-' + username.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 8);
    document.getElementById('jaEmail').value = username.toLowerCase().replace(/[^a-z0-9.]/g, '') + '@anggota.ksp.local';
}
</script>

<?php include 'includes/footer.php'; ?>
