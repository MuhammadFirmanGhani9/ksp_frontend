<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idAnggota = (int)($_POST['id_anggota'] ?? 0);
    $idJenisSimpanan = (int)($_POST['id_jenis_simpanan'] ?? 0);
    $idMetode = (int)($_POST['id_metode'] ?? 0);
    $periodeBulan = (int)($_POST['periode_bulan'] ?? (int)date('n'));
    $periodeTahun = (int)($_POST['periode_tahun'] ?? (int)date('Y'));
    $nominal = (float)($_POST['nominal'] ?? 0);
    $tanggal = trim((string)($_POST['tanggal_transaksi'] ?? today_date()));
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));

    if ($idAnggota <= 0 || $idJenisSimpanan <= 0 || $idMetode <= 0 || $nominal <= 0) {
        set_flash('danger', 'Lengkapi anggota, jenis simpanan, metode pembayaran, dan nominal setoran (> 0).');
        redirect_to('rekening_simpanan.php');
    }

    try {
        $pdo->beginTransaction();

        $rek = get_or_create_rekening($pdo, $idAnggota, $idJenisSimpanan, true);
        $saldoSebelum = (float)$rek['saldo'];
        $saldoSesudah = $saldoSebelum + $nominal;

        $stmtInfo = $pdo->prepare('SELECT nama_lengkap FROM anggota WHERE id_anggota = ?');
        $stmtInfo->execute([$idAnggota]);
        $namaAnggota = (string)$stmtInfo->fetchColumn();

        $stmtJs = $pdo->prepare('SELECT nama_simpanan FROM jenis_simpanan WHERE id_jenis_simpanan = ?');
        $stmtJs->execute([$idJenisSimpanan]);
        $namaSimpanan = (string)$stmtJs->fetchColumn();

        $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Setoran Simpanan', ['arus' => 'Masuk']);
        $ketKas = "Setoran {$namaSimpanan} - {$namaAnggota} (Periode {$periodeBulan}/{$periodeTahun})" . ($keterangan !== '' ? " | {$keterangan}" : '');

        $kas = create_kas_and_kuitansi($pdo, $tanggal, 'Masuk', $idKategoriKas, $idMetode, $nominal, $ketKas, current_user_id());

        $ym = date('Ym', strtotime($tanggal));
        $noTrxSmp = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', "SMP-{$ym}-", 4);
        $ts = now_ts();

        $stmtTrx = $pdo->prepare(
            'INSERT INTO transaksi_simpanan (
                no_transaksi_simpanan, id_rekening, jenis_mutasi, tanggal_transaksi,
                jumlah, saldo_sebelum, saldo_sesudah, id_transaksi_kas, id_pengguna_petugas,
                created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtTrx->execute([
            $noTrxSmp, (int)$rek['id_rekening'], 'Setoran', $tanggal,
            $nominal, $saldoSebelum, $saldoSesudah, $kas['id_transaksi_kas'], current_user_id(),
            $ts, $ts,
        ]);

        $updRek = $pdo->prepare('UPDATE rekening_simpanan SET saldo = ?, updated_at = ? WHERE id_rekening = ?');
        $updRek->execute([$saldoSesudah, $ts, (int)$rek['id_rekening']]);

        // Jika Simpanan Wajib, tandai kewajiban periode terkait sebagai Lunas (jika ada)
        if (stripos($namaSimpanan, 'Wajib') !== false && $periodeBulan >= 1 && $periodeBulan <= 12) {
            $idPeriode = get_or_create_periode($pdo, $periodeBulan, $periodeTahun);
            $updKew = $pdo->prepare(
                "UPDATE kewajiban_simpanan_wajib SET status = 'Lunas', updated_at = ?
                 WHERE id_anggota = ? AND id_periode = ? AND status <> 'Lunas'"
            );
            $updKew->execute([$ts, $idAnggota, $idPeriode]);
        }

        $pdo->commit();
        set_flash('success', "Setoran {$noTrxSmp} sebesar " . rupiah($nominal) . " untuk {$namaAnggota} berhasil dicatat (Kuitansi: {$kas['no_kuitansi']}).");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal mencatat setoran: ' . $e->getMessage());
    }
    redirect_to('rekening_simpanan.php');
}

// Ringkasan saldo per jenis simpanan
$ringkasan = $pdo->query(
    'SELECT js.id_jenis_simpanan, js.nama_simpanan,
            COUNT(rs.id_rekening) AS jumlah_rekening,
            COALESCE(SUM(rs.saldo), 0) AS total_saldo
     FROM jenis_simpanan js
     LEFT JOIN rekening_simpanan rs ON rs.id_jenis_simpanan = js.id_jenis_simpanan AND rs.status = \'Aktif\'
     GROUP BY js.id_jenis_simpanan, js.nama_simpanan
     ORDER BY js.id_jenis_simpanan'
)->fetchAll();

// Filter jenis simpanan
$filterJenis = (int)($_GET['jenis'] ?? 0);
$sqlTrx = 'SELECT ts.*, rs.no_rekening, a.no_anggota, a.nama_lengkap,
                  js.nama_simpanan, mp.nama_metode, k.no_kuitansi
           FROM transaksi_simpanan ts
           JOIN rekening_simpanan rs ON rs.id_rekening = ts.id_rekening
           JOIN anggota a ON a.id_anggota = rs.id_anggota
           JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
           JOIN transaksi_kas tk ON tk.id_transaksi_kas = ts.id_transaksi_kas
           JOIN metode_pembayaran mp ON mp.id_metode_pembayaran = tk.id_metode_pembayaran
           LEFT JOIN kuitansi k ON k.id_transaksi_kas = tk.id_transaksi_kas';
$params = [];
if ($filterJenis > 0) {
    $sqlTrx .= ' WHERE rs.id_jenis_simpanan = ?';
    $params[] = $filterJenis;
}
$sqlTrx .= ' ORDER BY ts.id_transaksi_simpanan DESC LIMIT 100';
$stmtTrx = $pdo->prepare($sqlTrx);
$stmtTrx->execute($params);
$listTransaksi = $stmtTrx->fetchAll();

$listAnggota = $pdo->query('SELECT id_anggota, no_anggota, nama_lengkap FROM anggota ORDER BY nama_lengkap')->fetchAll();
$listJenisSimpanan = $pdo->query('SELECT id_jenis_simpanan, nama_simpanan FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll();
$listMetode = $pdo->query('SELECT id_metode_pembayaran, nama_metode FROM metode_pembayaran ORDER BY id_metode_pembayaran')->fetchAll();
$autoNoTrx = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', 'SMP-' . date('Ym') . '-', 4);

$borderColors = ['border-primary', 'border-success', 'border-info', 'border-warning'];

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekening & Setoran Simpanan</h4>
        <p class="text-muted small mb-0">Kelola saldo rekening simpanan pokok, wajib, sukarela, dan input transaksi setoran.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSetoran">
        <i class="bi bi-plus-circle me-1"></i> Input Setoran Baru
    </button>
</div>

<!-- Ringkasan Saldo Per Jenis -->
<div class="row g-3 mb-4">
    <?php foreach ($ringkasan as $idx => $rg): ?>
        <div class="col-md-4">
            <div class="stat-card border-start border-4 <?= $borderColors[$idx % count($borderColors)] ?>">
                <small class="text-muted fw-semibold"><?= e($rg['nama_simpanan']) ?></small>
                <h4 class="fw-bold mt-1 mb-0"><?= rupiah($rg['total_saldo']) ?></h4>
                <small class="text-muted"><?= (int)$rg['jumlah_rekening'] ?> Rekening Aktif</small>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Tabel Rekening & Mutasi -->
<div class="table-card mb-4">
    <form method="GET" action="rekening_simpanan.php" class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Riwayat Transaksi Simpanan Terbaru</h6>
        <select name="jenis" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="0">Semua Jenis Simpanan</option>
            <?php foreach ($listJenisSimpanan as $js): ?>
                <option value="<?= (int)$js['id_jenis_simpanan'] ?>" <?= $filterJenis === (int)$js['id_jenis_simpanan'] ? 'selected' : '' ?>>
                    <?= e($js['nama_simpanan']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Anggota</th>
                    <th>Jenis Simpanan</th>
                    <th>Tipe</th>
                    <th>Nominal</th>
                    <th>Saldo Sesudah</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listTransaksi)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada riwayat transaksi simpanan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listTransaksi as $trx): ?>
                        <?php $isSetoran = strtolower($trx['jenis_mutasi']) === 'setoran'; ?>
                        <tr>
                            <td class="fw-semibold text-primary">
                                <?= e($trx['no_transaksi_simpanan']) ?>
                                <?php if (!empty($trx['no_kuitansi'])): ?>
                                    <br><small class="text-muted"><?= e($trx['no_kuitansi']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($trx['tanggal_transaksi']) ?></td>
                            <td><?= e($trx['nama_lengkap']) ?> <br><small class="text-muted"><?= e($trx['no_anggota']) ?></small></td>
                            <td><?= e($trx['nama_simpanan']) ?></td>
                            <td>
                                <span class="badge <?= $isSetoran ? 'bg-success' : 'bg-danger' ?>"><?= e($trx['jenis_mutasi']) ?></span>
                            </td>
                            <td class="fw-semibold <?= $isSetoran ? 'text-success' : 'text-danger' ?>">
                                <?= $isSetoran ? '+ ' : '- ' ?><?= rupiah($trx['jumlah']) ?>
                            </td>
                            <td class="small"><?= rupiah($trx['saldo_sesudah']) ?></td>
                            <td><?= e($trx['nama_metode']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Input Setoran -->
<div class="modal fade" id="modalSetoran" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="rekening_simpanan.php">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Transaksi Setoran Simpanan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Transaksi (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoTrx) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Transaksi *</label>
                        <input type="date" name="tanggal_transaksi" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Anggota *</label>
                    <select name="id_anggota" class="form-select" required>
                        <?php foreach ($listAnggota as $ang): ?>
                            <option value="<?= (int)$ang['id_anggota'] ?>"><?= e($ang['no_anggota']) ?> - <?= e($ang['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jenis Simpanan *</label>
                        <select name="id_jenis_simpanan" class="form-select" required>
                            <?php foreach ($listJenisSimpanan as $js): ?>
                                <option value="<?= (int)$js['id_jenis_simpanan'] ?>"><?= e($js['nama_simpanan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                        <select name="id_metode" class="form-select" required>
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Periode Bulan</label>
                        <input type="number" name="periode_bulan" class="form-control" min="1" max="12" value="<?= (int)date('n') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Periode Tahun</label>
                        <input type="number" name="periode_tahun" class="form-control" value="<?= (int)date('Y') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Setoran (Rp) *</label>
                    <input type="number" name="nominal" class="form-control" min="1000" placeholder="150000" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Setoran</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
