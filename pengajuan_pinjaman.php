<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('pengajuan_pinjaman.php');
    $action = (string)($_POST['action'] ?? 'ajukan');

    if ($action === 'batalkan') {
        $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
        try {
            $st = $pdo->prepare(
                'SELECT pp.no_pengajuan, sp.nama_status
                 FROM pengajuan_pinjaman pp
                 JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
                 WHERE pp.id_pengajuan = ?'
            );
            $st->execute([$idPengajuan]);
            $pj = $st->fetch();
            if (!$pj) {
                throw new RuntimeException('Pengajuan tidak ditemukan.');
            }
            if ($pj['nama_status'] !== 'Menunggu Analisis') {
                throw new RuntimeException('Hanya pengajuan berstatus Menunggu Analisis yang dapat dibatalkan.');
            }
            $pdo->prepare('DELETE FROM pengajuan_pinjaman WHERE id_pengajuan = ?')->execute([$idPengajuan]);
            set_flash('warning', "Pengajuan pinjaman {$pj['no_pengajuan']} telah dibatalkan.");
        } catch (Throwable $e) {
            set_flash('danger', 'Gagal membatalkan pengajuan: ' . $e->getMessage());
        }
        redirect_to('pengajuan_pinjaman.php');
    }

    $idAnggota = (int)($_POST['id_anggota'] ?? 0);
    $tanggal = trim((string)($_POST['tanggal_pengajuan'] ?? today_date()));
    $jumlah = (float)($_POST['nominal_diajukan'] ?? 0);
    $tenor = (int)($_POST['jangka_waktu_bulan'] ?? 0);
    $tujuan = trim((string)($_POST['tujuan_pinjaman'] ?? ''));

    if ($idAnggota <= 0 || $jumlah <= 0 || $tenor < 1 || $tenor > 60 || $tujuan === '') {
        set_flash('danger', 'Lengkapi seluruh data pengajuan pinjaman dengan valid (tenor 1-60 bulan).');
        redirect_to('pengajuan_pinjaman.php');
    }

    try {
        $pdo->beginTransaction();

        $idStatus = get_or_create_ref($pdo, 'status_pengajuan', 'id_status_pengajuan', 'nama_status', 'Menunggu Analisis');
        $ym = date('Ym', strtotime($tanggal));
        $noPengajuan = generate_code($pdo, 'pengajuan_pinjaman', 'no_pengajuan', "PNJ-{$ym}-", 3);
        $ts = now_ts();

        $pdo->prepare(
            'INSERT INTO pengajuan_pinjaman (
                no_pengajuan, id_anggota, tanggal_pengajuan, jumlah_diminta, tenor_bulan,
                tujuan_pinjaman, id_status_pengajuan, id_pengguna_penerima, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$noPengajuan, $idAnggota, $tanggal, $jumlah, $tenor, $tujuan, $idStatus, current_user_id(), $ts, $ts]);

        $pdo->commit();
        set_flash('success', "Pengajuan pinjaman {$noPengajuan} berhasil dicatat dan masuk antrean analisis.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal menyimpan pengajuan pinjaman: ' . $e->getMessage());
    }
    redirect_to('pengajuan_pinjaman.php');
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$sql = 'SELECT pp.*, a.no_anggota, a.nama_lengkap, sp.nama_status
        FROM pengajuan_pinjaman pp
        JOIN anggota a ON a.id_anggota = pp.id_anggota
        JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan';
$params = [];
if ($filterStatus !== '') {
    $sql .= ' WHERE sp.nama_status = ?';
    $params[] = $filterStatus;
}
$sql .= ' ORDER BY pp.id_pengajuan DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listPengajuan = $stmt->fetchAll();

$listAnggota = $pdo->query(
    "SELECT a.id_anggota, a.no_anggota, a.nama_lengkap, a.penghasilan_per_bulan
     FROM anggota a
     JOIN status_keanggotaan sk ON sk.id_status_keanggotaan = a.id_status_keanggotaan
     WHERE sk.nama_status = 'Aktif'
     ORDER BY a.nama_lengkap"
)->fetchAll();

$autoNoPengajuan = generate_code($pdo, 'pengajuan_pinjaman', 'no_pengajuan', 'PNJ-' . date('Ym') . '-', 3);

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengajuan Pinjaman Anggota</h4>
        <p class="text-muted small mb-0">Input permohonan pinjaman baru, simulasi cicilan, dan pantau status pengajuan berjalan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPengajuan">
        <i class="bi bi-plus-circle me-1"></i> Buat Pengajuan Baru
    </button>
</div>

<div class="table-card">
    <form method="GET" action="pengajuan_pinjaman.php" class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold small">Daftar Pengajuan Pinjaman</span>
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <?php foreach (['Menunggu Analisis', 'Menunggu Keputusan', 'Disetujui', 'Ditolak'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Formulir</th>
                    <th>Tanggal</th>
                    <th>Anggota</th>
                    <th>Nominal Diajukan</th>
                    <th>Tenor</th>
                    <th>Tujuan Pinjaman</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listPengajuan)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pengajuan pinjaman.</td></tr>
                <?php else: ?>
                    <?php foreach ($listPengajuan as $pj): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= e($pj['no_pengajuan']) ?></td>
                            <td><?= e($pj['tanggal_pengajuan']) ?></td>
                            <td><?= e($pj['nama_lengkap']) ?> <br><small class="text-muted"><?= e($pj['no_anggota']) ?></small></td>
                            <td class="fw-semibold"><?= rupiah($pj['jumlah_diminta']) ?></td>
                            <td><?= (int)$pj['tenor_bulan'] ?> Bulan</td>
                            <td class="small"><?= e($pj['tujuan_pinjaman']) ?></td>
                            <td>
                                <?php
                                $badge = match ($pj['nama_status']) {
                                    'Menunggu Analisis' => 'bg-warning text-dark',
                                    'Menunggu Keputusan' => 'bg-info text-dark',
                                    'Disetujui', 'Selesai' => 'bg-success',
                                    'Ditolak' => 'bg-danger',
                                    default => 'bg-secondary',
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= e($pj['nama_status']) ?></span>
                            </td>
                            <td class="text-end">
                                <?php if ($pj['nama_status'] === 'Menunggu Analisis'): ?>
                                    <form method="POST" action="pengajuan_pinjaman.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="batalkan">
                                        <input type="hidden" name="id_pengajuan" value="<?= (int)$pj['id_pengajuan'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Batalkan pengajuan pinjaman <?= e($pj['no_pengajuan']) ?>?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Pengajuan Pinjaman -->
<div class="modal fade" id="modalPengajuan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="pengajuan_pinjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ajukan">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Formulir Pengajuan Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Formulir (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoPengajuan) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Pengajuan *</label>
                        <input type="date" name="tanggal_pengajuan" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Pilih Anggota Pemohon (Aktif) *</label>
                        <select name="id_anggota" id="simAnggota" class="form-select" onchange="hitungSimulasi()" required>
                            <?php foreach ($listAnggota as $ang): ?>
                                <option value="<?= (int)$ang['id_anggota'] ?>" data-gaji="<?= (float)$ang['penghasilan_per_bulan'] ?>">
                                    <?= e($ang['no_anggota']) ?> - <?= e($ang['nama_lengkap']) ?> (Gaji: <?= rupiah($ang['penghasilan_per_bulan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nominal Diajukan (Rp) *</label>
                        <input type="number" name="nominal_diajukan" id="simNominal" class="form-control" min="100000" placeholder="10000000" oninput="hitungSimulasi()" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jangka Waktu (Bulan) *</label>
                        <input type="number" name="jangka_waktu_bulan" id="simTenor" class="form-control" placeholder="12" min="1" max="60" oninput="hitungSimulasi()" required>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded bg-light border small" id="boxSimulasi">
                            <div class="fw-bold text-primary mb-1"><i class="bi bi-calculator me-1"></i> Simulasi Estimasi Angsuran (Asumsi Jasa 1,5% / bulan)</div>
                            <div class="text-muted">Masukkan nominal dan jangka waktu untuk melihat perkiraan angsuran bulanan & rasio terhadap gaji.</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tujuan Pinjaman *</label>
                        <textarea name="tujuan_pinjaman" class="form-control" rows="2" placeholder="Jelaskan keperluan penggunaan dana pinjaman..." required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Ajukan Pinjaman</button>
            </div>
        </form>
    </div>
</div>

<script>
function formatIdr(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}
function hitungSimulasi() {
    const nominal = parseFloat(document.getElementById('simNominal').value || 0);
    const tenor = parseInt(document.getElementById('simTenor').value || 0, 10);
    const sel = document.getElementById('simAnggota');
    const gaji = parseFloat(sel?.options[sel.selectedIndex]?.dataset?.gaji || 0);
    const box = document.getElementById('boxSimulasi');

    if (nominal <= 0 || tenor <= 0) {
        box.innerHTML = '<div class="fw-bold text-primary mb-1"><i class="bi bi-calculator me-1"></i> Simulasi Estimasi Angsuran (Asumsi Jasa 1,5% / bulan)</div><div class="text-muted">Masukkan nominal dan jangka waktu untuk melihat perkiraan angsuran bulanan & rasio terhadap gaji.</div>';
        return;
    }

    const pokok = nominal / tenor;
    const jasa = nominal * 0.015;
    const total = pokok + jasa;
    const rasio = gaji > 0 ? ((total / gaji) * 100) : 0;
    const rasioClass = rasio <= 35 ? 'text-success' : (rasio <= 45 ? 'text-warning' : 'text-danger');

    box.innerHTML =
        '<div class="fw-bold text-primary mb-2"><i class="bi bi-calculator me-1"></i> Simulasi Estimasi Angsuran (Jasa 1,5%/bln)</div>' +
        '<div class="row g-2">' +
            '<div class="col-sm-3"><span class="text-muted d-block">Pokok / bln</span><strong>' + formatIdr(pokok) + '</strong></div>' +
            '<div class="col-sm-3"><span class="text-muted d-block">Jasa / bln</span><strong>' + formatIdr(jasa) + '</strong></div>' +
            '<div class="col-sm-3"><span class="text-muted d-block">Total Cicilan</span><strong class="text-primary">' + formatIdr(total) + '</strong></div>' +
            '<div class="col-sm-3"><span class="text-muted d-block">Rasio vs Gaji</span><strong class="' + rasioClass + '">' + rasio.toFixed(2) + '%</strong></div>' +
        '</div>';
}
</script>

<?php include 'includes/footer.php'; ?>
