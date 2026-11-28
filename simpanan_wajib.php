<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('simpanan_wajib.php');
    $action = (string)($_POST['action'] ?? 'generate');

    if ($action === 'generate') {
        $bulan = (int)($_POST['periode_bulan'] ?? (int)date('n'));
        $tahun = (int)($_POST['periode_tahun'] ?? (int)date('Y'));
        $nominal = (float)($_POST['nominal_kewajiban'] ?? 0);

        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $nominal <= 0) {
            set_flash('danger', 'Periode dan nominal kewajiban harus valid.');
            redirect_to('simpanan_wajib.php');
        }

        try {
            $pdo->beginTransaction();

            $idPeriode = get_or_create_periode($pdo, $bulan, $tahun);
            $jatuhTempo = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
            $ts = now_ts();

            $anggotaAktif = $pdo->query(
                "SELECT a.id_anggota
                 FROM anggota a
                 JOIN status_keanggotaan sk ON sk.id_status_keanggotaan = a.id_status_keanggotaan
                 WHERE sk.nama_status IN ('Aktif', 'Menunggu Verifikasi')"
            )->fetchAll(PDO::FETCH_COLUMN);

            $chk = $pdo->prepare('SELECT COUNT(*) FROM kewajiban_simpanan_wajib WHERE id_anggota = ? AND id_periode = ?');
            $ins = $pdo->prepare(
                'INSERT INTO kewajiban_simpanan_wajib (id_anggota, id_periode, jumlah_tagihan, tanggal_jatuh_tempo, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $created = 0;
            foreach ($anggotaAktif as $idAng) {
                $chk->execute([(int)$idAng, $idPeriode]);
                if ((int)$chk->fetchColumn() === 0) {
                    $ins->execute([(int)$idAng, $idPeriode, $nominal, $jatuhTempo, 'Belum Lunas', $ts, $ts]);
                    $created++;
                }
            }

            $pdo->commit();
            set_flash('success', "Berhasil menerbitkan {$created} tagihan simpanan wajib periode " . nama_bulan($bulan) . " {$tahun}.");
            redirect_to('simpanan_wajib.php?periode=' . $idPeriode);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menerbitkan kewajiban: ' . $e->getMessage());
            redirect_to('simpanan_wajib.php');
        }
    }

    if ($action === 'bayar') {
        $idKewajiban = (int)($_POST['id_kewajiban'] ?? 0);
        $idMetode = (int)($_POST['id_metode_pembayaran'] ?? 0);
        $tanggalBayar = trim((string)($_POST['tanggal_bayar'] ?? today_date()));
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT k.*, a.nama_lengkap, p.bulan, p.tahun
                 FROM kewajiban_simpanan_wajib k
                 JOIN anggota a ON a.id_anggota = k.id_anggota
                 JOIN periode p ON p.id_periode = k.id_periode
                 WHERE k.id_kewajiban = ? FOR UPDATE'
            );
            $stmt->execute([$idKewajiban]);
            $kew = $stmt->fetch();
            if (!$kew) {
                throw new RuntimeException('Data kewajiban tidak ditemukan.');
            }
            if ($kew['status'] === 'Lunas') {
                throw new RuntimeException('Tagihan ini sudah lunas.');
            }

            $idJenisWajib = get_or_create_ref($pdo, 'jenis_simpanan', 'id_jenis_simpanan', 'nama_simpanan', 'Simpanan Wajib');
            $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Setoran Simpanan', ['arus' => 'Masuk']);
            if ($idMetode <= 0) {
                $idMetode = get_or_create_ref($pdo, 'metode_pembayaran', 'id_metode_pembayaran', 'nama_metode', 'Tunai');
            }

            $rek = get_or_create_rekening($pdo, (int)$kew['id_anggota'], $idJenisWajib, true);
            $jumlah = (float)$kew['jumlah_tagihan'];
            $saldoSebelum = (float)$rek['saldo'];
            $saldoSesudah = $saldoSebelum + $jumlah;
            $ts = now_ts();

            $ket = "Pelunasan Simpanan Wajib {$kew['nama_lengkap']} ({$kew['bulan']}/{$kew['tahun']})";
            $kas = create_kas_and_kuitansi($pdo, $tanggalBayar, 'Masuk', $idKategoriKas, $idMetode, $jumlah, $ket, current_user_id());

            $noTrx = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', 'SMP-' . date('Ym', strtotime($tanggalBayar)) . '-', 4);
            $pdo->prepare(
                'INSERT INTO transaksi_simpanan (no_transaksi_simpanan, id_rekening, jenis_mutasi, tanggal_transaksi, jumlah, saldo_sebelum, saldo_sesudah, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noTrx, (int)$rek['id_rekening'], 'Setoran', $tanggalBayar, $jumlah, $saldoSebelum, $saldoSesudah, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);

            $pdo->prepare('UPDATE rekening_simpanan SET saldo = ?, updated_at = ? WHERE id_rekening = ?')
                ->execute([$saldoSesudah, $ts, (int)$rek['id_rekening']]);

            $pdo->prepare("UPDATE kewajiban_simpanan_wajib SET status = 'Lunas', updated_at = ? WHERE id_kewajiban = ?")
                ->execute([$ts, $idKewajiban]);

            $pdo->commit();
            set_flash('success', "Simpanan wajib {$kew['nama_lengkap']} periode {$kew['bulan']}/{$kew['tahun']} berhasil dilunasi ({$kas['no_kuitansi']}).");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal melunasi simpanan wajib: ' . $e->getMessage());
        }
        redirect_to('simpanan_wajib.php');
    }
}

$listPeriode = $pdo->query('SELECT * FROM periode ORDER BY tahun DESC, bulan DESC')->fetchAll();
$listMetode = $pdo->query('SELECT id_metode_pembayaran, nama_metode FROM metode_pembayaran ORDER BY id_metode_pembayaran')->fetchAll();
$filterPeriode = (int)($_GET['periode'] ?? 0);
$filterStatus = trim((string)($_GET['status'] ?? ''));

$where = [];
$params = [];
if ($filterPeriode > 0) {
    $where[] = 'k.id_periode = ?';
    $params[] = $filterPeriode;
}
if ($filterStatus !== '') {
    $where[] = 'k.status = ?';
    $params[] = $filterStatus;
}

$sql = 'SELECT k.*, a.no_anggota, a.nama_lengkap, uk.nama_unit, p.bulan, p.tahun
        FROM kewajiban_simpanan_wajib k
        JOIN anggota a ON a.id_anggota = k.id_anggota
        JOIN unit_kerja uk ON uk.id_unit_kerja = a.id_unit_kerja
        JOIN periode p ON p.id_periode = k.id_periode';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.tahun DESC, p.bulan DESC, a.no_anggota ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listKewajiban = $stmt->fetchAll();

// Hitung statistik ringkas
$totalItem = count($listKewajiban);
$jmlLunas = 0;
$nomTotal = 0.0;
$nomLunas = 0.0;
foreach ($listKewajiban as $item) {
    $nomTotal += (float)$item['jumlah_tagihan'];
    if ($item['status'] === 'Lunas') {
        $jmlLunas++;
        $nomLunas += (float)$item['jumlah_tagihan'];
    }
}
$persenLunas = $totalItem > 0 ? round(($jmlLunas / $totalItem) * 100) : 0;

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kewajiban Simpanan Wajib</h4>
        <p class="text-muted small mb-0">Pemantauan tagihan iuran wajib bulanan anggota dan pembuatan tagihan massal.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalGenerateWajib">
        <i class="bi bi-calendar-plus me-1"></i> Generate Tagihan Bulan Ini
    </button>
</div>

<!-- Ringkasan Progres Pelunasan -->
<div class="stat-card mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-md-3">
            <small class="text-muted d-block">Total Tagihan</small>
            <strong class="fs-5"><?= rupiah($nomTotal) ?></strong>
            <div class="small text-muted"><?= $totalItem ?> tagihan</div>
        </div>
        <div class="col-md-3">
            <small class="text-muted d-block">Terkumpul (Lunas)</small>
            <strong class="fs-5 text-success"><?= rupiah($nomLunas) ?></strong>
            <div class="small text-success"><?= $jmlLunas ?> lunas</div>
        </div>
        <div class="col-md-3">
            <small class="text-muted d-block">Belum Lunas</small>
            <strong class="fs-5 text-danger"><?= rupiah($nomTotal - $nomLunas) ?></strong>
            <div class="small text-danger"><?= $totalItem - $jmlLunas ?> tagihan</div>
        </div>
        <div class="col-md-3">
            <div class="d-flex justify-content-between small mb-1">
                <span>Tingkat Pelunasan</span>
                <strong><?= $persenLunas ?>%</strong>
            </div>
            <div class="progress" style="height: 10px;">
                <div class="progress-bar bg-success" style="width: <?= $persenLunas ?>%"></div>
            </div>
        </div>
    </div>
</div>

<div class="table-card">
    <form method="GET" action="simpanan_wajib.php" class="p-3 border-bottom bg-white d-flex flex-wrap gap-2">
        <select name="periode" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="0">Semua Periode</option>
            <?php foreach ($listPeriode as $pr): ?>
                <option value="<?= (int)$pr['id_periode'] ?>" <?= $filterPeriode === (int)$pr['id_periode'] ? 'selected' : '' ?>>
                    <?= e(nama_bulan((int)$pr['bulan']) . ' ' . $pr['tahun']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="Lunas" <?= $filterStatus === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
            <option value="Belum Lunas" <?= $filterStatus === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
        </select>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama Anggota</th>
                    <th>Unit Kerja</th>
                    <th>Periode</th>
                    <th>Jatuh Tempo</th>
                    <th>Nominal Kewajiban</th>
                    <th>Status Pembayaran</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listKewajiban)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data tagihan simpanan wajib.</td></tr>
                <?php else: ?>
                    <?php foreach ($listKewajiban as $k): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($k['no_anggota']) ?></td>
                            <td><?= e($k['nama_lengkap']) ?></td>
                            <td><?= e($k['nama_unit']) ?></td>
                            <td><?= sprintf('%02d / %d', (int)$k['bulan'], (int)$k['tahun']) ?></td>
                            <td><?= e($k['tanggal_jatuh_tempo']) ?></td>
                            <td><?= rupiah($k['jumlah_tagihan']) ?></td>
                            <td>
                                <span class="badge <?= $k['status'] === 'Lunas' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= e($k['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ($k['status'] !== 'Lunas'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalBayarWajib"
                                            onclick="isiBayarWajib(<?= (int)$k['id_kewajiban'] ?>, '<?= e($k['nama_lengkap']) ?>', '<?= sprintf('%02d/%d', (int)$k['bulan'], (int)$k['tahun']) ?>', '<?= e(rupiah($k['jumlah_tagihan'])) ?>')">
                                        <i class="bi bi-check2"></i> Bayar
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Bayar Simpanan Wajib -->
<div class="modal fade" id="modalBayarWajib" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="simpanan_wajib.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="bayar">
            <input type="hidden" name="id_kewajiban" id="bwId" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pelunasan Simpanan Wajib</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="bwInfo">-</div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                    <select name="id_metode_pembayaran" class="form-select" required>
                        <?php foreach ($listMetode as $mt): ?>
                            <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Tanggal Pembayaran *</label>
                    <input type="date" name="tanggal_bayar" class="form-control" value="<?= today_date() ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Konfirmasi Pelunasan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Generate Tagihan -->
<div class="modal fade" id="modalGenerateWajib" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="simpanan_wajib.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="generate">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Generate Kewajiban Simpanan Wajib</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Bulan</label>
                        <input type="number" name="periode_bulan" class="form-control" value="<?= (int)date('n') ?>" min="1" max="12" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Tahun</label>
                        <input type="number" name="periode_tahun" class="form-control" value="<?= (int)date('Y') ?>" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nominal Kewajiban Default (Rp)</label>
                    <input type="number" name="nominal_kewajiban" class="form-control" value="150000" min="1000" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Terbitkan Kewajiban</button>
            </div>
        </form>
    </div>
</div>

<script>
function isiBayarWajib(id, nama, periode, nominal) {
    document.getElementById('bwId').value = id;
    document.getElementById('bwInfo').textContent = nama + ' — Periode ' + periode + ' (' + nominal + ')';
}
</script>

<?php include 'includes/footer.php'; ?>
