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

// KPI 4: Menunggu Persetujuan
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

$pendingPerubahan = (int)$pdo->query(
    "SELECT COUNT(*) FROM permohonan_perubahan_data WHERE status = 'Menunggu Konfirmasi'"
)->fetchColumn();

$totalPending = $pendingPinjaman + $pendingPenarikan + $pendingPerubahan;

// Arus Kas Bulan Ini & Saldo Kas Keseluruhan
$kasBulanIni = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN arah = 'Masuk' THEN jumlah ELSE 0 END), 0) AS masuk,
        COALESCE(SUM(CASE WHEN arah = 'Keluar' THEN jumlah ELSE 0 END), 0) AS keluar
     FROM transaksi_kas
     WHERE YEAR(tanggal_transaksi) = YEAR(CURDATE()) AND MONTH(tanggal_transaksi) = MONTH(CURDATE())"
)->fetch();

$saldoKasTotal = (float)$pdo->query(
    "SELECT COALESCE(SUM(CASE WHEN arah = 'Masuk' THEN jumlah ELSE -jumlah END), 0) FROM transaksi_kas"
)->fetchColumn();

// Progres Simpanan Wajib periode terbaru & Angsuran Jatuh Tempo
$wajibStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN k.status = 'Lunas' THEN 1 ELSE 0 END) AS lunas,
            p.bulan, p.tahun
     FROM kewajiban_simpanan_wajib k
     JOIN periode p ON p.id_periode = k.id_periode
     WHERE k.id_periode = (SELECT id_periode FROM kewajiban_simpanan_wajib ORDER BY id_periode DESC LIMIT 1)
     GROUP BY p.bulan, p.tahun"
)->fetch();

$angsuranTerlambat = (int)$pdo->query(
    "SELECT COUNT(*) FROM jadwal_angsuran j
     JOIN pinjaman p ON p.id_pinjaman = j.id_pinjaman
     JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
     WHERE sp.nama_status = 'Berjalan' AND j.status <> 'Lunas' AND j.tanggal_jatuh_tempo < CURDATE()"
)->fetchColumn();

// Antrean Pengajuan Terbaru (pinjaman, penarikan, perubahan data)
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
     UNION ALL
     (SELECT ub.no_formulir AS no_formulir, a.nama_lengkap, 'Perubahan Data Anggota' AS jenis,
             0 AS nominal, ub.status AS status, ub.tanggal_permohonan AS tanggal,
             'perubahan_data.php' AS target_url
      FROM permohonan_perubahan_data ub
      JOIN anggota a ON a.id_anggota = ub.id_anggota
      WHERE ub.status = 'Menunggu Konfirmasi')
     ORDER BY tanggal DESC
     LIMIT 8"
)->fetchAll();

// 5 Transaksi Kas Terbaru
$kasTerbaru = $pdo->query(
    'SELECT tk.no_transaksi, tk.tanggal_transaksi, tk.arah, tk.jumlah, kk.nama_kategori
     FROM transaksi_kas tk
     JOIN kategori_kas kk ON kk.id_kategori_kas = tk.id_kategori_kas
     ORDER BY tk.id_transaksi_kas DESC LIMIT 5'
)->fetchAll();

$wajibTotal = (int)($wajibStats['total'] ?? 0);
$wajibLunas = (int)($wajibStats['lunas'] ?? 0);
$wajibPersen = $wajibTotal > 0 ? round(($wajibLunas / $wajibTotal) * 100) : 0;

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Dashboard Operasional Koperasi</h4>
        <p class="text-muted small mb-0">Ringkasan kinerja anggota, simpanan, pinjaman, dan arus kas secara real-time.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="pendaftaran_anggota.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Daftar Anggota</a>
        <a href="rekening_simpanan.php" class="btn btn-outline-success btn-sm"><i class="bi bi-wallet2 me-1"></i> Setoran</a>
        <a href="pengajuan_pinjaman.php" class="btn btn-outline-warning btn-sm text-dark"><i class="bi bi-file-earmark-plus me-1"></i> Ajukan Pinjaman</a>
        <a href="transaksi_kas.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-receipt me-1"></i> Buku Kas</a>
    </div>
</div>

<!-- Kartu Ringkasan Utama -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100">
            <small class="text-muted">Total Anggota Aktif</small>
            <h3 class="fw-bold text-primary mt-1"><?= number_format($totalAnggotaAktif, 0, ',', '.') ?></h3>
            <span class="text-success small"><i class="bi bi-arrow-up"></i> +<?= $anggotaBulanIni ?> bulan ini</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100">
            <small class="text-muted">Total Saldo Simpanan</small>
            <h3 class="fw-bold text-success mt-1"><?= rupiah($totalSaldoSimpanan) ?></h3>
            <span class="text-muted small">Pokok, Wajib & Sukarela</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100">
            <small class="text-muted">Pinjaman Aktif Berjalan</small>
            <h3 class="fw-bold text-warning mt-1"><?= rupiah($pinjamanAktif['total_sisa'] ?? 0) ?></h3>
            <span class="text-muted small"><?= (int)($pinjamanAktif['jml'] ?? 0) ?> rekening pinjaman</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm p-3 h-100">
            <small class="text-muted">Menunggu Persetujuan</small>
            <h3 class="fw-bold text-danger mt-1"><?= $totalPending ?> Berkas</h3>
            <span class="text-muted small"><?= $pendingPinjaman ?> Pinjaman, <?= $pendingPenarikan ?> Penarikan, <?= $pendingPerubahan ?> Ubah Data</span>
        </div>
    </div>
</div>

<!-- Baris 2: Arus Kas & Kesehatan Operasional -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="stat-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin text-primary me-1"></i> Arus Kas Bulan Ini (<?= e(nama_bulan((int)date('n')) . ' ' . date('Y')) ?>)</h6>
                <span class="badge bg-light text-dark border">Saldo Kas Total: <strong><?= rupiah($saldoKasTotal) ?></strong></span>
            </div>
            <div class="row g-3">
                <div class="col-sm-4">
                    <div class="p-3 rounded bg-success bg-opacity-10">
                        <small class="text-muted d-block">Kas Masuk</small>
                        <strong class="text-success fs-6"><?= rupiah($kasBulanIni['masuk'] ?? 0) ?></strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-3 rounded bg-danger bg-opacity-10">
                        <small class="text-muted d-block">Kas Keluar</small>
                        <strong class="text-danger fs-6"><?= rupiah($kasBulanIni['keluar'] ?? 0) ?></strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <?php $netKas = (float)($kasBulanIni['masuk'] ?? 0) - (float)($kasBulanIni['keluar'] ?? 0); ?>
                    <div class="p-3 rounded bg-primary bg-opacity-10">
                        <small class="text-muted d-block">Surplus / Defisit</small>
                        <strong class="<?= $netKas >= 0 ? 'text-primary' : 'text-danger' ?> fs-6"><?= rupiah($netKas) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="stat-card h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-activity text-primary me-1"></i> Kepatuhan Iuran & Angsuran</h6>
            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span>Simpanan Wajib <?= $wajibTotal > 0 ? '(' . e(nama_bulan((int)$wajibStats['bulan']) . ' ' . $wajibStats['tahun']) . ')' : '' ?></span>
                    <strong><?= $wajibLunas ?> / <?= $wajibTotal ?> Lunas (<?= $wajibPersen ?>%)</strong>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-success" style="width: <?= $wajibPersen ?>%"></div>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded <?= $angsuranTerlambat > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-light text-muted' ?> small">
                <span><i class="bi bi-exclamation-circle me-1"></i> Angsuran Lewat Jatuh Tempo</span>
                <a href="angsuran_pinjaman.php" class="fw-bold text-decoration-none <?= $angsuranTerlambat > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= $angsuranTerlambat ?> Jadwal
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Baris 3: Antrean & Transaksi Kas Terbaru -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3">Antrean Pengajuan Terbaru</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>No. Formulir</th>
                                <th>Nama Anggota</th>
                                <th>Jenis</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($antrean)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Tidak ada antrean pengajuan yang menunggu diproses.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($antrean as $row): ?>
                                    <tr>
                                        <td class="fw-semibold text-primary">
                                            <?= e($row['no_formulir']) ?>
                                            <br><small class="text-muted"><?= e($row['tanggal']) ?></small>
                                        </td>
                                        <td><?= e($row['nama_lengkap']) ?></td>
                                        <td><?= e($row['jenis']) ?></td>
                                        <td class="fw-semibold"><?= (float)$row['nominal'] > 0 ? rupiah($row['nominal']) : '-' ?></td>
                                        <td>
                                            <?php
                                            $badge = match ($row['status']) {
                                                'Menunggu Analisis', 'Menunggu Konfirmasi' => 'bg-warning text-dark',
                                                'Menunggu Keputusan' => 'bg-info text-dark',
                                                default => 'bg-secondary',
                                            };
                                            ?>
                                            <span class="badge <?= $badge ?>"><?= e($row['status']) ?></span>
                                        </td>
                                        <td class="text-end"><a href="<?= e($row['target_url']) ?>" class="btn btn-sm btn-primary py-0 px-2">Proses</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span>Transaksi Kas Terbaru</span>
                <a href="transaksi_kas.php" class="small text-decoration-none">Semua</a>
            </div>
            <div class="list-group list-group-flush small">
                <?php if (empty($kasTerbaru)): ?>
                    <div class="p-4 text-center text-muted">Belum ada transaksi kas.</div>
                <?php else: ?>
                    <?php foreach ($kasTerbaru as $kt): ?>
                        <?php $in = $kt['arah'] === 'Masuk'; ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <div>
                                <div class="fw-semibold"><?= e($kt['nama_kategori']) ?></div>
                                <small class="text-muted"><?= e($kt['no_transaksi']) ?> • <?= e($kt['tanggal_transaksi']) ?></small>
                            </div>
                            <span class="fw-bold <?= $in ? 'text-success' : 'text-danger' ?>">
                                <?= $in ? '+' : '-' ?><?= rupiah($kt['jumlah']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
