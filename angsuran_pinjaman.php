<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('angsuran_pinjaman.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'pencairan') {
        $idPinjaman = (int)($_POST['id_pinjaman'] ?? 0);
        $jumlahCair = (float)($_POST['jumlah_dicairkan'] ?? 0);
        $tanggalCair = trim((string)($_POST['tanggal_pencairan'] ?? today_date()));
        $idMetode = (int)($_POST['id_metode_pembayaran'] ?? 1);

        if ($idPinjaman <= 0 || $jumlahCair <= 0) {
            set_flash('danger', 'Pilih pinjaman dan masukkan nominal pencairan yang valid.');
            redirect_to('angsuran_pinjaman.php');
        }

        try {
            $pdo->beginTransaction();

            $stmtP = $pdo->prepare(
                'SELECT p.*, a.nama_lengkap, sp.nama_status
                 FROM pinjaman p
                 JOIN anggota a ON a.id_anggota = p.id_anggota
                 JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
                 WHERE p.id_pinjaman = ? FOR UPDATE'
            );
            $stmtP->execute([$idPinjaman]);
            $pin = $stmtP->fetch();
            if (!$pin) {
                throw new RuntimeException('Data pinjaman tidak ditemukan.');
            }
            if ($pin['nama_status'] !== 'Menunggu Pencairan') {
                throw new RuntimeException('Pinjaman ini sudah dicairkan sebelumnya.');
            }

            $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Pencairan Pinjaman', ['arus' => 'Keluar']);
            $ketKas = "Pencairan Pinjaman {$pin['no_pinjaman']} - {$pin['nama_lengkap']}";
            $kas = create_kas_and_kuitansi($pdo, $tanggalCair, 'Keluar', $idKategoriKas, $idMetode, $jumlahCair, $ketKas, current_user_id());

            $ym = date('Ym', strtotime($tanggalCair));
            $noPencairan = generate_code($pdo, 'pencairan_pinjaman', 'no_pencairan', "PCR-{$ym}-", 3);
            $ts = now_ts();

            $pdo->prepare(
                'INSERT INTO pencairan_pinjaman (
                    no_pencairan, id_pinjaman, tanggal_pencairan, jumlah_cair,
                    id_metode_pembayaran, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noPencairan, $idPinjaman, $tanggalCair, $jumlahCair, $idMetode, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);

            $idStatusBerjalan = get_or_create_ref($pdo, 'status_pinjaman', 'id_status_pinjaman', 'nama_status', 'Berjalan');
            $pdo->prepare('UPDATE pinjaman SET id_status_pinjaman = ?, updated_at = ? WHERE id_pinjaman = ?')
                ->execute([$idStatusBerjalan, $ts, $idPinjaman]);

            $pdo->commit();
            set_flash('success', "Pencairan pinjaman {$pin['no_pinjaman']} ({$noPencairan}) sebesar " . rupiah($jumlahCair) . " berhasil diproses (Kuitansi: {$kas['no_kuitansi']}).");
            redirect_to('angsuran_pinjaman.php?id_pinjaman=' . $idPinjaman);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal memproses pencairan: ' . $e->getMessage());
            redirect_to('angsuran_pinjaman.php');
        }
    }

    if ($action === 'bayar') {
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $nominalBayar = (float)($_POST['nominal_dibayar'] ?? 0);
        $tanggalBayar = trim((string)($_POST['tanggal_bayar'] ?? today_date()));
        $idMetode = (int)($_POST['id_metode_pembayaran'] ?? 1);

        if ($idJadwal <= 0 || $nominalBayar <= 0) {
            set_flash('danger', 'Data pembayaran angsuran tidak valid.');
            redirect_to('angsuran_pinjaman.php');
        }

        try {
            $pdo->beginTransaction();

            $stJ = $pdo->prepare(
                'SELECT j.*, p.no_pinjaman, p.sisa_pokok, a.nama_lengkap
                 FROM jadwal_angsuran j
                 JOIN pinjaman p ON p.id_pinjaman = j.id_pinjaman
                 JOIN anggota a ON a.id_anggota = p.id_anggota
                 WHERE j.id_jadwal = ? FOR UPDATE'
            );
            $stJ->execute([$idJadwal]);
            $jdw = $stJ->fetch();
            if (!$jdw) {
                throw new RuntimeException('Jadwal angsuran tidak ditemukan.');
            }
            if ($jdw['status'] === 'Lunas') {
                throw new RuntimeException('Angsuran ini sudah dibayar sebelumnya.');
            }

            $idPinjaman = (int)$jdw['id_pinjaman'];
            $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Pembayaran Angsuran', ['arus' => 'Masuk']);
            $ketKas = "Pembayaran Angsuran Ke-{$jdw['angsuran_ke']} ({$jdw['no_pinjaman']} - {$jdw['nama_lengkap']})";
            $kas = create_kas_and_kuitansi($pdo, $tanggalBayar, 'Masuk', $idKategoriKas, $idMetode, $nominalBayar, $ketKas, current_user_id());

            $ym = date('Ym', strtotime($tanggalBayar));
            $noBayar = generate_code($pdo, 'pembayaran_angsuran', 'no_pembayaran', "ANGS-{$ym}-", 4);
            $ts = now_ts();

            $pdo->prepare(
                'INSERT INTO pembayaran_angsuran (
                    no_pembayaran, id_jadwal, tanggal_bayar, jumlah_bayar,
                    id_metode_pembayaran, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noBayar, $idJadwal, $tanggalBayar, $nominalBayar, $idMetode, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);

            $pdo->prepare("UPDATE jadwal_angsuran SET status = 'Lunas', updated_at = ? WHERE id_jadwal = ?")
                ->execute([$ts, $idJadwal]);

            $sisaPokokBaru = max(0, round((float)$jdw['sisa_pokok'] - (float)$jdw['pokok_tagihan'], 2));
            $belumLunas = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_angsuran WHERE id_pinjaman = {$idPinjaman} AND status <> 'Lunas'")->fetchColumn();

            if ($belumLunas === 0 || $sisaPokokBaru <= 0) {
                $idStatusLunas = get_or_create_ref($pdo, 'status_pinjaman', 'id_status_pinjaman', 'nama_status', 'Lunas');
                $pdo->prepare('UPDATE pinjaman SET sisa_pokok = 0, id_status_pinjaman = ?, updated_at = ? WHERE id_pinjaman = ?')
                    ->execute([$idStatusLunas, $ts, $idPinjaman]);
            } else {
                $pdo->prepare('UPDATE pinjaman SET sisa_pokok = ?, updated_at = ? WHERE id_pinjaman = ?')
                    ->execute([$sisaPokokBaru, $ts, $idPinjaman]);
            }

            $pdo->commit();
            set_flash('success', "Pembayaran angsuran ke-{$jdw['angsuran_ke']} ({$noBayar}) berhasil dicatat (Kuitansi: {$kas['no_kuitansi']}).");
            redirect_to('angsuran_pinjaman.php?id_pinjaman=' . $idPinjaman);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mencatat pembayaran angsuran: ' . $e->getMessage());
            redirect_to('angsuran_pinjaman.php');
        }
    }
}

$listPinjaman = $pdo->query(
    'SELECT p.*, a.no_anggota, a.nama_lengkap, sp.nama_status
     FROM pinjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN status_pinjaman sp ON sp.id_status_pinjaman = p.id_status_pinjaman
     ORDER BY p.id_pinjaman DESC'
)->fetchAll();

$siapCair = array_values(array_filter($listPinjaman, fn($p) => $p['nama_status'] === 'Menunggu Pencairan'));

$selectedId = (int)($_GET['id_pinjaman'] ?? 0);
$selectedPinjaman = null;
foreach ($listPinjaman as $p) {
    if ($selectedId === 0 || (int)$p['id_pinjaman'] === $selectedId) {
        $selectedPinjaman = $p;
        break;
    }
}

$listJadwal = [];
$jmlLunas = 0;
if ($selectedPinjaman) {
    $stJdw = $pdo->prepare(
        'SELECT j.*, pa.no_pembayaran, pa.tanggal_bayar
         FROM jadwal_angsuran j
         LEFT JOIN pembayaran_angsuran pa ON pa.id_jadwal = j.id_jadwal
         WHERE j.id_pinjaman = ?
         ORDER BY j.angsuran_ke ASC'
    );
    $stJdw->execute([(int)$selectedPinjaman['id_pinjaman']]);
    $listJadwal = $stJdw->fetchAll();
    foreach ($listJadwal as $jw) {
        if ($jw['status'] === 'Lunas') {
            $jmlLunas++;
        }
    }
}

$totalJadwal = count($listJadwal);
$persenLunas = $totalJadwal > 0 ? round(($jmlLunas / $totalJadwal) * 100) : 0;

$listMetode = $pdo->query('SELECT id_metode_pembayaran, nama_metode FROM metode_pembayaran ORDER BY id_metode_pembayaran')->fetchAll();
$autoNoPencairan = generate_code($pdo, 'pencairan_pinjaman', 'no_pencairan', 'PCR-' . date('Ym') . '-', 3);
$autoNoBayar = generate_code($pdo, 'pembayaran_angsuran', 'no_pembayaran', 'ANGS-' . date('Ym') . '-', 4);
$todayTs = strtotime(today_date());

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1">Pencairan & Jadwal Angsuran Pinjaman</h4>
        <p class="text-muted small mb-0">Realisasi pencairan dana oleh kasir dan kartu kontrol angsuran bulanan anggota.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($selectedPinjaman): ?>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak Kartu Angsuran
            </button>
        <?php endif; ?>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalPencairan" <?= empty($siapCair) ? 'disabled' : '' ?>>
            <i class="bi bi-cash-coin me-1"></i> Input Pencairan Pinjaman (<?= count($siapCair) ?>)
        </button>
    </div>
</div>

<?php if (empty($listPinjaman)): ?>
    <div class="stat-card text-center py-5 text-muted">
        Belum ada akad pinjaman yang aktif. Buat pengajuan, analisis, keputusan, dan akad terlebih dahulu.
    </div>
<?php else: ?>
    <!-- Kartu Info Pinjaman Terpilih -->
    <div class="stat-card mb-4">
        <div class="row align-items-center g-3 mb-3">
            <div class="col-md-4 no-print">
                <form method="GET" action="angsuran_pinjaman.php">
                    <label class="form-label small text-muted mb-1">Pilih Rekening Pinjaman</label>
                    <select name="id_pinjaman" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                        <?php foreach ($listPinjaman as $p): ?>
                            <option value="<?= (int)$p['id_pinjaman'] ?>" <?= (int)$selectedPinjaman['id_pinjaman'] === (int)$p['id_pinjaman'] ? 'selected' : '' ?>>
                                <?= e($p['no_pinjaman']) ?> — <?= e($p['nama_lengkap']) ?> (<?= rupiah($p['pokok_pinjaman']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="col-md-2">
                <small class="text-muted d-block">Pokok Pinjaman</small>
                <strong><?= rupiah($selectedPinjaman['pokok_pinjaman']) ?></strong>
            </div>
            <div class="col-md-2">
                <small class="text-muted d-block">Tenor / Jasa</small>
                <strong><?= (int)$selectedPinjaman['tenor_bulan'] ?> Bln / <?= (float)$selectedPinjaman['bunga_persen'] ?>%</strong>
            </div>
            <div class="col-md-2">
                <small class="text-muted d-block">Sisa Pokok</small>
                <strong class="text-danger"><?= rupiah($selectedPinjaman['sisa_pokok']) ?></strong>
            </div>
            <div class="col-md-2 text-md-end">
                <?php
                $stBadge = match ($selectedPinjaman['nama_status']) {
                    'Berjalan' => 'bg-primary',
                    'Lunas' => 'bg-success',
                    'Menunggu Pencairan' => 'bg-warning text-dark',
                    default => 'bg-danger',
                };
                ?>
                <span class="badge <?= $stBadge ?>">Status: <?= e($selectedPinjaman['nama_status']) ?></span>
            </div>
        </div>
        <div class="pt-2 border-top">
            <div class="d-flex justify-content-between small mb-1">
                <span>Progres Pelunasan — <strong><?= e($selectedPinjaman['no_pinjaman']) ?></strong> (<?= e($selectedPinjaman['nama_lengkap']) ?>)</span>
                <strong><?= $jmlLunas ?> / <?= $totalJadwal ?> Angsuran Lunas (<?= $persenLunas ?>%)</strong>
            </div>
            <div class="progress" style="height: 8px;">
                <div class="progress-bar bg-success" style="width: <?= $persenLunas ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Tabel Jadwal Angsuran -->
    <div class="table-card">
        <div class="p-3 border-bottom bg-white fw-bold">Kartu Jadwal Angsuran (<code>jadwal_angsuran</code>)</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ke</th>
                        <th>Jatuh Tempo</th>
                        <th>Pokok</th>
                        <th>Jasa (Bunga)</th>
                        <th>Total Tagihan</th>
                        <th>Status Bayar</th>
                        <th class="text-end no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listJadwal as $j): ?>
                        <?php
                        $dueTs = strtotime($j['tanggal_jatuh_tempo']);
                        $isOverdue = ($j['status'] !== 'Lunas' && $selectedPinjaman['nama_status'] === 'Berjalan' && $dueTs < $todayTs);
                        $hariTelat = $isOverdue ? (int)floor(($todayTs - $dueTs) / 86400) : 0;
                        ?>
                        <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
                            <td class="fw-semibold"><?= (int)$j['angsuran_ke'] ?></td>
                            <td>
                                <?= e($j['tanggal_jatuh_tempo']) ?>
                                <?php if ($isOverdue): ?>
                                    <br><span class="badge bg-danger">Terlambat <?= $hariTelat ?> hari</span>
                                <?php endif; ?>
                            </td>
                            <td><?= rupiah($j['pokok_tagihan']) ?></td>
                            <td><?= rupiah($j['bunga_tagihan']) ?></td>
                            <td class="fw-semibold"><?= rupiah($j['total_tagihan']) ?></td>
                            <td>
                                <?php if ($j['status'] === 'Lunas'): ?>
                                    <span class="badge bg-success">Lunas</span>
                                    <?php if (!empty($j['no_pembayaran'])): ?>
                                        <br><small class="text-muted"><?= e($j['no_pembayaran']) ?> (<?= e($j['tanggal_bayar']) ?>)</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><?= e($j['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end no-print">
                                <?php if ($j['status'] === 'Lunas'): ?>
                                    <button class="btn btn-sm btn-light" disabled>Terbayar</button>
                                <?php elseif ($selectedPinjaman['nama_status'] === 'Menunggu Pencairan'): ?>
                                    <span class="text-muted small">Belum Dicairkan</span>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalBayarAngsuran"
                                            onclick="isiModalBayar(<?= (int)$j['id_jadwal'] ?>, <?= (int)$j['angsuran_ke'] ?>, <?= (float)$j['total_tagihan'] ?>)">
                                        Bayar Angsuran
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Pencairan Pinjaman -->
<div class="modal fade" id="modalPencairan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="angsuran_pinjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pencairan">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Pencairan Dana Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pencairan (Otomatis)</label>
                    <input type="text" class="form-control bg-light" value="<?= e($autoNoPencairan) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Akad Pinjaman Siap Cair *</label>
                    <select name="id_pinjaman" id="selPinjamanCair" class="form-select" onchange="syncNominalCair()" required>
                        <?php foreach ($siapCair as $sc): ?>
                            <option value="<?= (int)$sc['id_pinjaman'] ?>" data-pokok="<?= (float)$sc['pokok_pinjaman'] ?>">
                                <?= e($sc['no_pinjaman']) ?> — <?= e($sc['nama_lengkap']) ?> (<?= rupiah($sc['pokok_pinjaman']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah Dicairkan (Rp) *</label>
                    <input type="number" step="0.01" name="jumlah_dicairkan" id="inNominalCair" class="form-control" value="<?= !empty($siapCair) ? (float)$siapCair[0]['pokok_pinjaman'] : 0 ?>" required>
                </div>
                <div class="row g-2 mb-0">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Metode Pencairan</label>
                        <select name="id_metode_pembayaran" class="form-select">
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Pencairan</label>
                        <input type="date" name="tanggal_pencairan" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Proses Pencairan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pembayaran Angsuran -->
<div class="modal fade" id="modalBayarAngsuran" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="angsuran_pinjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="bayar">
            <input type="hidden" name="id_jadwal" id="bayarIdJadwal" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="bayarTitle">Pembayaran Angsuran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pembayaran (Otomatis)</label>
                    <input type="text" class="form-control bg-light" value="<?= e($autoNoBayar) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Dibayar (Rp) *</label>
                    <input type="number" step="0.01" name="nominal_dibayar" id="bayarNominal" class="form-control" required>
                </div>
                <div class="row g-2 mb-0">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Metode Pembayaran</label>
                        <select name="id_metode_pembayaran" class="form-select">
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Bayar</label>
                        <input type="date" name="tanggal_bayar" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<script>
function syncNominalCair() {
    const sel = document.getElementById('selPinjamanCair');
    const opt = sel?.options[sel.selectedIndex];
    if (opt) {
        document.getElementById('inNominalCair').value = opt.dataset.pokok || 0;
    }
}
function isiModalBayar(idJadwal, ke, total) {
    document.getElementById('bayarIdJadwal').value = idJadwal;
    document.getElementById('bayarTitle').textContent = 'Pembayaran Angsuran Ke-' + ke;
    document.getElementById('bayarNominal').value = total;
}
</script>

<?php include 'includes/footer.php'; ?>
