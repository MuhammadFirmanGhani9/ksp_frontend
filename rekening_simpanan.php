<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('rekening_simpanan.php');
    $idAnggota = (int)($_POST['id_anggota'] ?? 0);
    $idJenisSimpanan = (int)($_POST['id_jenis_simpanan'] ?? 0);
    $idMetode = (int)($_POST['id_metode'] ?? 0);
    $periodeBulan = (int)($_POST['periode_bulan'] ?? (int)date('n'));
    $periodeTahun = (int)($_POST['periode_tahun'] ?? (int)date('Y'));
    $nominal = (float)($_POST['nominal'] ?? 0);
    $tanggal = trim((string)($_POST['tanggal_transaksi'] ?? today_date()));
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));

    $idBank = (int)($_POST['id_bank'] ?? 0);
    $noRekBank = trim((string)($_POST['no_rekening_bank'] ?? ''));
    $noRefTrf = trim((string)($_POST['no_referensi'] ?? ''));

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

        $stmtMet = $pdo->prepare('SELECT nama_metode FROM metode_pembayaran WHERE id_metode_pembayaran = ?');
        $stmtMet->execute([$idMetode]);
        $namaMetode = (string)$stmtMet->fetchColumn();

        $transferInfo = null;
        if (stripos($namaMetode, 'Transfer') !== false && $idBank > 0 && $noRekBank !== '') {
            $transferInfo = [
                'id_bank'               => $idBank,
                'no_rekening_tujuan'    => $noRekBank,
                'nama_pemilik_rekening' => $namaAnggota,
                'no_referensi_transfer' => $noRefTrf,
            ];
        }

        $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Setoran Simpanan', ['arus' => 'Masuk']);
        $ketKas = "Setoran {$namaSimpanan} - {$namaAnggota} (Periode {$periodeBulan}/{$periodeTahun})" . ($keterangan !== '' ? " | {$keterangan}" : '');

        $kas = create_kas_and_kuitansi($pdo, $tanggal, 'Masuk', $idKategoriKas, $idMetode, $nominal, $ketKas, current_user_id(), $transferInfo);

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

        $pdo->prepare('UPDATE rekening_simpanan SET saldo = ?, updated_at = ? WHERE id_rekening = ?')
            ->execute([$saldoSesudah, $ts, (int)$rek['id_rekening']]);

        if (stripos($namaSimpanan, 'Wajib') !== false && $periodeBulan >= 1 && $periodeBulan <= 12) {
            $idPeriode = get_or_create_periode($pdo, $periodeBulan, $periodeTahun);
            $pdo->prepare(
                "UPDATE kewajiban_simpanan_wajib SET status = 'Lunas', updated_at = ?
                 WHERE id_anggota = ? AND id_periode = ? AND status <> 'Lunas'"
            )->execute([$ts, $idAnggota, $idPeriode]);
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

// Filter riwayat transaksi
$filterJenis = (int)($_GET['jenis'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));
$dari = trim((string)($_GET['dari'] ?? ''));
$sampai = trim((string)($_GET['sampai'] ?? ''));

$where = [];
$params = [];
if ($filterJenis > 0) {
    $where[] = 'rs.id_jenis_simpanan = ?';
    $params[] = $filterJenis;
}
if ($q !== '') {
    $where[] = '(a.nama_lengkap LIKE ? OR a.no_anggota LIKE ? OR ts.no_transaksi_simpanan LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($dari !== '') {
    $where[] = 'ts.tanggal_transaksi >= ?';
    $params[] = $dari;
}
if ($sampai !== '') {
    $where[] = 'ts.tanggal_transaksi <= ?';
    $params[] = $sampai;
}

$sqlTrx = 'SELECT ts.*, rs.no_rekening, a.no_anggota, a.nama_lengkap,
                  js.nama_simpanan, mp.nama_metode, k.no_kuitansi
           FROM transaksi_simpanan ts
           JOIN rekening_simpanan rs ON rs.id_rekening = ts.id_rekening
           JOIN anggota a ON a.id_anggota = rs.id_anggota
           JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
           JOIN transaksi_kas tk ON tk.id_transaksi_kas = ts.id_transaksi_kas
           JOIN metode_pembayaran mp ON mp.id_metode_pembayaran = tk.id_metode_pembayaran
           LEFT JOIN kuitansi k ON k.id_transaksi_kas = tk.id_transaksi_kas';
if ($where) {
    $sqlTrx .= ' WHERE ' . implode(' AND ', $where);
}
$sqlTrx .= ' ORDER BY ts.id_transaksi_simpanan DESC LIMIT 150';
$stmtTrx = $pdo->prepare($sqlTrx);
$stmtTrx->execute($params);
$listTransaksi = $stmtTrx->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    $rows = [];
    foreach ($listTransaksi as $t) {
        $rows[] = [
            $t['no_transaksi_simpanan'], $t['no_kuitansi'] ?? '-', $t['tanggal_transaksi'],
            $t['no_anggota'], $t['nama_lengkap'], $t['nama_simpanan'],
            $t['jenis_mutasi'], $t['jumlah'], $t['saldo_sesudah'], $t['nama_metode'],
        ];
    }
    export_csv(
        'mutasi_simpanan_' . date('Ymd') . '.csv',
        ['No. Transaksi', 'No. Kuitansi', 'Tanggal', 'No. Anggota', 'Nama Anggota', 'Jenis Simpanan', 'Mutasi', 'Nominal', 'Saldo Sesudah', 'Metode'],
        $rows
    );
}

// Rekap saldo per anggota (Pokok, Wajib, Sukarela, Total)
$saldoPerAnggota = $pdo->query(
    "SELECT a.id_anggota, a.no_anggota, a.nama_lengkap, uk.nama_unit,
            COALESCE(SUM(CASE WHEN js.nama_simpanan LIKE '%Pokok%' THEN rs.saldo ELSE 0 END), 0) AS saldo_pokok,
            COALESCE(SUM(CASE WHEN js.nama_simpanan LIKE '%Wajib%' THEN rs.saldo ELSE 0 END), 0) AS saldo_wajib,
            COALESCE(SUM(CASE WHEN js.nama_simpanan LIKE '%Sukarela%' THEN rs.saldo ELSE 0 END), 0) AS saldo_sukarela,
            COALESCE(SUM(rs.saldo), 0) AS total_saldo
     FROM anggota a
     JOIN unit_kerja uk ON uk.id_unit_kerja = a.id_unit_kerja
     LEFT JOIN rekening_simpanan rs ON rs.id_anggota = a.id_anggota AND rs.status = 'Aktif'
     LEFT JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
     GROUP BY a.id_anggota, a.no_anggota, a.nama_lengkap, uk.nama_unit
     ORDER BY total_saldo DESC, a.nama_lengkap ASC"
)->fetchAll();

$listAnggota = $pdo->query('SELECT id_anggota, no_anggota, nama_lengkap FROM anggota ORDER BY nama_lengkap')->fetchAll();
$listJenisSimpanan = $pdo->query('SELECT id_jenis_simpanan, nama_simpanan FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll();
$listMetode = $pdo->query('SELECT id_metode_pembayaran, nama_metode FROM metode_pembayaran ORDER BY id_metode_pembayaran')->fetchAll();
$listBank = $pdo->query('SELECT id_bank, nama_bank FROM bank ORDER BY nama_bank')->fetchAll();
$autoNoTrx = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', 'SMP-' . date('Ym') . '-', 4);

$borderColors = ['border-primary', 'border-success', 'border-info', 'border-warning'];
$exportQuery = http_build_query(array_filter([
    'jenis'  => $filterJenis ?: null,
    'q'      => $q,
    'dari'   => $dari,
    'sampai' => $sampai,
    'export' => 'csv',
]));

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekening & Setoran Simpanan</h4>
        <p class="text-muted small mb-0">Kelola saldo rekening simpanan pokok, wajib, sukarela, dan input transaksi setoran.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="rekening_simpanan.php?<?= e($exportQuery) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSetoran">
            <i class="bi bi-plus-circle me-1"></i> Input Setoran Baru
        </button>
    </div>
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

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabMutasi">Riwayat Mutasi Transaksi</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSaldoAnggota">Saldo Rekening per Anggota (<?= count($saldoPerAnggota) ?>)</button></li>
</ul>

<div class="tab-content">
    <!-- Tab Mutasi -->
    <div class="tab-pane fade show active" id="tabMutasi">
        <div class="table-card mb-4">
            <form method="GET" action="rekening_simpanan.php" class="p-3 border-bottom bg-white d-flex flex-wrap gap-2 align-items-center">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="max-width: 220px;" placeholder="Cari no. transaksi / anggota...">
                <select name="jenis" class="form-select form-select-sm w-auto">
                    <option value="0">Semua Jenis Simpanan</option>
                    <?php foreach ($listJenisSimpanan as $js): ?>
                        <option value="<?= (int)$js['id_jenis_simpanan'] ?>" <?= $filterJenis === (int)$js['id_jenis_simpanan'] ? 'selected' : '' ?>>
                            <?= e($js['nama_simpanan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="dari" value="<?= e($dari) ?>" class="form-control form-control-sm w-auto" title="Dari tanggal">
                <input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control form-control-sm w-auto" title="Sampai tanggal">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <?php if ($q !== '' || $filterJenis > 0 || $dari !== '' || $sampai !== ''): ?>
                    <a href="rekening_simpanan.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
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
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat transaksi simpanan.</td></tr>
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
                                    <td><span class="badge <?= $isSetoran ? 'bg-success' : 'bg-danger' ?>"><?= e($trx['jenis_mutasi']) ?></span></td>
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
    </div>

    <!-- Tab Saldo Per Anggota -->
    <div class="tab-pane fade" id="tabSaldoAnggota">
        <div class="table-card mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Anggota</th>
                            <th>Unit Kerja</th>
                            <th class="text-end">Simpanan Pokok</th>
                            <th class="text-end">Simpanan Wajib</th>
                            <th class="text-end">Simpanan Sukarela</th>
                            <th class="text-end">Total Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($saldoPerAnggota)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data rekening anggota.</td></tr>
                        <?php else: ?>
                            <?php foreach ($saldoPerAnggota as $sa): ?>
                                <tr>
                                    <td><strong><?= e($sa['nama_lengkap']) ?></strong><br><small class="text-muted"><?= e($sa['no_anggota']) ?></small></td>
                                    <td><?= e($sa['nama_unit']) ?></td>
                                    <td class="text-end"><?= rupiah($sa['saldo_pokok']) ?></td>
                                    <td class="text-end"><?= rupiah($sa['saldo_wajib']) ?></td>
                                    <td class="text-end"><?= rupiah($sa['saldo_sukarela']) ?></td>
                                    <td class="text-end fw-bold text-primary"><?= rupiah($sa['total_saldo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Form Input Setoran -->
<div class="modal fade" id="modalSetoran" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="rekening_simpanan.php">
            <?= csrf_field() ?>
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
                        <select name="id_metode" id="setoranMetode" class="form-select" onchange="toggleTransferSetoran()" required>
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>" data-nama="<?= e($mt['nama_metode']) ?>">
                                    <?= e($mt['nama_metode']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="p-2 px-3 bg-light rounded border mb-3 d-none" id="boxTransferSetoran">
                    <small class="fw-bold text-muted d-block mb-2">Detail Transfer Bank (Opsional)</small>
                    <div class="row g-2">
                        <div class="col-12">
                            <select name="id_bank" class="form-select form-select-sm">
                                <option value="0">- Pilih Bank -</option>
                                <?php foreach ($listBank as $bk): ?>
                                    <option value="<?= (int)$bk['id_bank'] ?>"><?= e($bk['nama_bank']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <input type="text" name="no_rekening_bank" class="form-control form-control-sm" placeholder="No. Rekening">
                        </div>
                        <div class="col-6">
                            <input type="text" name="no_referensi" class="form-control form-control-sm" placeholder="No. Referensi">
                        </div>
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

<script>
function toggleTransferSetoran() {
    const sel = document.getElementById('setoranMetode');
    const opt = sel?.options[sel.selectedIndex];
    const box = document.getElementById('boxTransferSetoran');
    if (opt && (opt.dataset.nama || '').toLowerCase().includes('transfer')) {
        box.classList.remove('d-none');
    } else {
        box.classList.add('d-none');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
