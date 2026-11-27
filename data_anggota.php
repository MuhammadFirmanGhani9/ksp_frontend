<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

// Aksi ubah status keanggotaan (Verifikasi / Aktifkan / Nonaktifkan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ubah_status') {
    $idAnggota = (int)($_POST['id_anggota'] ?? 0);
    $idStatusBaru = (int)($_POST['id_status_keanggotaan'] ?? 0);
    if ($idAnggota > 0 && $idStatusBaru > 0) {
        $upd = $pdo->prepare('UPDATE anggota SET id_status_keanggotaan = ?, updated_at = ? WHERE id_anggota = ?');
        $upd->execute([$idStatusBaru, now_ts(), $idAnggota]);
        set_flash('success', 'Status keanggotaan berhasil diperbarui.');
    }
    redirect_to('data_anggota.php');
}

// Filter pencarian & unit kerja
$q = trim((string)($_GET['q'] ?? ''));
$unitFilter = (int)($_GET['unit'] ?? 0);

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

// Ambil dokumen per anggota
$dokByAnggota = [];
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
}

$listUnitKerja = $pdo->query('SELECT id_unit_kerja, nama_unit FROM unit_kerja ORDER BY nama_unit')->fetchAll();
$listStatusKeanggotaan = $pdo->query('SELECT id_status_keanggotaan, nama_status FROM status_keanggotaan ORDER BY id_status_keanggotaan')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Anggota Koperasi</h4>
        <p class="text-muted small mb-0">Daftar seluruh anggota beserta status keanggotaan dan kelengkapan dokumen.</p>
    </div>
    <a href="pendaftaran_anggota.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Anggota Baru
    </a>
</div>

<div class="table-card">
    <form method="GET" action="data_anggota.php" class="p-3 border-bottom d-flex flex-wrap justify-content-between gap-2 bg-white">
        <div class="d-flex gap-2 flex-grow-1" style="max-width: 420px;">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Cari No. Anggota / NIK / Nama / NIP...">
            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-search"></i> Cari</button>
            <?php if ($q !== '' || $unitFilter > 0): ?>
                <a href="data_anggota.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
        <select name="unit" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="0">Semua Unit Kerja</option>
            <?php foreach ($listUnitKerja as $uk): ?>
                <option value="<?= (int)$uk['id_unit_kerja'] ?>" <?= $unitFilter === (int)$uk['id_unit_kerja'] ? 'selected' : '' ?>>
                    <?= e($uk['nama_unit']) ?>
                </option>
            <?php endforeach; ?>
        </select>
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

<!-- Modal Detail Anggota (dirender di luar tabel agar HTML valid) -->
<?php foreach ($listAnggota as $ang): ?>
    <?php $doks = $dokByAnggota[(int)$ang['id_anggota']] ?? []; ?>
    <div class="modal fade" id="modalDetail<?= (int)$ang['id_anggota'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Detail Profil: <?= e($ang['nama_lengkap']) ?> (<?= e($ang['no_anggota']) ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 small">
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
                    <hr>
                    <h6 class="small fw-bold mb-2">Dokumen Terlampir (Tabel <code>dokumen_anggota</code>)</h6>
                    <?php if (empty($doks)): ?>
                        <p class="small text-muted mb-3">Belum ada dokumen yang diunggah.</p>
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

                    <form method="POST" action="data_anggota.php" class="border-top pt-3 d-flex align-items-center justify-content-between gap-2">
                        <input type="hidden" name="action" value="ubah_status">
                        <input type="hidden" name="id_anggota" value="<?= (int)$ang['id_anggota'] ?>">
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
