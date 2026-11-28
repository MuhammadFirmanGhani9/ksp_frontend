<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('data_anggota.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'ubah_status') {
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);
        $idStatusBaru = (int)($_POST['id_status_keanggotaan'] ?? 0);
        if ($idAnggota > 0 && $idStatusBaru > 0) {
            $pdo->prepare('UPDATE anggota SET id_status_keanggotaan = ?, updated_at = ? WHERE id_anggota = ?')
                ->execute([$idStatusBaru, now_ts(), $idAnggota]);
            set_flash('success', 'Status keanggotaan berhasil diperbarui.');
        }
        redirect_to('data_anggota.php');
    }

    if ($action === 'upload_dokumen') {
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);
        $idJenisDok = (int)($_POST['id_jenis_dokumen'] ?? 0);
        try {
            if ($idAnggota <= 0 || $idJenisDok <= 0 || empty($_FILES['file_dokumen']['name'])) {
                throw new RuntimeException('Pilih jenis dokumen dan berkas yang akan diunggah.');
            }
            $savedPath = handle_upload($_FILES['file_dokumen'], 'dokumen_anggota');
            if ($savedPath) {
                $ts = now_ts();
                $pdo->prepare(
                    'INSERT INTO dokumen_anggota (id_anggota, id_jenis_dokumen, path_file, tanggal_upload, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$idAnggota, $idJenisDok, $savedPath, today_date(), $ts, $ts]);
                set_flash('success', 'Dokumen anggota berhasil diunggah.');
            }
        } catch (Throwable $e) {
            set_flash('danger', 'Gagal mengunggah dokumen: ' . $e->getMessage());
        }
        redirect_to('data_anggota.php');
    }
}

// Filter pencarian, unit kerja, dan status keanggotaan
$q = trim((string)($_GET['q'] ?? ''));
$unitFilter = (int)($_GET['unit'] ?? 0);
$statusFilter = (int)($_GET['status'] ?? 0);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(a.no_anggota LIKE ? OR a.nik LIKE ? OR a.nama_lengkap LIKE ? OR a.nip_id_karyawan LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($unitFilter > 0) {
    $where[] = 'a.id_unit_kerja = ?';
    $params[] = $unitFilter;
}
if ($statusFilter > 0) {
    $where[] = 'a.id_status_keanggotaan = ?';
    $params[] = $statusFilter;
}

$sql = 'SELECT a.*, uk.nama_unit, pk.nama_pekerjaan, sp.nama_status AS status_perkawinan, sk.nama_status AS status_keanggotaan
        FROM anggota a
        JOIN unit_kerja uk ON uk.id_unit_kerja = a.id_unit_kerja
        JOIN pekerjaan pk ON pk.id_pekerjaan = a.id_pekerjaan
        JOIN status_perkawinan sp ON sp.id_status_perkawinan = a.id_status_perkawinan
        JOIN status_keanggotaan sk ON sk.id_status_keanggotaan = a.id_status_keanggotaan';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.id_anggota DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listAnggota = $stmt->fetchAll();

// Export CSV jika diminta
if (($_GET['export'] ?? '') === 'csv') {
    $rows = [];
    foreach ($listAnggota as $a) {
        $rows[] = [
            $a['no_anggota'], $a['nik'], $a['nama_lengkap'], $a['jenis_kelamin'],
            $a['nama_unit'], $a['nama_pekerjaan'], $a['nip_id_karyawan'],
            $a['no_hp'], $a['email'], $a['penghasilan_per_bulan'], $a['status_keanggotaan'], $a['tanggal_aktif'],
        ];
    }
    export_csv(
        'data_anggota_' . date('Ymd') . '.csv',
        ['No. Anggota', 'NIK', 'Nama Lengkap', 'JK', 'Unit Kerja', 'Pekerjaan', 'NIP', 'No. HP', 'Email', 'Penghasilan', 'Status', 'Tanggal Aktif'],
        $rows
    );
}

// Ambil dokumen, saldo simpanan, dan pinjaman aktif per anggota
$dokByAnggota = [];
$saldoByAnggota = [];
$pinjamanByAnggota = [];
if (!empty($listAnggota)) {
    $ids = array_column($listAnggota, 'id_anggota');
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stmtDok = $pdo->prepare(
        "SELECT d.*, jd.nama_dokumen
         FROM dokumen_anggota d
         JOIN jenis_dokumen jd ON jd.id_jenis_dokumen = d.id_jenis_dokumen
         WHERE d.id_anggota IN ({$in})
         ORDER BY d.id_dokumen DESC"
    );
    $stmtDok->execute($ids);
    foreach ($stmtDok->fetchAll() as $dok) {
        $dokByAnggota[(int)$dok['id_anggota']][] = $dok;
    }

    $stmtRek = $pdo->prepare(
        "SELECT rs.id_anggota, js.nama_simpanan, rs.saldo
         FROM rekening_simpanan rs
         JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
         WHERE rs.id_anggota IN ({$in}) AND rs.status = 'Aktif'"
    );
    $stmtRek->execute($ids);
    foreach ($stmtRek->fetchAll() as $rk) {
        $saldoByAnggota[(int)$rk['id_anggota']][] = $rk;
    }

    $stmtPin = $pdo->prepare(
        "SELECT p.id_anggota, p.no_pinjaman, p.sisa_pokok, sp.nama_status
         FROM pinjaman p
         JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
         WHERE p.id_anggota IN ({$in}) AND sp.nama_status IN ('Menunggu Pencairan', 'Berjalan')"
    );
    $stmtPin->execute($ids);
    foreach ($stmtPin->fetchAll() as $pn) {
        $pinjamanByAnggota[(int)$pn['id_anggota']][] = $pn;
    }
}

$listUnitKerja = $pdo->query('SELECT id_unit_kerja, nama_unit FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listStatusKeanggotaan = $pdo->query('SELECT id_status_keanggotaan, nama_status FROM status_keanggotaan ORDER BY id_status_keanggotaan')->fetchAll();
$listJenisDokumen = $pdo->query('SELECT id_jenis_dokumen, nama_dokumen FROM jenis_dokumen ORDER BY id_jenis_dokumen')->fetchAll();

// Khusus akun admin: ambil juga seluruh akun user terdaftar di tabel pengguna agar user baru langsung terlihat
$listAkunTerdaftar = [];
if (is_super_admin()) {
    $listAkunTerdaftar = $pdo->query(
        'SELECT p.id_pengguna, p.username, p.nama_lengkap, p.aktif, p.created_at, r.nama_peran,
                (SELECT a.no_anggota FROM anggota a WHERE LOWER(a.nama_lengkap) = LOWER(p.nama_lengkap) LIMIT 1) AS matched_no_anggota
         FROM pengguna p
         JOIN peran r ON r.id_peran = p.id_peran
         ORDER BY p.id_pengguna DESC'
    )->fetchAll();
}

$exportQuery = http_build_query(array_filter([
    'q'      => $q,
    'unit'   => $unitFilter ?: null,
    'status' => $statusFilter ?: null,
    'export' => 'csv',
]));

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Anggota Koperasi</h4>
        <p class="text-muted small mb-0">Daftar seluruh anggota beserta saldo simpanan, pinjaman aktif, dan kelengkapan dokumen.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="data_anggota.php?<?= e($exportQuery) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
        <a href="pendaftaran_anggota.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Anggota Baru
        </a>
    </div>
</div>

<?php if (is_super_admin()): ?>
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAnggotaKsp">
            <i class="bi bi-people me-1"></i> Data Anggota Koperasi <span class="badge bg-primary ms-1"><?= count($listAnggota) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAkunUser">
            <i class="bi bi-person-badge me-1"></i> Akun User Terdaftar <span class="badge bg-info text-dark ms-1"><?= count($listAkunTerdaftar) ?></span>
        </button>
    </li>
</ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="tabAnggotaKsp">
<?php endif; ?>

<div class="table-card">
    <form method="GET" action="data_anggota.php" class="p-3 border-bottom d-flex flex-wrap justify-content-between gap-2 bg-white">
        <div class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Cari No. Anggota / NIK / Nama / NIP...">
            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-search"></i> Cari</button>
            <?php if ($q !== '' || $unitFilter > 0 || $statusFilter > 0): ?>
                <a href="data_anggota.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <select name="unit" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="0">Semua Unit Kerja</option>
                <?php foreach ($listUnitKerja as $uk): ?>
                    <option value="<?= (int)$uk['id_unit_kerja'] ?>" <?= $unitFilter === (int)$uk['id_unit_kerja'] ? 'selected' : '' ?>>
                        <?= e($uk['nama_unit']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="0">Semua Status</option>
                <?php foreach ($listStatusKeanggotaan as $sk): ?>
                    <option value="<?= (int)$sk['id_status_keanggotaan'] ?>" <?= $statusFilter === (int)$sk['id_status_keanggotaan'] ? 'selected' : '' ?>>
                        <?= e($sk['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama Lengkap & NIK</th>
                    <th>Unit Kerja / NIP</th>
                    <th>Penghasilan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listAnggota)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada data anggota yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listAnggota as $ang): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= e($ang['no_anggota']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($ang['nama_lengkap']) ?></div>
                                <small class="text-muted">NIK: <?= e($ang['nik']) ?></small>
                            </td>
                            <td>
                                <div><?= e($ang['nama_unit']) ?></div>
                                <small class="text-muted">NIP: <?= e($ang['nip_id_karyawan']) ?></small>
                            </td>
                            <td><?= rupiah($ang['penghasilan_per_bulan']) ?></td>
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
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetail<?= (int)$ang['id_anggota'] ?>">
                                    <i class="bi bi-eye"></i> Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (is_super_admin()): ?>
</div>
<div class="tab-pane fade" id="tabAkunUser">
    <div class="table-card">
        <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold small">Seluruh Akun User Terdaftar (Tabel <code>pengguna</code> — Terbaru di Atas)</span>
            <a href="admin.php" class="btn btn-sm btn-dark"><i class="bi bi-shield-lock-fill text-warning me-1"></i> Kelola Lengkap di Panel Admin</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Status Anggota</th>
                        <th>Status Akun</th>
                        <th>Waktu Daftar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listAkunTerdaftar as $ak): ?>
                        <tr>
                            <td class="text-muted small">#<?= (int)$ak['id_pengguna'] ?></td>
                            <td class="fw-semibold"><?= e($ak['nama_lengkap']) ?></td>
                            <td><code><?= e($ak['username']) ?></code></td>
                            <td><span class="badge <?= $ak['nama_peran'] === 'Admin' ? 'bg-dark' : 'bg-primary' ?>"><?= e($ak['nama_peran']) ?></span></td>
                            <td class="small">
                                <?php if (!empty($ak['matched_no_anggota'])): ?>
                                    <span class="badge bg-success-subtle text-success border"><?= e($ak['matched_no_anggota']) ?></span>
                                <?php else: ?>
                                    <a href="admin.php" class="text-decoration-none small">Belum terdaftar anggota &rarr;</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= (int)$ak['aktif'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= (int)$ak['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= e($ak['created_at'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<?php endif; ?>

<!-- Modal Detail Anggota -->
<?php foreach ($listAnggota as $ang): ?>
    <?php
    $idA = (int)$ang['id_anggota'];
    $doks = $dokByAnggota[$idA] ?? [];
    $reks = $saldoByAnggota[$idA] ?? [];
    $pins = $pinjamanByAnggota[$idA] ?? [];
    $totalSimpAng = array_sum(array_map(fn($r) => (float)$r['saldo'], $reks));
    ?>
    <div class="modal fade" id="modalDetail<?= $idA ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Detail Profil: <?= e($ang['nama_lengkap']) ?> (<?= e($ang['no_anggota']) ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 small mb-3">
                        <div class="col-md-6"><strong>NIK:</strong> <?= e($ang['nik']) ?></div>
                        <div class="col-md-6"><strong>TTL:</strong> <?= e($ang['tempat_lahir']) ?>, <?= e($ang['tanggal_lahir']) ?></div>
                        <div class="col-md-6"><strong>Jenis Kelamin:</strong> <?= $ang['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki' ?></div>
                        <div class="col-md-6"><strong>Status Perkawinan:</strong> <?= e($ang['status_perkawinan']) ?></div>
                        <div class="col-md-6"><strong>No. HP:</strong> <?= e($ang['no_hp']) ?></div>
                        <div class="col-md-6"><strong>Email:</strong> <?= e($ang['email']) ?></div>
                        <div class="col-md-6"><strong>Pekerjaan:</strong> <?= e($ang['nama_pekerjaan']) ?></div>
                        <div class="col-md-6"><strong>Unit Kerja:</strong> <?= e($ang['nama_unit']) ?> (<?= e($ang['nip_id_karyawan']) ?>)</div>
                        <div class="col-md-6"><strong>Penghasilan:</strong> <?= rupiah($ang['penghasilan_per_bulan']) ?></div>
                        <div class="col-md-6"><strong>Tanggal Aktif:</strong> <?= e($ang['tanggal_aktif']) ?></div>
                        <div class="col-12"><strong>Alamat:</strong> <?= e($ang['alamat']) ?></div>
                    </div>

                    <!-- Ringkasan Portofolio Simpan Pinjam Anggota -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border small h-100">
                                <div class="fw-bold text-success mb-1">Portofolio Simpanan (Total: <?= rupiah($totalSimpAng) ?>)</div>
                                <?php if (empty($reks)): ?>
                                    <span class="text-muted">Belum memiliki rekening simpanan.</span>
                                <?php else: ?>
                                    <?php foreach ($reks as $rk): ?>
                                        <div class="d-flex justify-content-between">
                                            <span><?= e($rk['nama_simpanan']) ?></span>
                                            <strong><?= rupiah($rk['saldo']) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border small h-100">
                                <div class="fw-bold text-primary mb-1">Pinjaman Aktif</div>
                                <?php if (empty($pins)): ?>
                                    <span class="text-muted">Tidak memiliki pinjaman berjalan.</span>
                                <?php else: ?>
                                    <?php foreach ($pins as $pn): ?>
                                        <div class="d-flex justify-content-between">
                                            <span><?= e($pn['no_pinjaman']) ?> (<?= e($pn['nama_status']) ?>)</span>
                                            <strong class="text-danger">Sisa <?= rupiah($pn['sisa_pokok']) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h6 class="small fw-bold mb-2">Dokumen Terlampir (Tabel <code>dokumen_anggota</code>)</h6>
                    <?php if (empty($doks)): ?>
                        <p class="small text-muted mb-2">Belum ada dokumen yang diunggah.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php foreach ($doks as $dok): ?>
                                <a href="<?= e($dok['path_file']) ?>" target="_blank" class="badge bg-light text-dark border p-2 text-decoration-none">
                                    <i class="bi bi-file-earmark-check text-success me-1"></i>
                                    <?= e($dok['nama_dokumen']) ?> (<?= e($dok['tanggal_upload']) ?>)
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Upload Dokumen Susulan -->
                    <form method="POST" action="data_anggota.php" enctype="multipart/form-data" class="row g-2 align-items-center bg-light p-2 rounded border mb-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload_dokumen">
                        <input type="hidden" name="id_anggota" value="<?= $idA ?>">
                        <div class="col-md-4">
                            <select name="id_jenis_dokumen" class="form-select form-select-sm" required>
                                <?php foreach ($listJenisDokumen as $jd): ?>
                                    <option value="<?= (int)$jd['id_jenis_dokumen'] ?>"><?= e($jd['nama_dokumen']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="file" name="file_dokumen" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                        </div>
                    </form>

                    <!-- Ubah Status Keanggotaan -->
                    <form method="POST" action="data_anggota.php" class="border-top pt-3 d-flex align-items-center justify-content-between gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="ubah_status">
                        <input type="hidden" name="id_anggota" value="<?= $idA ?>">
                        <div class="d-flex align-items-center gap-2">
                            <label class="small fw-semibold mb-0">Ubah Status:</label>
                            <select name="id_status_keanggotaan" class="form-select form-select-sm w-auto">
                                <?php foreach ($listStatusKeanggotaan as $sk): ?>
                                    <option value="<?= (int)$sk['id_status_keanggotaan'] ?>" <?= (int)$ang['id_status_keanggotaan'] === (int)$sk['id_status_keanggotaan'] ? 'selected' : '' ?>>
                                        <?= e($sk['nama_status']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Simpan Status</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include 'includes/footer.php'; ?>
