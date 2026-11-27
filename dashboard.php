<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

// KPI 1: Total Anggota Aktif & Anggota baru bulan ini
$totalAnggotaAktif = (int)$pdo->query(
    "SELECT COUNT(*) FROM anggota a
     JOIN status_keanggotaan sk ON sk.id_status_keanggotaan = a.id_status_keanggotaan
     WHERE sk.nama_status = 'Aktif'"
)->fetchColumn();

$anggotaBulanIni = (int)$pdo->query(
    "SELECT COUNT(*) FROM anggota
     WHERE YEAR(tanggal_aktif) = YEAR(CURDATE()) AND MONTH(tanggal_aktif) = MONTH(CURDATE())"
)->fetchColumn();

// KPI 2: Total Saldo Simpanan
$totalSaldoSimpanan = (float)$pdo->query(
    "SELECT COALESCE(SUM(saldo), 0) FROM rekening_simpanan WHERE status = 'Aktif'"
)->fetchColumn();

// KPI 3: Pinjaman Aktif Berjalan
$pinjamanAktif = $pdo->query(
    "SELECT COUNT(*) AS jml, COALESCE(SUM(p.sisa_pokok), 0) AS total_sisa
     FROM pinjaman p
     JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
     WHERE sp.nama_status = 'Berjalan'"
)->fetch();

// KPI 4: Menunggu Persetujuan (Pengajuan Pinjaman + Penarikan Simpanan + Perubahan Data)
$pendingPinjaman = (int)$pdo->query(
    "SELECT COUNT(*) FROM pengajuan_pinjaman pp
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
     WHERE sp.nama_status IN ('Menunggu Analisis', 'Menunggu Keputusan')"
)->fetchColumn();

$pendingPenarikan = (int)$pdo->query(
    "SELECT COUNT(*) FROM permintaan_penarikan pk
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pk.id_status_pengajuan
     WHERE sp.nama_status IN ('Menunggu Analisis', 'Menunggu Keputusan')"
)->fetchColumn();

$totalPending = $pendingPinjaman + $pendingPenarikan;

// Antrean Pengajuan Terbaru (gabungan pinjaman & penarikan)
$antrean = $pdo->query(
    "(SELECT pp.no_pengajuan AS no_formulir, a.nama_lengkap, 'Pengajuan Pinjaman' AS jenis,
             pp.jumlah_diminta AS nominal, sp.nama_status AS status, pp.tanggal_pengajuan AS tanggal,
             CASE WHEN sp.nama_status = 'Menunggu Analisis' THEN CONCAT('analisis_pinjaman.php?id=', pp.id_pengajuan)
                  ELSE 'keputusan_pinjaman.php' END AS target_url
      FROM pengajuan_pinjaman pp
      JOIN anggota a ON a.id_anggota = pp.id_anggota
      JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
      WHERE sp.nama_status IN ('Menunggu Analisis', 'Menunggu Keputusan'))
     UNION ALL
     (SELECT pk.no_permintaan AS no_formulir, a.nama_lengkap, CONCAT('Penarikan ', js.nama_simpanan) AS jenis,
             pk.jumlah_diminta AS nominal, sp.nama_status AS status, pk.tanggal_permintaan AS tanggal,
             'penarikan_simpanan.php' AS target_url
      FROM permintaan_penarikan pk
      JOIN rekening_simpanan rs ON rs.id_rekening = pk.id_rekening
      JOIN anggota a ON a.id_anggota = rs.id_anggota
      JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
      JOIN status_pengajuan sp ON sp.id_status_pengajuan = pk.id_status_pengajuan
      WHERE sp.nama_status IN ('Menunggu Analisis', 'Menunggu Keputusan', 'Ditunda'))
     ORDER BY tanggal DESC
     LIMIT 10"
)->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<h4 class="fw-bold mb-4">Dashboard Operasional Koperasi</h4>

<!-- Kartu Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Total Anggota Aktif</small>
            <h3 class="fw-bold text-primary mt-1"><?= number_format($totalAnggotaAktif, 0, ',', '.') ?></h3>
            <span class="text-success small"><i class="bi bi-arrow-up"></i> +<?= $anggotaBulanIni ?> bulan ini</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Total Saldo Simpanan</small>
            <h3 class="fw-bold text-success mt-1"><?= rupiah($totalSaldoSimpanan) ?></h3>
            <span class="text-muted small">Pokok, Wajib & Sukarela</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Pinjaman Aktif Berjalan</small>
            <h3 class="fw-bold text-warning mt-1"><?= rupiah($pinjamanAktif['total_sisa'] ?? 0) ?></h3>
            <span class="text-muted small"><?= (int)($pinjamanAktif['jml'] ?? 0) ?> rekening pinjaman</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Menunggu Persetujuan</small>
            <h3 class="fw-bold text-danger mt-1"><?= $totalPending ?> Berkas</h3>
            <span class="text-muted small"><?= $pendingPinjaman ?> Pinjaman & <?= $pendingPenarikan ?> Penarikan</span>
        </div>
    </div>
</div>

<!-- Tabel Antrean Tugas Terbaru -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3">Antrean Pengajuan Terbaru</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Formulir</th>
                        <th>Tanggal</th>
                        <th>Nama Anggota</th>
                        <th>Jenis Pengajuan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($antrean)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Tidak ada antrean pengajuan yang menunggu diproses.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($antrean as $row): ?>
                            <tr>
                                <td class="fw-semibold text-primary"><?= e($row['no_formulir']) ?></td>
                                <td><?= e($row['tanggal']) ?></td>
                                <td><?= e($row['nama_lengkap']) ?></td>
                                <td><?= e($row['jenis']) ?></td>
                                <td class="fw-semibold"><?= rupiah($row['nominal']) ?></td>
                                <td>
                                    <?php
                                    $badge = match ($row['status']) {
                                        'Menunggu Analisis' => 'bg-warning text-dark',
                                        'Menunggu Keputusan' => 'bg-info text-dark',
                                        default => 'bg-secondary',
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= e($row['status']) ?></span>
                                </td>
                                <td><a href="<?= e($row['target_url']) ?>" class="btn btn-sm btn-primary">Proses</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
