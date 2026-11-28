<?php
require_once __DIR__ . '/config/app.php';
require_super_admin();

$pdo = db();

// Whitelist tabel master sederhana untuk edit & hapus aman
$masterMap = [
    'unit_kerja'     => ['pk' => 'id_unit_kerja', 'col' => 'nama_unit', 'label' => 'Unit Kerja'],
    'pekerjaan'      => ['pk' => 'id_pekerjaan', 'col' => 'nama_pekerjaan', 'label' => 'Pekerjaan'],
    'bank'           => ['pk' => 'id_bank', 'col' => 'nama_bank', 'label' => 'Bank Mitra'],
    'jenis_simpanan' => ['pk' => 'id_jenis_simpanan', 'col' => 'nama_simpanan', 'label' => 'Jenis Simpanan'],
    'jenis_dokumen'  => ['pk' => 'id_jenis_dokumen', 'col' => 'nama_dokumen', 'label' => 'Jenis Dokumen'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('master_data.php');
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
            $roleCheck = $pdo->prepare('SELECT nama_peran FROM peran WHERE id_peran = ?');
            $roleCheck->execute([$idPeran]);
            if ((string)$roleCheck->fetchColumn() === 'Admin' && strtolower($username) !== 'admin') {
                throw new RuntimeException('Peran Admin hanya diperuntukkan bagi akun username "admin".');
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
        } elseif ($action === 'edit_pengguna') {
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $idPeran = (int)($_POST['id_peran'] ?? 0);
            $newPass = (string)($_POST['password_baru'] ?? '');

            if ($idPengguna <= 0 || $nama === '' || $idPeran <= 0) {
                throw new RuntimeException('Nama dan peran pengguna wajib diisi.');
            }
            $uCheck = $pdo->prepare('SELECT username FROM pengguna WHERE id_pengguna = ?');
            $uCheck->execute([$idPengguna]);
            $rCheck = $pdo->prepare('SELECT nama_peran FROM peran WHERE id_peran = ?');
            $rCheck->execute([$idPeran]);
            if (strtolower((string)$uCheck->fetchColumn()) !== 'admin' && (string)$rCheck->fetchColumn() === 'Admin') {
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
        } elseif ($action === 'tambah_master') {
            $tbl = (string)($_POST['tabel'] ?? '');
            $nama = trim((string)($_POST['nama'] ?? ''));
            if (!isset($masterMap[$tbl]) || $nama === '') {
                throw new RuntimeException('Data master tidak valid.');
            }
            $col = $masterMap[$tbl]['col'];
            $pdo->prepare("INSERT INTO {$tbl} ({$col}, created_at, updated_at) VALUES (?, ?, ?)")->execute([$nama, $ts, $ts]);
            set_flash('success', "{$masterMap[$tbl]['label']} '{$nama}' berhasil ditambahkan.");
        } elseif ($action === 'edit_master') {
            $tbl = (string)($_POST['tabel'] ?? '');
            $id = (int)($_POST['id'] ?? 0);
            $nama = trim((string)($_POST['nama'] ?? ''));
            if (!isset($masterMap[$tbl]) || $id <= 0 || $nama === '') {
                throw new RuntimeException('Data perubahan master tidak valid.');
            }
            $pk = $masterMap[$tbl]['pk'];
            $col = $masterMap[$tbl]['col'];
            $pdo->prepare("UPDATE {$tbl} SET {$col} = ?, updated_at = ? WHERE {$pk} = ?")->execute([$nama, $ts, $id]);
            set_flash('success', "{$masterMap[$tbl]['label']} berhasil diubah menjadi '{$nama}'.");
        } elseif ($action === 'hapus_master') {
            $tbl = (string)($_POST['tabel'] ?? '');
            $id = (int)($_POST['id'] ?? 0);
            if (!isset($masterMap[$tbl]) || $id <= 0) {
                throw new RuntimeException('Target penghapusan tidak valid.');
            }
            $pk = $masterMap[$tbl]['pk'];
            $pdo->prepare("DELETE FROM {$tbl} WHERE {$pk} = ?")->execute([$id]);
            set_flash('warning', "Item {$masterMap[$tbl]['label']} berhasil dihapus.");
        } elseif ($action === 'tambah_kategori_kas') {
            $nama = trim((string)($_POST['nama_kategori'] ?? ''));
            $arus = ($_POST['arus'] ?? 'Masuk') === 'Keluar' ? 'Keluar' : 'Masuk';
            if ($nama === '') {
                throw new RuntimeException('Nama kategori kas wajib diisi.');
            }
            $pdo->prepare('INSERT INTO kategori_kas (nama_kategori, arus, created_at, updated_at) VALUES (?, ?, ?, ?)')->execute([$nama, $arus, $ts, $ts]);
            set_flash('success', "Kategori kas '{$nama}' ({$arus}) berhasil ditambahkan.");
        }
    } catch (PDOException $e) {
        if ((int)$e->errorInfo[1] === 1451) {
            set_flash('danger', 'Data tidak dapat dihapus karena sedang digunakan pada transaksi atau profil anggota.');
        } else {
            set_flash('danger', 'Operasi database gagal: ' . $e->getMessage());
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
     ORDER BY p.id_pengguna DESC'
)->fetchAll();
$listPeran = $pdo->query('SELECT * FROM peran ORDER BY id_peran')->fetchAll();
$listUnit = $pdo->query('SELECT * FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listPekerjaan = $pdo->query('SELECT * FROM pekerjaan ORDER BY nama_pekerjaan')->fetchAll();
$listBank = $pdo->query('SELECT * FROM bank ORDER BY nama_bank')->fetchAll();
$listJenisSimpanan = $pdo->query('SELECT * FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll();
$listKategoriKas = $pdo->query('SELECT * FROM kategori_kas ORDER BY arus, nama_kategori')->fetchAll();
$listJenisDokumen = $pdo->query('SELECT * FROM jenis_dokumen ORDER BY id_jenis_dokumen')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Data Master & Manajemen Pengguna</h4>
    <p class="text-muted small mb-0">Pengaturan akun petugas sistem, hak akses peran, dan pengelolaan penuh data referensi koperasi.</p>
</div>

<ul class="nav nav-tabs mb-4" id="masterTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPengguna">Pengguna & Peran</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnit">Unit Kerja & Pekerjaan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBank">Bank & Jenis Simpanan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLain">Kategori Kas & Dokumen</button></li>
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
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditPengguna"
                                            onclick="isiEditUser(<?= (int)$u['id_pengguna'] ?>, '<?= e($u['nama_lengkap']) ?>', '<?= e($u['username']) ?>', <?= (int)$u['id_peran'] ?>)">
                                        <i class="bi bi-pencil"></i> Edit / Reset
                                    </button>
                                    <?php if ((int)$u['id_pengguna'] !== current_user_id()): ?>
                                        <form method="POST" action="master_data.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_pengguna">
                                            <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <?= (int)$u['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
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
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_master">
                        <input type="hidden" name="tabel" value="unit_kerja">
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Tambah unit kerja baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listUnit as $uk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($uk['nama_unit']) ?></span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalEditMaster" onclick="isiEditMaster('unit_kerja', <?= (int)$uk['id_unit_kerja'] ?>, '<?= e($uk['nama_unit']) ?>', 'Unit Kerja')"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="master_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus_master">
                                        <input type="hidden" name="tabel" value="unit_kerja">
                                        <input type="hidden" name="id" value="<?= (int)$uk['id_unit_kerja'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Hapus unit kerja ini?')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Pekerjaan / Jabatan</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_master">
                        <input type="hidden" name="tabel" value="pekerjaan">
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Tambah pekerjaan baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listPekerjaan as $pk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($pk['nama_pekerjaan']) ?></span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalEditMaster" onclick="isiEditMaster('pekerjaan', <?= (int)$pk['id_pekerjaan'] ?>, '<?= e($pk['nama_pekerjaan']) ?>', 'Pekerjaan')"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="master_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus_master">
                                        <input type="hidden" name="tabel" value="pekerjaan">
                                        <input type="hidden" name="id" value="<?= (int)$pk['id_pekerjaan'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Hapus pekerjaan ini?')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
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
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_master">
                        <input type="hidden" name="tabel" value="bank">
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Tambah bank baru..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listBank as $bk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($bk['nama_bank']) ?></span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalEditMaster" onclick="isiEditMaster('bank', <?= (int)$bk['id_bank'] ?>, '<?= e($bk['nama_bank']) ?>', 'Bank Mitra')"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="master_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus_master">
                                        <input type="hidden" name="tabel" value="bank">
                                        <input type="hidden" name="id" value="<?= (int)$bk['id_bank'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Hapus bank ini?')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Jenis Simpanan</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_master">
                        <input type="hidden" name="tabel" value="jenis_simpanan">
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Tambah jenis simpanan..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listJenisSimpanan as $js): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($js['nama_simpanan']) ?></span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalEditMaster" onclick="isiEditMaster('jenis_simpanan', <?= (int)$js['id_jenis_simpanan'] ?>, '<?= e($js['nama_simpanan']) ?>', 'Jenis Simpanan')"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="master_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus_master">
                                        <input type="hidden" name="tabel" value="jenis_simpanan">
                                        <input type="hidden" name="id" value="<?= (int)$js['id_jenis_simpanan'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Hapus jenis simpanan ini?')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Kategori Kas & Jenis Dokumen -->
    <div class="tab-pane fade" id="tabLain">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Kategori Kas</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_kategori_kas">
                        <input type="text" name="nama_kategori" class="form-control form-control-sm" placeholder="Nama kategori kas..." required>
                        <select name="arus" class="form-select form-select-sm w-auto">
                            <option value="Masuk">Masuk</option>
                            <option value="Keluar">Keluar</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i></button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listKategoriKas as $kk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($kk['nama_kategori']) ?></span>
                                <span class="badge <?= $kk['arus'] === 'Masuk' ? 'bg-success' : 'bg-danger' ?>"><?= e($kk['arus']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Jenis Dokumen Persyaratan</h6>
                    <form method="POST" action="master_data.php" class="d-flex gap-2 mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tambah_master">
                        <input type="hidden" name="tabel" value="jenis_dokumen">
                        <input type="text" name="nama" class="form-control form-control-sm" placeholder="Tambah jenis dokumen..." required>
                        <button type="submit" class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-plus"></i> Tambah</button>
                    </form>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($listJenisDokumen as $jd): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e($jd['nama_dokumen']) ?></span>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalEditMaster" onclick="isiEditMaster('jenis_dokumen', <?= (int)$jd['id_jenis_dokumen'] ?>, '<?= e($jd['nama_dokumen']) ?>', 'Jenis Dokumen')"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="master_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus_master">
                                        <input type="hidden" name="tabel" value="jenis_dokumen">
                                        <input type="hidden" name="id" value="<?= (int)$jd['id_jenis_dokumen'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Hapus jenis dokumen ini?')"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            </li>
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
            <?= csrf_field() ?>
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

<!-- Modal Edit Pengguna & Reset Password -->
<div class="modal fade" id="modalEditPengguna" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="master_data.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_pengguna">
            <input type="hidden" name="id_pengguna" id="euId" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Akun & Reset Password</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" id="euUsername" class="form-control bg-light" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" id="euNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Peran *</label>
                    <select name="id_peran" id="euPeran" class="form-select" required>
                        <?php foreach ($listPeran as $r): ?>
                            <option value="<?= (int)$r['id_peran'] ?>"><?= e($r['nama_peran']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Reset Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password_baru" class="form-control" minlength="6" placeholder="Minimal 6 karakter...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Data Master -->
<div class="modal fade" id="modalEditMaster" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form class="modal-content" method="POST" action="master_data.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_master">
            <input type="hidden" name="tabel" id="emTabel" value="">
            <input type="hidden" name="id" id="emId" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="emTitle">Edit Data Master</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Nama Baru *</label>
                <input type="text" name="nama" id="emNama" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function isiEditUser(id, nama, username, idPeran) {
    document.getElementById('euId').value = id;
    document.getElementById('euUsername').value = username;
    document.getElementById('euNama').value = nama;
    document.getElementById('euPeran').value = idPeran;
}
function isiEditMaster(tabel, id, nama, label) {
    document.getElementById('emTabel').value = tabel;
    document.getElementById('emId').value = id;
    document.getElementById('emNama').value = nama;
    document.getElementById('emTitle').textContent = 'Edit ' + label;
}
</script>

<?php include 'includes/footer.php'; ?>
