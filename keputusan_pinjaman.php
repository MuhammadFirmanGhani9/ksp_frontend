<?php
require_once __DIR__ . '/config/app.php';
require_login();
require_role(['Admin', 'Manajer']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('keputusan_pinjaman.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'keputusan') {
        $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
        $hasil = trim((string)($_POST['keputusan'] ?? ''));
        $tanggal = trim((string)($_POST['tanggal_keputusan'] ?? today_date()));
        $plafon = (float)($_POST['plafon_disetujui'] ?? 0);
        $tenor = (int)($_POST['tenor_disetujui'] ?? 0);
        $bunga = (float)($_POST['persen_jasa'] ?? 1.5);
        $catatan = trim((string)($_POST['ketentuan_lain'] ?? ''));

        if ($idPengajuan <= 0 || !in_array($hasil, ['Disetujui', 'Ditolak'], true)) {
            set_flash('danger', 'Data keputusan pinjaman tidak valid.');
            redirect_to('keputusan_pinjaman.php');
        }

        try {
            $pdo->beginTransaction();

            $stmtPj = $pdo->prepare('SELECT * FROM pengajuan_pinjaman WHERE id_pengajuan = ? FOR UPDATE');
            $stmtPj->execute([$idPengajuan]);
            $pj = $stmtPj->fetch();
            if (!$pj) {
                throw new RuntimeException('Pengajuan pinjaman tidak ditemukan.');
            }

            if ($hasil === 'Ditolak') {
                $plafon = 0;
                $tenor = 0;
                $bunga = 0;
            } elseif ($plafon <= 0 || $tenor <= 0) {
                throw new RuntimeException('Plafon dan tenor disetujui harus lebih dari 0.');
            }

            $ts = now_ts();
            $stmtKep = $pdo->prepare(
                'INSERT INTO keputusan_pinjaman (
                    id_pengajuan, tanggal_keputusan, hasil, jumlah_disetujui, tenor_disetujui,
                    bunga_persen, catatan, id_pengguna_pemutus, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtKep->execute([
                $idPengajuan, $tanggal, $hasil, $plafon, $tenor,
                $bunga, $catatan !== '' ? $catatan : null, current_user_id(), $ts, $ts,
            ]);
            $idKeputusan = (int)$pdo->lastInsertId();

            $ym = date('Ym', strtotime($tanggal));
            $noSurat = generate_code($pdo, 'surat_pinjaman', 'no_surat', "SK-PNJ-{$ym}-", 3);
            $jenisSurat = $hasil === 'Disetujui' ? 'Persetujuan' : 'Penolakan';
            $stmtSrt = $pdo->prepare(
                'INSERT INTO surat_pinjaman (no_surat, id_keputusan, jenis_surat, tanggal_surat, id_pengguna_pembuat, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtSrt->execute([$noSurat, $idKeputusan, $jenisSurat, $tanggal, current_user_id(), $ts, $ts]);

            $idStatus = get_or_create_ref($pdo, 'status_pengajuan', 'id_status_pengajuan', 'nama_status', $hasil);
            $pdo->prepare('UPDATE pengajuan_pinjaman SET id_status_pengajuan = ?, updated_at = ? WHERE id_pengajuan = ?')
                ->execute([$idStatus, $ts, $idPengajuan]);

            $pdo->commit();
            set_flash('success', "Keputusan ({$hasil}) untuk {$pj['no_pengajuan']} disimpan dan surat {$noSurat} diterbitkan.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menyimpan keputusan: ' . $e->getMessage());
        }
        redirect_to('keputusan_pinjaman.php');
    }

    if ($action === 'akad') {
        $idKeputusan = (int)($_POST['id_keputusan'] ?? 0);
        $tanggalPerjanjian = trim((string)($_POST['tanggal_perjanjian'] ?? today_date()));
        $tglJatuhTempo1 = trim((string)($_POST['tanggal_jatuh_tempo_pertama'] ?? ''));

        if ($idKeputusan <= 0) {
            set_flash('danger', 'Pilih keputusan pinjaman yang akan dibuatkan akad.');
            redirect_to('keputusan_pinjaman.php');
        }
        if ($tglJatuhTempo1 === '') {
            $tglJatuhTempo1 = date('Y-m-d', strtotime($tanggalPerjanjian . ' +1 month'));
        }

        try {
            $pdo->beginTransaction();

            $stmtK = $pdo->prepare(
                'SELECT kp.*, pp.id_anggota, pp.no_pengajuan
                 FROM keputusan_pinjaman kp
                 JOIN pengajuan_pinjaman pp ON pp.id_pengajuan = kp.id_pengajuan
                 WHERE kp.id_keputusan = ? FOR UPDATE'
            );
            $stmtK->execute([$idKeputusan]);
            $kep = $stmtK->fetch();
            if (!$kep || $kep['hasil'] !== 'Disetujui') {
                throw new RuntimeException('Keputusan tidak ditemukan atau tidak berstatus Disetujui.');
            }

            $chkPin = $pdo->prepare('SELECT COUNT(*) FROM pinjaman WHERE id_keputusan = ?');
            $chkPin->execute([$idKeputusan]);
            if ((int)$chkPin->fetchColumn() > 0) {
                throw new RuntimeException('Akad pinjaman untuk keputusan ini sudah dibuat sebelumnya.');
            }

            $pokok = (float)$kep['jumlah_disetujui'];
            $tenor = (int)$kep['tenor_disetujui'];
            $bungaPersen = (float)$kep['bunga_persen'];

            $pokokPerBulan = round($pokok / $tenor, 2);
            $bungaPerBulan = round($pokok * ($bungaPersen / 100), 2);
            $angsuranPerBulan = $pokokPerBulan + $bungaPerBulan;

            $idStatusPinjaman = get_or_create_ref($pdo, 'status_pinjaman', 'id_status_pinjaman', 'nama_status', 'Menunggu Pencairan');
            $ym = date('Ym', strtotime($tanggalPerjanjian));
            $noPinjaman = generate_code($pdo, 'pinjaman', 'no_pinjaman', "KRD-{$ym}-", 3);
            $ts = now_ts();

            $stmtPin = $pdo->prepare(
                'INSERT INTO pinjaman (
                    no_pinjaman, id_keputusan, id_anggota, pokok_pinjaman, bunga_persen,
                    tenor_bulan, angsuran_per_bulan, sisa_pokok, tanggal_mulai, id_status_pinjaman,
                    created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtPin->execute([
                $noPinjaman, $idKeputusan, (int)$kep['id_anggota'], $pokok, $bungaPersen,
                $tenor, $angsuranPerBulan, $pokok, $tanggalPerjanjian, $idStatusPinjaman,
                $ts, $ts,
            ]);
            $idPinjaman = (int)$pdo->lastInsertId();

            // Terbitkan surat akad perjanjian di surat_pinjaman
            $noAkad = generate_code($pdo, 'surat_pinjaman', 'no_surat', "PK-KSP-{$ym}-", 3);
            $pdo->prepare(
                'INSERT INTO surat_pinjaman (no_surat, id_keputusan, jenis_surat, tanggal_surat, id_pengguna_pembuat, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noAkad, $idKeputusan, 'Akad Perjanjian', $tanggalPerjanjian, current_user_id(), $ts, $ts]);

            // Generate otomatis seluruh jadwal_angsuran
            $stmtJdw = $pdo->prepare(
                'INSERT INTO jadwal_angsuran (
                    id_pinjaman, angsuran_ke, tanggal_jatuh_tempo, pokok_tagihan,
                    bunga_tagihan, total_tagihan, status, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $sisaAlokasiPokok = $pokok;
            for ($i = 1; $i <= $tenor; $i++) {
                $jatuhTempo = date('Y-m-d', strtotime($tglJatuhTempo1 . ' +' . ($i - 1) . ' month'));
                $pokokBulanIni = ($i === $tenor) ? round($sisaAlokasiPokok, 2) : $pokokPerBulan;
                $sisaAlokasiPokok -= $pokokBulanIni;
                $totalTagihan = round($pokokBulanIni + $bungaPerBulan, 2);

                $stmtJdw->execute([
                    $idPinjaman, $i, $jatuhTempo, $pokokBulanIni,
                    $bungaPerBulan, $totalTagihan, 'Belum Bayar', $ts, $ts,
                ]);
            }

            $pdo->commit();
            set_flash('success', "Akad pinjaman {$noPinjaman} (Surat {$noAkad}) dan {$tenor} jadwal angsuran berhasil dibuat. Silakan lanjutkan pencairan dana di menu Pencairan & Angsuran.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal membuat akad pinjaman: ' . $e->getMessage());
        }
        redirect_to('keputusan_pinjaman.php');
    }
}

// Daftar pengajuan yang sudah dianalisis (beserta status keputusan & akad)
$listData = $pdo->query(
    'SELECT pp.*, a.no_anggota, a.nama_lengkap, sp.nama_status,
            ap.rekomendasi, ap.rasio_angsuran, ap.estimasi_angsuran, ap.catatan_analisis,
            kp.id_keputusan, kp.hasil AS hasil_keputusan, kp.jumlah_disetujui, kp.tenor_disetujui, kp.bunga_persen,
            p.id_pinjaman, p.no_pinjaman
     FROM pengajuan_pinjaman pp
     JOIN anggota a ON a.id_anggota = pp.id_anggota
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pp.id_status_pengajuan
     JOIN analisis_pinjaman ap ON ap.id_analisis = (
         SELECT MAX(ap2.id_analisis) FROM analisis_pinjaman ap2 WHERE ap2.id_pengajuan = pp.id_pengajuan
     )
     LEFT JOIN keputusan_pinjaman kp ON kp.id_keputusan = (
         SELECT MAX(kp2.id_keputusan) FROM keputusan_pinjaman kp2 WHERE kp2.id_pengajuan = pp.id_pengajuan
     )
     LEFT JOIN pinjaman p ON p.id_keputusan = kp.id_keputusan
     ORDER BY pp.id_pengajuan DESC'
)->fetchAll();

$autoNoSurat = generate_code($pdo, 'surat_pinjaman', 'no_surat', 'SK-PNJ-' . date('Ym') . '-', 3);
$autoNoPinjaman = generate_code($pdo, 'pinjaman', 'no_pinjaman', 'KRD-' . date('Ym') . '-', 3);
$autoNoAkad = generate_code($pdo, 'surat_pinjaman', 'no_surat', 'PK-KSP-' . date('Ym') . '-', 3);

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Keputusan Manajer & Pembuatan Akad Pinjaman</h4>
    <p class="text-muted small mb-0">Persetujuan plafon, penerbitan surat keputusan, dan penyusunan perjanjian akad pinjaman.</p>
</div>

<div class="table-card mb-4">
    <div class="p-3 border-bottom bg-white fw-bold">Pengajuan Selesai Dianalisis</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pengajuan</th>
                    <th>Anggota</th>
                    <th>Rekomendasi Analis</th>
                    <th>Keputusan & Akad</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listData)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan pinjaman yang selesai dianalisis.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listData as $row): ?>
                        <tr>
                            <td class="fw-semibold text-primary">
                                <?= e($row['no_pengajuan']) ?>
                                <br><small class="text-muted"><?= e($row['tanggal_pengajuan']) ?></small>
                            </td>
                            <td>
                                <?= e($row['nama_lengkap']) ?>
                                <br><small class="text-muted"><?= e($row['no_anggota']) ?></small>
                            </td>
                            <td>
                                <?php
                                $recBadge = match ($row['rekomendasi']) {
                                    'Layak' => 'bg-success',
                                    'Tidak Layak' => 'bg-danger',
                                    default => 'bg-warning text-dark',
                                };
                                ?>
                                <span class="badge <?= $recBadge ?>"><?= e($row['rekomendasi']) ?></span>
                                — <?= rupiah($row['jumlah_diminta']) ?> (<?= (int)$row['tenor_bulan'] ?> Bln)
                                <br><small class="text-muted">Rasio angsuran: <?= number_format((float)$row['rasio_angsuran'], 2) ?>%</small>
                            </td>
                            <td>
                                <?php if (!empty($row['no_pinjaman'])): ?>
                                    <span class="badge bg-primary">Akad: <?= e($row['no_pinjaman']) ?></span>
                                <?php elseif (!empty($row['hasil_keputusan'])): ?>
                                    <span class="badge <?= $row['hasil_keputusan'] === 'Disetujui' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= e($row['hasil_keputusan']) ?>
                                    </span>
                                    <?php if ($row['hasil_keputusan'] === 'Disetujui'): ?>
                                        <br><small class="text-muted"><?= rupiah($row['jumlah_disetujui']) ?> / <?= (int)$row['tenor_disetujui'] ?> bln (<?= (float)$row['bunga_persen'] ?>%)</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark"><?= e($row['nama_status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (empty($row['id_keputusan'])): ?>
                                    <button class="btn btn-sm btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalKeputusan"
                                            onclick="isiModalKeputusan(<?= (int)$row['id_pengajuan'] ?>, '<?= e($row['no_pengajuan']) ?>', '<?= e($row['nama_lengkap']) ?>', <?= (float)$row['jumlah_diminta'] ?>, <?= (int)$row['tenor_bulan'] ?>)">
                                        <i class="bi bi-gavel"></i> Putuskan
                                    </button>
                                <?php elseif ($row['hasil_keputusan'] === 'Disetujui' && empty($row['id_pinjaman'])): ?>
                                    <button class="btn btn-sm btn-outline-dark"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalAkad"
                                            onclick="isiModalAkad(<?= (int)$row['id_keputusan'] ?>, '<?= e($row['no_pengajuan']) ?>', '<?= e($row['nama_lengkap']) ?>')">
                                        <i class="bi bi-file-earmark-ruled"></i> Buat Akad
                                    </button>
                                <?php elseif (!empty($row['id_pinjaman'])): ?>
                                    <a href="angsuran_pinjaman.php?id_pinjaman=<?= (int)$row['id_pinjaman'] ?>" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-cash-stack"></i> Lihat Pinjaman
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Ditolak</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Keputusan Manajer -->
<div class="modal fade" id="modalKeputusan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="keputusan_pinjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="keputusan">
            <input type="hidden" name="id_pengajuan" id="kepIdPengajuan" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Keputusan Pinjaman & Penerbitan Surat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="kepLabel">-</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Keputusan Manajer *</label>
                        <select name="keputusan" class="form-select">
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Keputusan *</label>
                        <input type="date" name="tanggal_keputusan" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Plafon Disetujui (Rp)</label>
                        <input type="number" name="plafon_disetujui" id="kepPlafon" class="form-control" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tenor Disetujui (Bulan)</label>
                        <input type="number" name="tenor_disetujui" id="kepTenor" class="form-control" value="12" min="1" max="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Persen Jasa (% / bln)</label>
                        <input type="number" step="0.01" name="persen_jasa" class="form-control" value="1.50">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Ketentuan Lain / Alasan Penolakan</label>
                        <textarea name="ketentuan_lain" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">No. Surat Keputusan (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoSurat) ?>" readonly>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Simpan Keputusan & Terbitkan Surat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Akad Perjanjian Pinjaman -->
<div class="modal fade" id="modalAkad" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" action="keputusan_pinjaman.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="akad">
            <input type="hidden" name="id_keputusan" id="akadIdKeputusan" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pembuatan Akad Perjanjian Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="akadLabel">-</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Pinjaman (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoPinjaman) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Surat Akad (Otomatis)</label>
                        <input type="text" class="form-control bg-light" value="<?= e($autoNoAkad) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Perjanjian *</label>
                        <input type="date" name="tanggal_perjanjian" class="form-control" value="<?= today_date() ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jatuh Tempo Angsuran Pertama *</label>
                        <input type="date" name="tanggal_jatuh_tempo_pertama" class="form-control" value="<?= date('Y-m-d', strtotime('+1 month')) ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Sahkan Akad & Generate Jadwal Angsuran</button>
            </div>
        </form>
    </div>
</div>

<script>
function isiModalKeputusan(id, noPnj, nama, plafon, tenor) {
    document.getElementById('kepIdPengajuan').value = id;
    document.getElementById('kepLabel').textContent = 'Pengajuan: ' + noPnj + ' — ' + nama;
    document.getElementById('kepPlafon').value = plafon;
    document.getElementById('kepTenor').value = tenor;
}
function isiModalAkad(idKep, noPnj, nama) {
    document.getElementById('akadIdKeputusan').value = idKep;
    document.getElementById('akadLabel').textContent = 'Pembuatan Akad untuk ' + noPnj + ' — ' + nama;
}
</script>

<?php include 'includes/footer.php'; ?>
