<?php
require_once __DIR__ . '/config/app.php';
require_login();
require_role(['Admin', 'Analis']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('analisis_pinjaman.php');
    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $tanggalAnalisis = trim((string)($_POST['tanggal_analisis'] ?? today_date()));
    $penghasilan = (float)($_POST['penghasilan_tercatat'] ?? 0);
    $estimasiAngsuran = (float)($_POST['estimasi_angsuran'] ?? 0);
    $rekomendasi = trim((string)($_POST['rekomendasi'] ?? ''));
    $catatan = trim((string)($_POST['catatan_analisis'] ?? ''));

    if ($idPengajuan <= 0 || $penghasilan <= 0 || $estimasiAngsuran <= 0 || $rekomendasi === '') {
        set_flash('danger', 'Lengkapi seluruh data analisis kelayakan pinjaman.');
        redirect_to('analisis_pinjaman.php');
    }

    $rasio = round(($estimasiAngsuran / $penghasilan) * 100, 2);
    if ($rasio > 999.99) {
        $rasio = 999.99;
    }

    try {
        $pdo->beginTransaction();

        $chk = $pdo->prepare('SELECT id_pengajuan, no_pengajuan FROM pengajuan_pinjaman WHERE id_pengajuan = ? FOR UPDATE');
        $chk->execute([$idPengajuan]);
        $pj = $chk->fetch();
        if (!$pj) {
            throw new RuntimeException('Data pengajuan tidak ditemukan.');
        }

        $ts = now_ts();
        $stmtIns = $pdo->prepare(
            'INSERT INTO analisis_pinjaman (
                id_pengajuan, tanggal_analisis, penghasilan_tercatat, estimasi_angsuran,
                rasio_angsuran, catatan_analisis, rekomendasi, id_pengguna_analis, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtIns->execute([
            $idPengajuan, $tanggalAnalisis, $penghasilan, $estimasiAngsuran,
            $rasio, $catatan !== '' ? $catatan : null, $rekomendasi, current_user_id(), $ts, $ts,
        ]);

        $idStatusNext = get_or_create_ref($pdo, 'status_pengajuan', 'id_status_pengajuan', 'nama_status', 'Menunggu Keputusan');
        $pdo->prepare('UPDATE pengajuan_pinjaman SET id_status_pengajuan = ?, updated_at = ? WHERE id_pengajuan = ?')
            ->execute([$idStatusNext, $ts, $idPengajuan]);

        $pdo->commit();
        set_flash('success', "Analisis kelayakan untuk {$pj['no_pengajuan']} ({$rekomendasi}, rasio {$rasio}%) berhasil disimpan dan diteruskan ke Manajer.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal menyimpan hasil analisis: ' . $e->getMessage());
    }
    redirect_to('analisis_pinjaman.php');
}

// Antrean yang masih Menunggu Analisis
$antrean = $pdo->query(
    "SELECT pp.*, a.no_anggota, a.nama_lengkap, a.penghasilan_per_bulan, uk.nama_unit
     FROM pengajuan_pinjaman pp
     JOIN anggota a ON a.id_anggota = pp.id_anggota
     JOIN unit_kerja uk ON uk.id_unit_kerja = a.id_unit_kerja
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
     WHERE sp.nama_status = 'Menunggu Analisis'
     ORDER BY pp.tanggal_pengajuan ASC, pp.id_pengajuan ASC"
)->fetchAll();

$selectedId = (int)($_GET['id'] ?? 0);
$selected = null;
foreach ($antrean as $item) {
    if ($selectedId === 0 || (int)$item['id_pengajuan'] === $selectedId) {
        $selected = $item;
        break;
    }
}

// Riwayat analisis terakhir
$riwayat = $pdo->query(
    'SELECT ap.*, pp.no_pengajuan, pp.jumlah_diminta, pp.tenor_bulan, a.nama_lengkap, u.nama_lengkap AS nama_analis
     FROM analisis_pinjaman ap
     JOIN pengajuan_pinjaman pp ON pp.id_pengajuan = ap.id_pengajuan
     JOIN anggota a ON a.id_anggota = pp.id_anggota
     JOIN pengguna u ON u.id_pengguna = ap.id_pengguna_analis
     ORDER BY ap.id_analisis DESC LIMIT 10'
)->fetchAll();

$defaultEstimasi = 0;
$defaultRasio = 0;
if ($selected) {
    $pokok = (float)$selected['jumlah_diminta'] / max(1, (int)$selected['tenor_bulan']);
    $bunga = (float)$selected['jumlah_diminta'] * 0.015; // estimasi jasa 1.5%/bln
    $defaultEstimasi = round($pokok + $bunga, 2);
    $gaji = max(1, (float)$selected['penghasilan_per_bulan']);
    $defaultRasio = round(($defaultEstimasi / $gaji) * 100, 2);
}

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Analisis Kelayakan Pinjaman</h4>
    <p class="text-muted small mb-0">Evaluasi rasio penghasilan, estimasi angsuran bulanan, dan rekomendasi kelayakan oleh Analis.</p>
</div>

<div class="row g-4 mb-4">
    <!-- Antrean Pengajuan -->
    <div class="col-lg-5">
        <div class="table-card">
            <div class="p-3 border-bottom bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Antrean Perlu Dianalisis</span>
                <span class="badge bg-warning text-dark"><?= count($antrean) ?></span>
            </div>
            <?php if (empty($antrean)): ?>
                <div class="p-4 text-center text-muted small">Semua pengajuan pinjaman sudah dianalisis.</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($antrean as $item): ?>
                        <?php $isActive = $selected && (int)$selected['id_pengajuan'] === (int)$item['id_pengajuan']; ?>
                        <a href="analisis_pinjaman.php?id=<?= (int)$item['id_pengajuan'] ?>" class="list-group-item list-group-item-action <?= $isActive ? 'active' : '' ?>">
                            <div class="d-flex justify-content-between">
                                <strong><?= e($item['no_pengajuan']) ?></strong>
                                <small><?= e($item['tanggal_pengajuan']) ?></small>
                            </div>
                            <div><?= e($item['nama_lengkap']) ?> (<?= e($item['no_anggota']) ?>)</div>
                            <small>Pengajuan: <?= rupiah($item['jumlah_diminta']) ?> (<?= (int)$item['tenor_bulan'] ?> Bulan)</small>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Hasil Analisis -->
    <div class="col-lg-7">
        <?php if (!$selected): ?>
            <div class="stat-card text-center py-5 text-muted">
                <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                Tidak ada berkas pengajuan yang menunggu analisis saat ini.
            </div>
        <?php else: ?>
            <form class="stat-card" method="POST" action="analisis_pinjaman.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id_pengajuan" value="<?= (int)$selected['id_pengajuan'] ?>">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">
                    Lembar Analisis: <?= e($selected['no_pengajuan']) ?> (<?= e($selected['nama_lengkap']) ?>)
                </h6>
                <div class="alert alert-light border small mb-3">
                    <strong>Info Pemohon:</strong> Unit <?= e($selected['nama_unit']) ?> |
                    Penghasilan Bulanan <strong><?= rupiah($selected['penghasilan_per_bulan']) ?></strong> |
                    Pengajuan <strong><?= rupiah($selected['jumlah_diminta']) ?></strong> (<?= (int)$selected['tenor_bulan'] ?> bln)<br>
                    <strong>Tujuan:</strong> <?= e($selected['tujuan_pinjaman']) ?>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Analisis *</label>
                        <input type="date" name="tanggal_analisis" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Penghasilan Tercatat (Rp) *</label>
                        <input type="number" step="0.01" name="penghasilan_tercatat" id="inGaji" class="form-control" value="<?= (float)$selected['penghasilan_per_bulan'] ?>" oninput="hitungRasio()" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Estimasi Angsuran / Bulan (Rp) *</label>
                        <input type="number" step="0.01" name="estimasi_angsuran" id="inAngsuran" class="form-control" value="<?= $defaultEstimasi ?>" oninput="hitungRasio()" required>
                        <small class="text-muted">Otomatis dihitung pokok + jasa 1,5%/bln (dapat disesuaikan).</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Rasio Angsuran terhadap Penghasilan (%)</label>
                        <input type="text" id="outRasio" class="form-control bg-light fw-bold" value="<?= number_format($defaultRasio, 2) ?> %" readonly>
                        <small class="text-muted">Ideal &le; 35% dari penghasilan bulanan.</small>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Rekomendasi Kelayakan *</label>
                        <select name="rekomendasi" class="form-select" required>
                            <option value="Layak" <?= $defaultRasio <= 35 ? 'selected' : '' ?>>Layak</option>
                            <option value="Layak dengan Catatan" <?= $defaultRasio > 35 && $defaultRasio <= 45 ? 'selected' : '' ?>>Layak dengan Catatan</option>
                            <option value="Tidak Layak" <?= $defaultRasio > 45 ? 'selected' : '' ?>>Tidak Layak</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan Analis</label>
                        <textarea name="catatan_analisis" class="form-control" rows="3" placeholder="Tuliskan hasil verifikasi kemampuan bayar & riwayat kewajiban..."></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Simpan Hasil Analisis & Teruskan ke Manajer
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Riwayat Analisis -->
<div class="table-card">
    <div class="p-3 border-bottom bg-white fw-bold">Riwayat Analisis Terbaru</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>No. Pengajuan</th>
                    <th>Anggota</th>
                    <th>Tanggal</th>
                    <th>Estimasi Angsuran</th>
                    <th>Rasio</th>
                    <th>Rekomendasi</th>
                    <th>Analis</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat analisis.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['no_pengajuan']) ?></td>
                            <td><?= e($r['nama_lengkap']) ?></td>
                            <td><?= e($r['tanggal_analisis']) ?></td>
                            <td><?= rupiah($r['estimasi_angsuran']) ?></td>
                            <td><?= number_format((float)$r['rasio_angsuran'], 2) ?>%</td>
                            <td>
                                <?php
                                $b = match ($r['rekomendasi']) {
                                    'Layak' => 'bg-success',
                                    'Tidak Layak' => 'bg-danger',
                                    default => 'bg-warning text-dark',
                                };
                                ?>
                                <span class="badge <?= $b ?>"><?= e($r['rekomendasi']) ?></span>
                            </td>
                            <td><?= e($r['nama_analis']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function hitungRasio() {
    const gaji = parseFloat(document.getElementById('inGaji')?.value || 0);
    const ang = parseFloat(document.getElementById('inAngsuran')?.value || 0);
    const out = document.getElementById('outRasio');
    if (!out) return;
    if (gaji > 0) {
        out.value = ((ang / gaji) * 100).toFixed(2) + ' %';
    } else {
        out.value = '0.00 %';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
