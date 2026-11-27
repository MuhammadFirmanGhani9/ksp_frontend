<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        $stmt = $pdo->prepare(
            'INSERT INTO pengajuan_pinjaman (
                no_pengajuan, id_anggota, tanggal_pengajuan, jumlah_diminta, tenor_bulan,
                tujuan_pinjaman, id_status_pengajuan, id_pengguna_penerima, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$noPengajuan, $idAnggota, $tanggal, $jumlah, $tenor, $tujuan, $idStatus, current_user_id(), $ts, $ts]);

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

$listPengajuan = $pdo->query(
    'SELECT pp.*, a.no_anggota, a.nama_lengkap, sp.nama_status
     FROM pengajuan_pinjaman pp
     JOIN anggota a ON a.id_anggota = pp.id_anggota
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
     ORDER BY pp.id_pengajuan DESC'
)->fetchAll();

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

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengajuan Pinjaman Anggota</h4>
        <p class="text-muted small mb-0">Input permohonan pinjaman baru dan pantau status pengajuan berjalan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPengajuan">
        <i class="bi bi-plus-circle me-1"></i> Buat Pengajuan Baru
    </button>
</div>

<div class="table-card">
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
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listPengajuan)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data pengajuan pinjaman.</td>
                    </tr>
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
                        <select name="id_anggota" class="form-select" required>
                            <?php foreach ($listAnggota as $ang): ?>
                                <option value="<?= (int)$ang['id_anggota'] ?>">
                                    <?= e($ang['no_anggota']) ?> - <?= e($ang['nama_lengkap']) ?> (Gaji: <?= rupiah($ang['penghasilan_per_bulan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nominal Diajukan (Rp) *</label>
                        <input type="number" name="nominal_diajukan" class="form-control" min="100000" placeholder="10000000" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jangka Waktu (Bulan) *</label>
                        <input type="number" name="jangka_waktu_bulan" class="form-control" placeholder="12" min="1" max="60" required>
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

<?php include 'includes/footer.php'; ?>
