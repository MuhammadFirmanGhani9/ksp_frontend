<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

/**
 * Helper internal: proses realisasi 1 baris detail_potongan_gaji (dalam transaksi aktif).
 */
function proses_realisasi_detail(PDO $pdo, array $det, float $jumlahTerpotong, string $tanggalTerima, string $alasan, ?string $pathBukti): string
{
    $idDetail = (int)$det['id_detail_potongan'];
    $tagihan = (float)$det['jumlah_tagihan'];
    $statusHasil = $jumlahTerpotong >= $tagihan ? 'Penuh' : ($jumlahTerpotong > 0 ? 'Sebagian' : 'Gagal');
    $ts = now_ts();
    $ym = date('Ym', strtotime($tanggalTerima));

    $pdo->prepare(
        'INSERT INTO hasil_potongan_gaji (id_detail_potongan, tanggal_terima, jumlah_terpotong, status, keterangan, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$idDetail, $tanggalTerima, $jumlahTerpotong, $statusHasil, $alasan !== '' ? $alasan : null, $ts, $ts]);
    $idHasil = (int)$pdo->lastInsertId();

    $noBukti = generate_code($pdo, 'bukti_potongan_gaji', 'no_bukti', "BPG-{$ym}-", 4);
    $pdo->prepare(
        'INSERT INTO bukti_potongan_gaji (no_bukti, id_hasil_potongan, tanggal_bukti, path_file, id_pengguna_petugas, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$noBukti, $idHasil, $tanggalTerima, $pathBukti, current_user_id(), $ts, $ts]);

    if ($jumlahTerpotong > 0) {
        $idMetodePotong = get_or_create_ref($pdo, 'metode_pembayaran', 'id_metode_pembayaran', 'nama_metode', 'Potong Gaji');
        $idKatKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Realisasi Potongan Gaji', ['arus' => 'Masuk']);
        $ketKas = "Potongan Gaji ({$det['jenis_tagihan']}) - {$det['nama_lengkap']} ({$noBukti})";
        $kas = create_kas_and_kuitansi($pdo, $tanggalTerima, 'Masuk', $idKatKas, $idMetodePotong, $jumlahTerpotong, $ketKas, current_user_id());

        if ($statusHasil === 'Penuh') {
            if ($det['jenis_tagihan'] === 'Simpanan Wajib') {
                $pdo->prepare("UPDATE kewajiban_simpanan_wajib SET status = 'Lunas', updated_at = ? WHERE id_kewajiban = ?")
                    ->execute([$ts, (int)$det['id_referensi_tagihan']]);

                $idJenisWajib = get_or_create_ref($pdo, 'jenis_simpanan', 'id_jenis_simpanan', 'nama_simpanan', 'Simpanan Wajib');
                $rek = get_or_create_rekening($pdo, (int)$det['id_anggota'], $idJenisWajib, true);
                $sBefore = (float)$rek['saldo'];
                $sAfter = $sBefore + $jumlahTerpotong;
                $noTrxSmp = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', "SMP-{$ym}-", 4);
                $pdo->prepare(
                    'INSERT INTO transaksi_simpanan (no_transaksi_simpanan, id_rekening, jenis_mutasi, tanggal_transaksi, jumlah, saldo_sebelum, saldo_sesudah, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$noTrxSmp, (int)$rek['id_rekening'], 'Setoran', $tanggalTerima, $jumlahTerpotong, $sBefore, $sAfter, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);
                $pdo->prepare('UPDATE rekening_simpanan SET saldo = ?, updated_at = ? WHERE id_rekening = ?')
                    ->execute([$sAfter, $ts, (int)$rek['id_rekening']]);
            } elseif ($det['jenis_tagihan'] === 'Angsuran Pinjaman') {
                $stJ = $pdo->prepare('SELECT j.*, p.sisa_pokok FROM jadwal_angsuran j JOIN pinjaman p ON p.id_pinjaman = j.id_pinjaman WHERE j.id_jadwal = ? FOR UPDATE');
                $stJ->execute([(int)$det['id_referensi_tagihan']]);
                if ($jdw = $stJ->fetch()) {
                    $noBayar = generate_code($pdo, 'pembayaran_angsuran', 'no_pembayaran', "ANGS-{$ym}-", 4);
                    $pdo->prepare(
                        'INSERT INTO pembayaran_angsuran (no_pembayaran, id_jadwal, tanggal_bayar, jumlah_bayar, id_metode_pembayaran, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$noBayar, (int)$jdw['id_jadwal'], $tanggalTerima, $jumlahTerpotong, $idMetodePotong, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);
                    $pdo->prepare("UPDATE jadwal_angsuran SET status = 'Lunas', updated_at = ? WHERE id_jadwal = ?")
                        ->execute([$ts, (int)$jdw['id_jadwal']]);
                    $idPin = (int)$jdw['id_pinjaman'];
                    $sisaBaru = max(0, round((float)$jdw['sisa_pokok'] - (float)$jdw['pokok_tagihan'], 2));
                    $belum = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_angsuran WHERE id_pinjaman = {$idPin} AND status <> 'Lunas'")->fetchColumn();
                    if ($belum === 0 || $sisaBaru <= 0) {
                        $idStLunas = get_or_create_ref($pdo, 'status_pinjaman', 'id_status_pinjaman', 'nama_status', 'Lunas');
                        $pdo->prepare('UPDATE pinjaman SET sisa_pokok = 0, id_status_pinjaman = ?, updated_at = ? WHERE id_pinjaman = ?')
                            ->execute([$idStLunas, $ts, $idPin]);
                    } else {
                        $pdo->prepare('UPDATE pinjaman SET sisa_pokok = ?, updated_at = ? WHERE id_pinjaman = ?')
                            ->execute([$sisaBaru, $ts, $idPin]);
                    }
                }
            }
        }
    }

    return $noBukti;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('potongan_gaji.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'susun') {
        $bulan = (int)($_POST['bulan'] ?? (int)date('n'));
        $tahun = (int)($_POST['tahun'] ?? (int)date('Y'));

        try {
            $pdo->beginTransaction();

            $idPeriode = get_or_create_periode($pdo, $bulan, $tahun);
            $ym = sprintf('%04d%02d', $tahun, $bulan);
            $noDaftar = generate_code($pdo, 'daftar_potongan_gaji', 'no_daftar', "PTG-{$ym}-", 2);
            $ts = now_ts();
            $today = today_date();

            $pdo->prepare(
                'INSERT INTO daftar_potongan_gaji (no_daftar, id_periode, tanggal_buat, id_pengguna_pembuat, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noDaftar, $idPeriode, $today, current_user_id(), 'Tersusun', $ts, $ts]);
            $idDaftar = (int)$pdo->lastInsertId();

            $stmtDet = $pdo->prepare(
                'INSERT INTO detail_potongan_gaji (id_daftar_potongan, id_anggota, jenis_tagihan, id_referensi_tagihan, jumlah_tagihan, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $count = 0;

            $stWajib = $pdo->prepare(
                "SELECT id_kewajiban, id_anggota, jumlah_tagihan
                 FROM kewajiban_simpanan_wajib
                 WHERE id_periode = ? AND status <> 'Lunas'"
            );
            $stWajib->execute([$idPeriode]);
            foreach ($stWajib->fetchAll() as $w) {
                $stmtDet->execute([$idDaftar, (int)$w['id_anggota'], 'Simpanan Wajib', (int)$w['id_kewajiban'], (float)$w['jumlah_tagihan'], $ts, $ts]);
                $count++;
            }

            $stAngs = $pdo->prepare(
                "SELECT j.id_jadwal, p.id_anggota, j.total_tagihan
                 FROM jadwal_angsuran j
                 JOIN pinjaman p ON p.id_pinjaman = j.id_pinjaman
                 JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
                 WHERE sp.nama_status = 'Berjalan'
                   AND j.status <> 'Lunas'
                   AND YEAR(j.tanggal_jatuh_tempo) = ?
                   AND MONTH(j.tanggal_jatuh_tempo) = ?"
            );
            $stAngs->execute([$tahun, $bulan]);
            foreach ($stAngs->fetchAll() as $a) {
                $stmtDet->execute([$idDaftar, (int)$a['id_anggota'], 'Angsuran Pinjaman', (int)$a['id_jadwal'], (float)$a['total_tagihan'], $ts, $ts]);
                $count++;
            }

            $pdo->commit();
            set_flash('success', "Daftar potongan gaji {$noDaftar} berhasil disusun dengan {$count} item tagihan.");
            redirect_to('potongan_gaji.php?daftar=' . $idDaftar);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menyusun daftar potongan gaji: ' . $e->getMessage());
            redirect_to('potongan_gaji.php');
        }
    }

    if ($action === 'realisasi') {
        $idDetail = (int)($_POST['id_detail_potongan'] ?? 0);
        $jumlahTerpotong = (float)($_POST['potongan_terealisasi'] ?? 0);
        $tanggalTerima = trim((string)($_POST['tanggal_realisasi'] ?? today_date()));
        $alasan = trim((string)($_POST['alasan_tidak_terpotong'] ?? ''));

        if ($idDetail <= 0 || $jumlahTerpotong < 0) {
            set_flash('danger', 'Data realisasi potongan gaji tidak valid.');
            redirect_to('potongan_gaji.php');
        }

        try {
            $pdo->beginTransaction();

            $stDet = $pdo->prepare(
                'SELECT d.*, a.nama_lengkap, df.id_daftar_potongan
                 FROM detail_potongan_gaji d
                 JOIN anggota a ON a.id_anggota = d.id_anggota
                 JOIN daftar_potongan_gaji df ON df.id_daftar_potongan = d.id_daftar_potongan
                 WHERE d.id_detail_potongan = ? FOR UPDATE'
            );
            $stDet->execute([$idDetail]);
            $det = $stDet->fetch();
            if (!$det) {
                throw new RuntimeException('Detail tagihan potongan gaji tidak ditemukan.');
            }

            $pathBukti = !empty($_FILES['file_bukti']['name']) ? handle_upload($_FILES['file_bukti'], 'bukti_potongan') : null;
            $noBukti = proses_realisasi_detail($pdo, $det, $jumlahTerpotong, $tanggalTerima, $alasan, $pathBukti);

            $pdo->commit();
            set_flash('success', "Realisasi potongan gaji untuk {$det['nama_lengkap']} berhasil disimpan dengan bukti {$noBukti}.");
            redirect_to('potongan_gaji.php?daftar=' . (int)$det['id_daftar_potongan']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menyimpan realisasi potongan gaji: ' . $e->getMessage());
            redirect_to('potongan_gaji.php');
        }
    }

    if ($action === 'realisasi_semua') {
        $idDaftar = (int)($_POST['id_daftar_potongan'] ?? 0);
        try {
            $pdo->beginTransaction();

            $stPending = $pdo->prepare(
                "SELECT d.*, a.nama_lengkap
                 FROM detail_potongan_gaji d
                 JOIN anggota a ON a.id_anggota = d.id_anggota
                 WHERE d.id_daftar_potongan = ?
                   AND NOT EXISTS (
                       SELECT 1 FROM hasil_potongan_gaji h
                       WHERE h.id_detail_potongan = d.id_detail_potongan AND h.status = 'Penuh'
                   )"
            );
            $stPending->execute([$idDaftar]);
            $items = $stPending->fetchAll();

            $count = 0;
            foreach ($items as $det) {
                proses_realisasi_detail($pdo, $det, (float)$det['jumlah_tagihan'], today_date(), 'Realisasi massal payroll', null);
                $count++;
            }

            $pdo->prepare("UPDATE daftar_potongan_gaji SET status = 'Selesai', updated_at = ? WHERE id_daftar_potongan = ?")
                ->execute([now_ts(), $idDaftar]);

            $pdo->commit();
            set_flash('success', "Realisasi massal selesai: {$count} tagihan potongan gaji berhasil dilunasi penuh.");
            redirect_to('potongan_gaji.php?daftar=' . $idDaftar);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal memproses realisasi massal: ' . $e->getMessage());
            redirect_to('potongan_gaji.php');
        }
    }
}

$listDaftar = $pdo->query(
    'SELECT df.*, p.bulan, p.tahun
     FROM daftar_potongan_gaji df
     JOIN periode p ON p.id_periode = df.id_periode
     ORDER BY df.id_daftar_potongan DESC'
)->fetchAll();

$selectedDaftarId = (int)($_GET['daftar'] ?? (!empty($listDaftar) ? (int)$listDaftar[0]['id_daftar_potongan'] : 0));

$listDetail = [];
if ($selectedDaftarId > 0) {
    $stDet = $pdo->prepare(
        'SELECT d.*, a.no_anggota, a.nama_lengkap, a.nip_id_karyawan,
                h.id_hasil_potongan, h.jumlah_terpotong, h.status AS status_hasil, h.tanggal_terima, h.keterangan,
                b.no_bukti, b.path_file
         FROM detail_potongan_gaji d
         JOIN anggota a ON a.id_anggota = d.id_anggota
         LEFT JOIN hasil_potongan_gaji h ON h.id_hasil_potongan = (
             SELECT MAX(h2.id_hasil_potongan) FROM hasil_potongan_gaji h2 WHERE h2.id_detail_potongan = d.id_detail_potongan
         )
         LEFT JOIN bukti_potongan_gaji b ON b.id_hasil_potongan = h.id_hasil_potongan
         WHERE d.id_daftar_potongan = ?
         ORDER BY a.nama_lengkap ASC, d.jenis_tagihan ASC'
    );
    $stDet->execute([$selectedDaftarId]);
    $listDetail = $stDet->fetchAll();
}

if (($_GET['export'] ?? '') === 'csv' && $selectedDaftarId > 0) {
    $rows = [];
    foreach ($listDetail as $d) {
        $rows[] = [
            $d['no_anggota'], $d['nip_id_karyawan'], $d['nama_lengkap'],
            $d['jenis_tagihan'], $d['jumlah_tagihan'], $d['jumlah_terpotong'] ?? 0,
            $d['status_hasil'] ?? 'Belum Direalisasi', $d['no_bukti'] ?? '-',
        ];
    }
    export_csv(
        'potongan_gaji_batch_' . $selectedDaftarId . '_' . date('Ymd') . '.csv',
        ['No. Anggota', 'NIP', 'Nama Anggota', 'Jenis Tagihan', 'Jumlah Tagihan', 'Terealisasi', 'Status', 'No. Bukti'],
        $rows
    );
}

$totalTagihan = 0.0;
$totalRealisasi = 0.0;
$pendingCount = 0;
foreach ($listDetail as $d) {
    $totalTagihan += (float)$d['jumlah_tagihan'];
    $totalRealisasi += (float)($d['jumlah_terpotong'] ?? 0);
    if (($d['status_hasil'] ?? '') !== 'Penuh') {
        $pendingCount++;
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekap & Realisasi Potongan Gaji (Payroll)</h4>
        <p class="text-muted small mb-0">Daftar tagihan pemotongan gaji bulanan dan pencatatan realisasi dari bagian penggajian.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($listDaftar)): ?>
            <form method="GET" action="potongan_gaji.php">
                <select name="daftar" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($listDaftar as $df): ?>
                        <option value="<?= (int)$df['id_daftar_potongan'] ?>" <?= $selectedDaftarId === (int)$df['id_daftar_potongan'] ? 'selected' : '' ?>>
                            Periode: <?= e(nama_bulan((int)$df['bulan']) . ' ' . $df['tahun']) ?> (<?= e($df['no_daftar']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="potongan_gaji.php?daftar=<?= $selectedDaftarId ?>&export=csv" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
        <?php endif; ?>
        <button class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalSusunDaftar">
            <i class="bi bi-plus-circle me-1"></i> Susun Daftar Baru
        </button>
    </div>
</div>

<?php if (!empty($listDetail)): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card border-start border-4 border-primary">
                <small class="text-muted fw-semibold">Total Tagihan Payroll</small>
                <h4 class="fw-bold mt-1 mb-0"><?= rupiah($totalTagihan) ?></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card border-start border-4 border-success">
                <small class="text-muted fw-semibold">Total Terealisasi</small>
                <h4 class="fw-bold text-success mt-1 mb-0"><?= rupiah($totalRealisasi) ?></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card border-start border-4 border-warning d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Belum Terpotong</small>
                    <h4 class="fw-bold text-danger mt-1 mb-0"><?= rupiah(max(0, $totalTagihan - $totalRealisasi)) ?></h4>
                </div>
                <?php if ($pendingCount > 0): ?>
                    <form method="POST" action="potongan_gaji.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="realisasi_semua">
                        <input type="hidden" name="id_daftar_potongan" value="<?= $selectedDaftarId ?>">
                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Realisasikan penuh semua <?= $pendingCount ?> tagihan yang tersisa?')">
                            <i class="bi bi-check-all"></i> Realisasi Semua
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Anggota</th>
                    <th>Jenis Tagihan</th>
                    <th>Jumlah Tagihan</th>
                    <th>Terealisasi</th>
                    <th>Bukti Potongan</th>
                    <th class="text-end">Input Realisasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listDetail)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <?= empty($listDaftar)
                                ? 'Belum ada daftar potongan gaji. Klik "Susun Daftar Baru" untuk menarik tagihan bulan ini.'
                                : 'Tidak ada item tagihan belum lunas pada daftar potongan gaji periode ini.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listDetail as $d): ?>
                        <tr>
                            <td><strong><?= e($d['nama_lengkap']) ?></strong><br><small class="text-muted"><?= e($d['no_anggota']) ?> • <?= e($d['nip_id_karyawan']) ?></small></td>
                            <td>
                                <span class="badge <?= $d['jenis_tagihan'] === 'Simpanan Wajib' ? 'bg-info text-dark' : 'bg-primary' ?>">
                                    <?= e($d['jenis_tagihan']) ?>
                                </span>
                            </td>
                            <td class="fw-bold"><?= rupiah($d['jumlah_tagihan']) ?></td>
                            <td>
                                <?php if (!empty($d['status_hasil'])): ?>
                                    <?php
                                    $hb = match ($d['status_hasil']) {
                                        'Penuh' => 'bg-success',
                                        'Sebagian' => 'bg-warning text-dark',
                                        default => 'bg-danger',
                                    };
                                    ?>
                                    <span class="badge <?= $hb ?>"><?= rupiah($d['jumlah_terpotong']) ?> (<?= e($d['status_hasil']) ?>)</span>
                                    <?php if (!empty($d['keterangan'])): ?>
                                        <br><small class="text-muted"><?= e($d['keterangan']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Belum Direalisasi</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($d['no_bukti'])): ?>
                                    <span class="fw-semibold"><?= e($d['no_bukti']) ?></span>
                                    <?php if (!empty($d['path_file'])): ?>
                                        <br><a href="<?= e($d['path_file']) ?>" target="_blank">Lihat File</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (($d['status_hasil'] ?? '') !== 'Penuh'): ?>
                                    <button class="btn btn-sm btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalRealisasiGaji"
                                            onclick="isiRealisasi(<?= (int)$d['id_detail_potongan'] ?>, '<?= e($d['nama_lengkap']) ?>', '<?= e($d['jenis_tagihan']) ?>', <?= (float)$d['jumlah_tagihan'] ?>)">
                                        Input Hasil
                                    </button>
                                <?php else: ?>
                                    <span class="text-success small"><i class="bi bi-check-circle"></i> Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Susun Daftar Potongan Baru -->
<div class="modal fade" id="modalSusunDaftar" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="potongan_gaji.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="susun">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Susun Daftar Potongan Gaji</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Sistem akan otomatis menarik seluruh tagihan <strong>Simpanan Wajib</strong> dan <strong>Angsuran Pinjaman</strong> yang belum lunas pada periode terpilih.</p>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Bulan</label>
                        <input type="number" name="bulan" class="form-control" min="1" max="12" value="<?= (int)date('n') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tahun</label>
                        <input type="number" name="tahun" class="form-control" value="<?= (int)date('Y') ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Susun Daftar Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Input Hasil Potongan Gaji -->
<div class="modal fade" id="modalRealisasiGaji" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="potongan_gaji.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="realisasi">
            <input type="hidden" name="id_detail_potongan" id="realIdDetail" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Realisasi Pemotongan Gaji</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="realInfoLabel">-</div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Terealisasi (Rp) *</label>
                    <input type="number" step="0.01" name="potongan_terealisasi" id="realNominal" class="form-control" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Realisasi *</label>
                    <input type="date" name="tanggal_realisasi" class="form-control" value="<?= today_date() ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Unggah Bukti Potongan (Opsional)</label>
                    <input type="file" name="file_bukti" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan Tidak Terpotong / Catatan</label>
                    <textarea name="alasan_tidak_terpotong" class="form-control" rows="2" placeholder="Contoh: Gaji tidak mencukupi / cuti di luar tanggungan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Simpan & Terbitkan Bukti Potongan</button>
            </div>
        </form>
    </div>
</div>

<script>
function isiRealisasi(idDet, nama, jenis, tagihan) {
    document.getElementById('realIdDetail').value = idDet;
    document.getElementById('realInfoLabel').textContent = nama + ' — ' + jenis;
    document.getElementById('realNominal').value = tagihan;
}
</script>

<?php include 'includes/footer.php'; ?>
