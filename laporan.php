<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'minta') {
        $idJenisLaporan = (int)($_POST['id_jenis_laporan'] ?? 0);
        $bulan = (int)($_POST['bulan'] ?? (int)date('n'));
        $tahun = (int)($_POST['tahun'] ?? (int)date('Y'));
        $catatan = trim((string)($_POST['catatan'] ?? ''));

        if ($idJenisLaporan <= 0 || $bulan < 1 || $bulan > 12) {
            set_flash('danger', 'Pilih jenis laporan dan periode yang valid.');
            redirect_to('laporan.php');
        }

        try {
            $pdo->beginTransaction();

            $idPeriode = get_or_create_periode($pdo, $bulan, $tahun);
            $stPer = $pdo->prepare('SELECT * FROM periode WHERE id_periode = ?');
            $stPer->execute([$idPeriode]);
            $per = $stPer->fetch();

            $stJenis = $pdo->prepare('SELECT nama_laporan FROM jenis_laporan WHERE id_jenis_laporan = ?');
            $stJenis->execute([$idJenisLaporan]);
            $namaLaporan = (string)$stJenis->fetchColumn();

            $ym = sprintf('%04d%02d', $tahun, $bulan);
            $noPermintaan = generate_code($pdo, 'permintaan_laporan', 'no_permintaan', "REQ-LAP-{$ym}-", 3);
            $noLaporan = generate_code($pdo, 'laporan_operasional', 'no_laporan', "LAP-{$ym}-", 3);
            $today = today_date();
            $ts = now_ts();

            $pdo->prepare(
                'INSERT INTO permintaan_laporan (no_permintaan, id_jenis_laporan, id_periode, tanggal_permintaan, id_pengguna_peminta, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noPermintaan, $idJenisLaporan, $idPeriode, $today, current_user_id(), 'Menunggu Pengesahan', $ts, $ts]);
            $idPermintaan = (int)$pdo->lastInsertId();

            // Hitung ringkasan riil dari database untuk periode terpilih
            $stMasuk = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM transaksi_kas WHERE arah = 'Masuk' AND tanggal_transaksi BETWEEN ? AND ?");
            $stMasuk->execute([$per['tanggal_mulai'], $per['tanggal_selesai']]);
            $kasMasuk = (float)$stMasuk->fetchColumn();

            $stKeluar = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM transaksi_kas WHERE arah = 'Keluar' AND tanggal_transaksi BETWEEN ? AND ?");
            $stKeluar->execute([$per['tanggal_mulai'], $per['tanggal_selesai']]);
            $kasKeluar = (float)$stKeluar->fetchColumn();

            $totalSimpanan = (float)$pdo->query("SELECT COALESCE(SUM(saldo), 0) FROM rekening_simpanan WHERE status = 'Aktif'")->fetchColumn();
            $totalSisaPinjaman = (float)$pdo->query("SELECT COALESCE(SUM(sisa_pokok), 0) FROM pinjaman")->fetchColumn();

            $ringkasan = "Periode: " . nama_bulan($bulan) . " {$tahun} ({$per['tanggal_mulai']} s/d {$per['tanggal_selesai']})\n"
                . "Kas Masuk Periode: " . rupiah($kasMasuk) . "\n"
                . "Kas Keluar Periode: " . rupiah($kasKeluar) . "\n"
                . "Surplus/Defisit Kas: " . rupiah($kasMasuk - $kasKeluar) . "\n"
                . "Total Saldo Simpanan Aktif: " . rupiah($totalSimpanan) . "\n"
                . "Total Sisa Pokok Pinjaman: " . rupiah($totalSisaPinjaman)
                . ($catatan !== '' ? "\nCatatan: {$catatan}" : '');

            // Simpan file laporan HTML sederhana di uploads/laporan/
            $lapDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'laporan';
            if (!is_dir($lapDir)) {
                mkdir($lapDir, 0775, true);
            }
            $fileName = $noLaporan . '.txt';
            file_put_contents($lapDir . DIRECTORY_SEPARATOR . $fileName, "KSP DIGITAL - {$namaLaporan}\nNo. Laporan: {$noLaporan}\nTanggal Buat: {$today}\n\n{$ringkasan}\n");
            $relPath = 'uploads/laporan/' . $fileName;

            $pdo->prepare(
                'INSERT INTO laporan_operasional (no_laporan, id_permintaan_laporan, tanggal_buat, ringkasan_isi, path_file, id_pengguna_pembuat, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noLaporan, $idPermintaan, $today, $ringkasan, $relPath, current_user_id(), $ts, $ts]);

            $pdo->commit();
            set_flash('success', "Laporan {$noLaporan} (Permintaan {$noPermintaan}) berhasil disusun dan siap disahkan.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menyusun laporan: ' . $e->getMessage());
        }
        redirect_to('laporan.php');
    }

    if ($action === 'sahkan') {
        $idLaporan = (int)($_POST['id_laporan'] ?? 0);
        $statusPengesahan = trim((string)($_POST['status_pengesahan'] ?? 'Disahkan'));
        $noArsip = trim((string)($_POST['no_arsip'] ?? ''));
        $catatan = trim((string)($_POST['catatan_evaluasi'] ?? ''));

        if ($idLaporan <= 0 || !in_array($statusPengesahan, ['Disahkan', 'Revisi'], true)) {
            set_flash('danger', 'Data pengesahan laporan tidak valid.');
            redirect_to('laporan.php');
        }

        try {
            $pdo->beginTransaction();

            $stLap = $pdo->prepare('SELECT * FROM laporan_operasional WHERE id_laporan = ? FOR UPDATE');
            $stLap->execute([$idLaporan]);
            $lap = $stLap->fetch();
            if (!$lap) {
                throw new RuntimeException('Laporan tidak ditemukan.');
            }

            $ym = date('Ym');
            $noPengesahan = generate_code($pdo, 'pengesahan_laporan', 'no_pengesahan', "SAH-{$ym}-", 3);
            $ts = now_ts();
            $catatanLengkap = ($noArsip !== '' ? "No. Arsip: {$noArsip}" : '') . ($catatan !== '' ? " | {$catatan}" : '');

            $pdo->prepare(
                'INSERT INTO pengesahan_laporan (no_pengesahan, id_laporan, tanggal_pengesahan, status, catatan, id_pengguna_pengesah, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noPengesahan, $idLaporan, today_date(), $statusPengesahan, trim($catatanLengkap, ' |'), current_user_id(), $ts, $ts]);

            $pdo->prepare('UPDATE permintaan_laporan SET status = ?, updated_at = ? WHERE id_permintaan_laporan = ?')
                ->execute([$statusPengesahan, $ts, (int)$lap['id_permintaan_laporan']]);

            $pdo->commit();
            set_flash('success', "Pengesahan laporan ({$statusPengesahan}) berhasil disimpan dengan nomor {$noPengesahan}.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mengesahkan laporan: ' . $e->getMessage());
        }
        redirect_to('laporan.php');
    }
}

$listLaporan = $pdo->query(
    'SELECT pl.*, jl.nama_laporan, pr.bulan, pr.tahun, pr.tanggal_mulai, pr.tanggal_selesai,
            lo.id_laporan, lo.no_laporan, lo.ringkasan_isi, lo.path_file, lo.tanggal_buat,
            sl.no_pengesahan, sl.tanggal_pengesahan, sl.catatan AS catatan_pengesahan
     FROM permintaan_laporan pl
     JOIN jenis_laporan jl ON jl.id_jenis_laporan = pl.id_jenis_laporan
     JOIN periode pr ON pr.id_periode = pl.id_periode
     LEFT JOIN laporan_operasional lo ON lo.id_permintaan_laporan = pl.id_permintaan_laporan
     LEFT JOIN pengesahan_laporan sl ON sl.id_pengesahan = (
         SELECT MAX(sl2.id_pengesahan) FROM pengesahan_laporan sl2 WHERE sl2.id_laporan = lo.id_laporan
     )
     ORDER BY pl.id_permintaan_laporan DESC'
)->fetchAll();

$listJenisLaporan = $pdo->query('SELECT * FROM jenis_laporan ORDER BY id_jenis_laporan')->fetchAll();
$autoNoSah = generate_code($pdo, 'pengesahan_laporan', 'no_pengesahan', 'SAH-' . date('Ym') . '-', 3);

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Operasional & Pengesahan Arsip</h4>
        <p class="text-muted small mb-0">Alur permintaan laporan, rekapitulasi saldo dari database, hingga pengesahan arsip oleh pimpinan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalMintaLaporan">
        <i class="bi bi-plus-lg me-1"></i> Buat Permintaan & Susun Laporan
    </button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Laporan / Permintaan</th>
                    <th>Jenis Laporan</th>
                    <th>Periode</th>
                    <th>Status Pengesahan</th>
                    <th>Arsip / File</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listLaporan)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada laporan operasional yang dibuat.</td></tr>
                <?php else: ?>
                    <?php foreach ($listLaporan as $lap): ?>
                        <tr>
                            <td>
                                <strong><?= e($lap['no_laporan'] ?: '-') ?></strong>
                                <br><small class="text-muted">Req: <?= e($lap['no_permintaan']) ?></small>
                            </td>
                            <td><?= e($lap['nama_laporan']) ?></td>
                            <td>
                                <?= e(nama_bulan((int)$lap['bulan']) . ' ' . $lap['tahun']) ?>
                                <br><small class="text-muted"><?= e($lap['tanggal_mulai']) ?> s/d <?= e($lap['tanggal_selesai']) ?></small>
                            </td>
                            <td>
                                <?php
                                $b = match ($lap['status']) {
                                    'Disahkan' => 'bg-success',
                                    'Revisi' => 'bg-danger',
                                    default => 'bg-warning text-dark',
                                };
                                ?>
                                <span class="badge <?= $b ?>"><?= e($lap['status']) ?></span>
                                <?php if (!empty($lap['no_pengesahan'])): ?>
                                    <br><small class="text-muted"><?= e($lap['no_pengesahan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($lap['path_file'])): ?>
                                    <a href="<?= e($lap['path_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0">
                                        <i class="bi bi-file-earmark-text"></i> Unduh
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($lap['catatan_pengesahan'])): ?>
                                    <div class="text-muted mt-1"><?= e($lap['catatan_pengesahan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-info"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalRingkasan"
                                        onclick="lihatRingkasan(this)"
                                        data-judul="<?= e(($lap['no_laporan'] ?: $lap['no_permintaan']) . ' - ' . $lap['nama_laporan']) ?>"
                                        data-isi="<?= e($lap['ringkasan_isi'] ?: 'Belum ada ringkasan.') ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if (!empty($lap['id_laporan']) && $lap['status'] !== 'Disahkan'): ?>
                                    <button class="btn btn-sm btn-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalSahkanLaporan"
                                            onclick="isiSahkan(<?= (int)$lap['id_laporan'] ?>, '<?= e($lap['no_laporan']) ?>')">
                                        <i class="bi bi-patch-check"></i> Sahkan
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Permintaan Laporan -->
<div class="modal fade" id="modalMintaLaporan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="laporan.php">
            <input type="hidden" name="action" value="minta">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Buat Permintaan & Generate Laporan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Laporan *</label>
                    <select name="id_jenis_laporan" class="form-select" required>
                        <?php foreach ($listJenisLaporan as $jl): ?>
                            <option value="<?= (int)$jl['id_jenis_laporan'] ?>"><?= e($jl['nama_laporan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Bulan *</label>
                        <input type="number" name="bulan" class="form-control" min="1" max="12" value="<?= (int)date('n') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Tahun *</label>
                        <input type="number" name="tahun" class="form-control" value="<?= (int)date('Y') ?>" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Permintaan</label>
                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Generate & Kirim Permintaan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pengesahan Laporan -->
<div class="modal fade" id="modalSahkanLaporan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="laporan.php">
            <input type="hidden" name="action" value="sahkan">
            <input type="hidden" name="id_laporan" id="sahIdLaporan" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pengesahan & Pengarsipan Laporan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="sahInfoLabel">-</div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Pengesahan (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoSah) ?>" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Arsip Resmi *</label>
                        <input type="text" name="no_arsip" class="form-control" value="ARS/KSP/<?= date('m/Y') ?>/001" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Hasil Pemeriksaan & Status</label>
                    <select name="status_pengesahan" class="form-select">
                        <option value="Disahkan">Disahkan (Valid & Lengkap)</option>
                        <option value="Revisi">Perlu Revisi</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Evaluasi</label>
                    <textarea name="catatan_evaluasi" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Sahkan Laporan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ringkasan Isi Laporan -->
<div class="modal fade" id="modalRingkasan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="ringJudul">Ringkasan Laporan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre class="bg-light p-3 rounded border small mb-0" id="ringIsi" style="white-space: pre-wrap;"></pre>
            </div>
        </div>
    </div>
</div>

<script>
function isiSahkan(idLap, noLap) {
    document.getElementById('sahIdLaporan').value = idLap;
    document.getElementById('sahInfoLabel').textContent = 'Mengesahkan Laporan: ' + noLap;
}
function lihatRingkasan(btn) {
    document.getElementById('ringJudul').textContent = btn.dataset.judul;
    document.getElementById('ringIsi').textContent = btn.dataset.isi;
}
</script>

<?php include 'includes/footer.php'; ?>
