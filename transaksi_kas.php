<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('transaksi_kas.php');
    $idKategoriKas = (int)($_POST['id_kategori_kas'] ?? 0);
    $nominal = (float)($_POST['nominal'] ?? 0);
    $tanggal = trim((string)($_POST['tanggal'] ?? today_date()));
    $idMetode = (int)($_POST['id_metode'] ?? 1);
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));

    $idBank = (int)($_POST['id_bank'] ?? 0);
    $noRek = trim((string)($_POST['no_rekening'] ?? ''));
    $namaPemilik = trim((string)($_POST['nama_pemilik_rekening'] ?? ''));
    $noRef = trim((string)($_POST['no_referensi'] ?? ''));

    if ($idKategoriKas <= 0 || $nominal <= 0) {
        set_flash('danger', 'Pilih kategori kas dan masukkan nominal transaksi (> 0).');
        redirect_to('transaksi_kas.php');
    }

    try {
        $pdo->beginTransaction();

        $stmtKat = $pdo->prepare('SELECT nama_kategori, arus FROM kategori_kas WHERE id_kategori_kas = ?');
        $stmtKat->execute([$idKategoriKas]);
        $kat = $stmtKat->fetch();
        if (!$kat) {
            throw new RuntimeException('Kategori kas tidak ditemukan.');
        }

        $transferInfo = null;
        $stmtMet = $pdo->prepare('SELECT nama_metode FROM metode_pembayaran WHERE id_metode_pembayaran = ?');
        $stmtMet->execute([$idMetode]);
        $namaMetode = (string)$stmtMet->fetchColumn();
        if (stripos($namaMetode, 'Transfer') !== false && $idBank > 0 && $noRek !== '') {
            $transferInfo = [
                'id_bank'               => $idBank,
                'no_rekening_tujuan'    => $noRek,
                'nama_pemilik_rekening' => $namaPemilik !== '' ? $namaPemilik : 'Pihak Terkait',
                'no_referensi_transfer' => $noRef,
            ];
        }

        $ket = $keterangan !== '' ? $keterangan : $kat['nama_kategori'];
        $kas = create_kas_and_kuitansi(
            $pdo,
            $tanggal,
            $kat['arus'],
            $idKategoriKas,
            $idMetode,
            $nominal,
            $ket,
            current_user_id(),
            $transferInfo
        );

        $pdo->commit();
        set_flash('success', "Transaksi kas {$kas['no_transaksi']} berhasil disimpan dan kuitansi {$kas['no_kuitansi']} diterbitkan.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal mencatat transaksi kas: ' . $e->getMessage());
    }
    redirect_to('transaksi_kas.php');
}

// Filter Buku Kas
$fArah = trim((string)($_GET['arah'] ?? ''));
$fKat = (int)($_GET['kategori'] ?? 0);
$fDari = trim((string)($_GET['dari'] ?? ''));
$fSampai = trim((string)($_GET['sampai'] ?? ''));
$fQ = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];
if (in_array($fArah, ['Masuk', 'Keluar'], true)) {
    $where[] = 'tk.arah = ?';
    $params[] = $fArah;
}
if ($fKat > 0) {
    $where[] = 'tk.id_kategori_kas = ?';
    $params[] = $fKat;
}
if ($fDari !== '') {
    $where[] = 'tk.tanggal_transaksi >= ?';
    $params[] = $fDari;
}
if ($fSampai !== '') {
    $where[] = 'tk.tanggal_transaksi <= ?';
    $params[] = $fSampai;
}
if ($fQ !== '') {
    $where[] = '(tk.no_transaksi LIKE ? OR tk.keterangan LIKE ? OR k.no_kuitansi LIKE ?)';
    $like = '%' . $fQ . '%';
    array_push($params, $like, $like, $like);
}

$sqlKas = 'SELECT tk.*, kk.nama_kategori, mp.nama_metode, u.nama_lengkap AS nama_bendahara,
                  k.no_kuitansi, k.tanggal_cetak,
                  tb.no_referensi_transfer, tb.no_rekening_tujuan, b.nama_bank
           FROM transaksi_kas tk
           JOIN kategori_kas kk ON kk.id_kategori_kas = tk.id_kategori_kas
           JOIN metode_pembayaran mp ON mp.id_metode_pembayaran = tk.id_metode_pembayaran
           JOIN pengguna u ON u.id_pengguna = tk.id_pengguna_bendahara
           LEFT JOIN kuitansi k ON k.id_transaksi_kas = tk.id_transaksi_kas
           LEFT JOIN transfer_bank tb ON tb.id_transaksi_kas = tk.id_transaksi_kas
           LEFT JOIN bank b ON b.id_bank = tb.id_bank';
if ($where) {
    $sqlKas .= ' WHERE ' . implode(' AND ', $where);
}
$sqlKas .= ' ORDER BY tk.id_transaksi_kas DESC LIMIT 200';

$stmtKas = $pdo->prepare($sqlKas);
$stmtKas->execute($params);
$listKas = $stmtKas->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    $rows = [];
    foreach ($listKas as $r) {
        $rows[] = [
            $r['no_kuitansi'] ?: '-', $r['no_transaksi'], $r['tanggal_transaksi'],
            $r['arah'], $r['nama_kategori'], $r['nama_metode'],
            $r['jumlah'], $r['keterangan'], $r['nama_bendahara'],
        ];
    }
    export_csv(
        'buku_kas_' . date('Ymd') . '.csv',
        ['No. Kuitansi', 'No. Transaksi', 'Tanggal', 'Arus', 'Kategori', 'Metode', 'Nominal', 'Keterangan', 'Bendahara'],
        $rows
    );
}

// Ringkasan sesuai filter
$sumMasuk = 0.0;
$sumKeluar = 0.0;
foreach ($listKas as $r) {
    if ($r['arah'] === 'Masuk') {
        $sumMasuk += (float)$r['jumlah'];
    } else {
        $sumKeluar += (float)$r['jumlah'];
    }
}
$saldoKas = $sumMasuk - $sumKeluar;

$listKategori = $pdo->query('SELECT * FROM kategori_kas ORDER BY arus, nama_kategori')->fetchAll();
$listMetode = $pdo->query('SELECT * FROM metode_pembayaran ORDER BY id_metode_pembayaran')->fetchAll();
$listBank = $pdo->query('SELECT * FROM bank ORDER BY nama_bank')->fetchAll();

$exportQuery = http_build_query(array_filter([
    'arah'     => $fArah,
    'kategori' => $fKat ?: null,
    'dari'     => $fDari,
    'sampai'   => $fSampai,
    'q'        => $fQ,
    'export'   => 'csv',
]));

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Buku Kas, Transfer Bank & Kuitansi</h4>
        <p class="text-muted small mb-0">Pencatatan arus kas masuk/keluar operasional koperasi serta pencetakan kuitansi resmi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="transaksi_kas.php?<?= e($exportQuery) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKas">
            <i class="bi bi-plus-circle me-1"></i> Catat Transaksi Kas
        </button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-success">
            <small class="text-muted fw-semibold">Total Kas Masuk</small>
            <h4 class="fw-bold text-success mt-1 mb-0"><?= rupiah($sumMasuk) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-danger">
            <small class="text-muted fw-semibold">Total Kas Keluar</small>
            <h4 class="fw-bold text-danger mt-1 mb-0"><?= rupiah($sumKeluar) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-primary">
            <small class="text-muted fw-semibold">Saldo Kas Bersih</small>
            <h4 class="fw-bold text-primary mt-1 mb-0"><?= rupiah($saldoKas) ?></h4>
        </div>
    </div>
</div>

<div class="table-card">
    <form method="GET" action="transaksi_kas.php" class="p-3 border-bottom bg-white d-flex flex-wrap gap-2 align-items-center">
        <input type="text" name="q" value="<?= e($fQ) ?>" class="form-control form-control-sm" style="max-width: 200px;" placeholder="Cari no. kuitansi / ket...">
        <select name="arah" class="form-select form-select-sm w-auto">
            <option value="">Semua Arus</option>
            <option value="Masuk" <?= $fArah === 'Masuk' ? 'selected' : '' ?>>Kas Masuk</option>
            <option value="Keluar" <?= $fArah === 'Keluar' ? 'selected' : '' ?>>Kas Keluar</option>
        </select>
        <select name="kategori" class="form-select form-select-sm w-auto">
            <option value="0">Semua Kategori</option>
            <?php foreach ($listKategori as $kat): ?>
                <option value="<?= (int)$kat['id_kategori_kas'] ?>" <?= $fKat === (int)$kat['id_kategori_kas'] ? 'selected' : '' ?>>
                    <?= e($kat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="dari" value="<?= e($fDari) ?>" class="form-control form-control-sm w-auto" title="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($fSampai) ?>" class="form-control form-control-sm w-auto" title="Sampai tanggal">
        <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
        <?php if ($fArah !== '' || $fKat > 0 || $fDari !== '' || $fSampai !== '' || $fQ !== ''): ?>
            <a href="transaksi_kas.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Kuitansi / Kas</th>
                    <th>Tanggal</th>
                    <th>Kategori & Keterangan</th>
                    <th>Arus</th>
                    <th>Metode / Referensi Bank</th>
                    <th>Nominal</th>
                    <th class="text-end">Cetak</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listKas)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi kas yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($listKas as $row): ?>
                        <?php $isMasuk = $row['arah'] === 'Masuk'; ?>
                        <tr>
                            <td class="fw-semibold text-primary">
                                <?= e($row['no_kuitansi'] ?: $row['no_transaksi']) ?>
                                <br><small class="text-muted"><?= e($row['no_transaksi']) ?></small>
                            </td>
                            <td><?= e($row['tanggal_transaksi']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_kategori']) ?></div>
                                <small class="text-muted"><?= e($row['keterangan']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $isMasuk ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $isMasuk ? 'Kas Masuk' : 'Kas Keluar' ?>
                                </span>
                            </td>
                            <td class="small">
                                <?= e($row['nama_metode']) ?>
                                <?php if (!empty($row['no_referensi_transfer'])): ?>
                                    <br><span class="text-muted"><?= e($row['nama_bank']) ?> (Ref: <?= e($row['no_referensi_transfer']) ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold <?= $isMasuk ? 'text-success' : 'text-danger' ?>">
                                <?= rupiah($row['jumlah']) ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-secondary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPreviewKuitansi"
                                        onclick="previewKuitansi(this)"
                                        data-no="<?= e($row['no_kuitansi'] ?: $row['no_transaksi']) ?>"
                                        data-tanggal="<?= e($row['tanggal_transaksi']) ?>"
                                        data-kategori="<?= e($row['nama_kategori']) ?>"
                                        data-ket="<?= e($row['keterangan']) ?>"
                                        data-arah="<?= e($row['arah']) ?>"
                                        data-nominal="<?= e(rupiah($row['jumlah'])) ?>"
                                        data-petugas="<?= e($row['nama_bendahara']) ?>">
                                    <i class="bi bi-printer"></i> Kuitansi
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Catat Transaksi Kas -->
<div class="modal fade" id="modalKas" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="transaksi_kas.php">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Catat Transaksi Kas & Detail Transfer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori Kas *</label>
                    <select name="id_kategori_kas" class="form-select" required>
                        <?php foreach ($listKategori as $kat): ?>
                            <option value="<?= (int)$kat['id_kategori_kas'] ?>">
                                [<?= e($kat['arus']) ?>] <?= e($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nominal (Rp) *</label>
                        <input type="number" name="nominal" class="form-control" min="1" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal *</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                    <select name="id_metode" class="form-select">
                        <?php foreach ($listMetode as $mt): ?>
                            <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keterangan Transaksi</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Uraian singkat transaksi..."></textarea>
                </div>
                <div class="p-3 bg-light rounded border">
                    <small class="fw-bold text-muted d-block mb-2">Detail Transfer Bank (Isi jika metode Transfer)</small>
                    <div class="mb-2">
                        <select name="id_bank" class="form-select form-select-sm">
                            <option value="0">- Pilih Bank -</option>
                            <?php foreach ($listBank as $bk): ?>
                                <option value="<?= (int)$bk['id_bank'] ?>"><?= e($bk['nama_bank']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <input type="text" name="no_rekening" class="form-control form-control-sm" placeholder="No. Rekening">
                        </div>
                        <div class="col-6">
                            <input type="text" name="no_referensi" class="form-control form-control-sm" placeholder="No. Referensi (Opsional)">
                        </div>
                    </div>
                    <input type="text" name="nama_pemilik_rekening" class="form-control form-control-sm" placeholder="Nama Pemilik Rekening">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan & Terbitkan Kuitansi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Cetak Kuitansi -->
<div class="modal fade" id="modalPreviewKuitansi" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header no-print">
                <h6 class="modal-title fw-bold">Preview Kuitansi Resmi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border p-4 rounded bg-white">
                    <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                        <strong>KSP DIGITAL</strong>
                        <span class="text-muted small">No: <span id="kwtNo">-</span></span>
                    </div>
                    <p class="small mb-1"><strong>Tanggal Terbit:</strong> <span id="kwtTanggal">-</span></p>
                    <p class="small mb-1"><strong>Jenis Arus Kas:</strong> <span id="kwtArah">-</span> — <span id="kwtKategori">-</span></p>
                    <p class="small mb-3"><strong>Keterangan:</strong> <span id="kwtKet">-</span></p>
                    <div class="bg-light p-2 rounded fw-bold text-center fs-5" id="kwtNominal">Rp 0</div>
                    <div class="text-end mt-4 small text-muted">Bendahara / Kasir,<br><br><strong id="kwtPetugas">( Petugas )</strong></div>
                </div>
            </div>
            <div class="modal-footer no-print">
                <button type="button" onclick="printModalOnly()" class="btn btn-dark btn-sm"><i class="bi bi-printer me-1"></i> Cetak Kuitansi</button>
            </div>
        </div>
    </div>
</div>

<script>
function previewKuitansi(btn) {
    document.getElementById('kwtNo').textContent = btn.dataset.no;
    document.getElementById('kwtTanggal').textContent = btn.dataset.tanggal;
    document.getElementById('kwtArah').textContent = 'Kas ' + btn.dataset.arah;
    document.getElementById('kwtKategori').textContent = btn.dataset.kategori;
    document.getElementById('kwtKet').textContent = btn.dataset.ket;
    document.getElementById('kwtNominal').textContent = btn.dataset.nominal + ',-';
    document.getElementById('kwtPetugas').textContent = '( ' + btn.dataset.petugas + ' )';
}
</script>

<?php include 'includes/footer.php'; ?>
