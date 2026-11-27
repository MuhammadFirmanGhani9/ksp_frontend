<?php
require_once __DIR__ . '/config/app.php';
require_login();
require_role(['Admin']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $ts = now_ts();

    try {
        if ($action === 'tambah_pengguna') {
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $idPeran = (int)($_POST['id_peran'] ?? 0);

            if ($nama === '' || $username === '' || strlen($password) < 6 || $idPeran <= 0) {
                throw new RuntimeException('Lengkapi nama, username, peran, dan password minimal 6 karakter.');
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare(
                'INSERT INTO pengguna (id_peran, nama_lengkap, username, password_hash, aktif, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 1, ?, ?)'
            )->execute([$idPeran, $nama, $username, $hash, $ts, $ts]);
            set_flash('success', "Pengguna {$username} berhasil ditambahkan.");
        } elseif ($action === 'toggle_pengguna') {
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            if ($idPengguna === current_user_id()) {
                throw new RuntimeException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            $pdo->prepare('UPDATE pengguna SET aktif = IF(aktif = 1, 0, 1), updated_at = ? WHERE id_pengguna = ?')
                ->execute([$ts, $idPengguna]);
            set_flash('success', 'Status aktif akun pengguna berhasil diperbarui.');
        } elseif ($action === 'tambah_unit') {
            $nama = trim((string)($_POST['nama_unit'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama unit kerja wajib diisi.');
            }
            $pdo->prepare('INSERT INTO unit_kerja (nama_unit, created_at, updated_at) VALUES (?, ?, ?)')->execute([$nama, $ts, $ts]);
            set_flash('success', "Unit kerja '{$nama}' berhasil ditambahkan.");
        } elseif ($action === 'tambah_pekerjaan') {
            $nama = trim((string)($_POST['nama_pekerjaan'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama pekerjaan wajib diisi.');
            }
            $pdo->prepare('INSERT INTO pekerjaan (nama_pekerjaan, created_at, updated_at) VALUES (?, ?, ?)')->execute([$nama, $ts, $ts]);
            set_flash('success', "Pekerjaan '{$nama}' berhasil ditambahkan.");
        } elseif ($action === 'tambah_bank') {
            $nama = trim((string)($_POST['nama_bank'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama bank wajib diisi.');
            }
            $pdo->prepare('INSERT INTO bank (nama_bank, created_at, updated_at) VALUES (?, ?, ?)')->execute([$nama, $ts, $ts]);
            set_flash('success', "Bank mitra '{$nama}' berhasil ditambahkan.");
        } elseif ($action === 'tambah_jenis_simpanan') {
            $nama = trim((string)($_POST['nama_simpanan'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama jenis simpanan wajib diisi.');
            }
            $pdo->prepare('INSERT INTO jenis_simpanan (nama_simpanan, created_at, updated_at) VALUES (?, ?, ?)')->execute([$nama, $ts, $ts]);
            set_flash('success', "Jenis simpanan '{$nama}' berhasil ditambahkan.");
        }
    } catch (Throwable $e) {
        set_flash('danger', 'Operasi gagal: ' . $e->getMessage());
    }
    redirect_to('master_data.php');
}

$listPengguna = $pdo->query(
    'SELECT p.*, r.nama_peran
     FROM pengguna p
     JOIN peran r ON r.id_peran = p.id_peran
     ORDER BY p.id_pengguna ASC'
)->fetchAll();
$listPeran = $pdo->query('SELECT * FROM peran ORDER BY id_peran')->fetchAll();
$listUnit = $pdo->query('SELECT * FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listPekerjaan = $pdo->query('SELECT * FROM pekerjaan ORDER BY nama_pekerjaan')->fetchAll();
$listBank = $pdo->query('SELECT * FROM bank ORDER BY nama_bank')->fetchAll();
$listJenisSimpanan = $pdo->query('SELECT * FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Data Master & Manajemen Pengguna</h4>
    <p class="text-muted small mb-0">Pengaturan akun petugas sistem, hak akses peran, dan data referensi koperasi.</p>
</div>

<ul class="nav nav-tabs mb-4" id="masterTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPengguna">Pengguna & Peran</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnit">Unit Kerja & Pekerjaan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBank">Bank & Jenis Simpanan</button></li>
</ul>

<div class="tab-content">
    <!-- Tab Pengguna -->
    <div class="tab-pane fade show active" id="tabPengguna">
        <div class="table-card">
            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Daftar Akun Petugas (Tabel <code>pengguna</code>)</span>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPengguna">
                    <i class="bi bi-plus-lg"></i> Tambah Pengguna
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Peran</th>
                            <th>Status Akun</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listPengguna as $u): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($u['nama_lengkap']) ?></td>
                                <td><code><?= e($u['username']) ?></code></td>
                                <td><span class="badge bg-dark"><?= e($u['nama_peran']) ?></span></td>
                                <td>
                                    <span class="badge <?= (int)$u['aktif'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= (int)$u['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ((int)$u['id_pengguna'] !== current_user_id()): ?>
                                        <form method="POST" action="master_data.php" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_pengguna">
                                            <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <?= (int)$u['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab Unit Kerja & Pekerjaan -->
    <div class="tab-pane fade" id="tabUnit">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Unit Kerja</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <input type="hidden" name="action" value="tambah_unit">
                        <input type="text" name="nama_unit" class="form-control form-control-sm" placeholder="Tambah unit kerja baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listUnit as $uk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <?= e($uk['nama_unit']) ?> <span class="badge bg-light text-dark border">Aktif</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Pekerjaan / Jabatan</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <input type="hidden" name="action" value="tambah_pekerjaan">
                        <input type="text" name="nama_pekerjaan" class="form-control form-control-sm" placeholder="Tambah pekerjaan baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listPekerjaan as $pk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <?= e($pk['nama_pekerjaan']) ?> <span class="badge bg-light text-dark border">Aktif</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Bank & Jenis Simpanan -->
    <div class="tab-pane fade" id="tabBank">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Bank Mitra</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <input type="hidden" name="action" value="tambah_bank">
                        <input type="text" name="nama_bank" class="form-control form-control-sm" placeholder="Tambah bank baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listBank as $bk): ?>
                            <li class="list-group-item px-0"><?= e($bk['nama_bank']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Jenis Simpanan</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <input type="hidden" name="action" value="tambah_jenis_simpanan">
                        <input type="text" name="nama_simpanan" class="form-control form-control-sm" placeholder="Tambah jenis simpanan..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listJenisSimpanan as $js): ?>
                            <li class="list-group-item px-0"><?= e($js['nama_simpanan']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="modalTambahPengguna" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="master_data.php">
            <input type="hidden" name="action" value="tambah_pengguna">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Akun Petugas Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password (min. 6 karakter) *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Peran *</label>
                    <select name="id_peran" class="form-select" required>
                        <?php foreach ($listPeran as $r): ?>
                            <option value="<?= (int)$r['id_peran'] ?>"><?= e($r['nama_peran']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
