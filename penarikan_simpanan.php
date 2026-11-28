<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('penarikan_simpanan.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'ajukan') {
        $idRekening = (int)($_POST['id_rekening'] ?? 0);
        $nominal = (float)($_POST['nominal_penarikan'] ?? 0);
        $idMetode = (int)($_POST['id_metode'] ?? 1);
        $idBank = (int)($_POST['id_bank'] ?? 0);
        $noRekTujuan = trim((string)($_POST['no_rekening_tujuan'] ?? ''));
        $alasan = trim((string)($_POST['alasan_penarikan'] ?? ''));

        if ($idRekening <= 0 || $nominal <= 0 || $alasan === '') {
            set_flash('danger', 'Pilih rekening simpanan, isi nominal (> 0), dan alasan penarikan.');
            redirect_to('penarikan_simpanan.php');
        }

        try {
            $pdo->beginTransaction();

            $stmtRek = $pdo->prepare('SELECT rs.*, a.nama_lengkap FROM rekening_simpanan rs JOIN anggota a ON a.id_anggota = rs.id_anggota WHERE rs.id_rekening = ? LIMIT 1');
            $stmtRek->execute([$idRekening]);
            $rek = $stmtRek->fetch();
            if (!$rek) {
                throw new RuntimeException('Rekening simpanan tidak ditemukan.');
            }
            if ((float)$rek['saldo'] < $nominal) {
                throw new RuntimeException('Saldo rekening tidak mencukupi (Saldo tersedia: ' . rupiah($rek['saldo']) . ').');
            }

            $stMet = $pdo->prepare('SELECT nama_metode FROM metode_pembayaran WHERE id_metode_pembayaran = ?');
            $stMet->execute([$idMetode]);
            $namaMetode = (string)$stMet->fetchColumn();
            if (stripos($namaMetode, 'Transfer') !== false && $idBank > 0) {
                $stBk = $pdo->prepare('SELECT nama_bank FROM bank WHERE id_bank = ?');
                $stBk->execute([$idBank]);
                $namaBank = (string)$stBk->fetchColumn();
                $infoMetode = " | Transfer {$namaBank}" . ($noRekTujuan !== '' ? " ({$noRekTujuan})" : '');
            } else {
                $infoMetode = " | {$namaMetode}";
            }

            $idStatus = get_or_create_ref($pdo, 'status_pengajuan', 'id_status_pengajuan', 'nama_status', 'Menunggu Keputusan');
            $noPerm = generate_code($pdo, 'permintaan_penarikan', 'no_permintaan', 'TRK-' . date('Ym') . '-', 3);
            $ts = now_ts();

            $pdo->prepare(
                'INSERT INTO permintaan_penarikan (no_permintaan, id_rekening, tanggal_permintaan, jumlah_diminta, alasan, id_status_pengajuan, id_pengguna_petugas, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noPerm, $idRekening, today_date(), $nominal, $alasan . $infoMetode, $idStatus, current_user_id(), $ts, $ts]);

            $pdo->commit();
            set_flash('success', "Permintaan penarikan {$noPerm} atas nama {$rek['nama_lengkap']} berhasil diajukan.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mengajukan penarikan: ' . $e->getMessage());
        }
        redirect_to('penarikan_simpanan.php');
    }

    if ($action === 'keputusan') {
        $idPermintaan = (int)($_POST['id_permintaan_penarikan'] ?? 0);
        $keputusan = trim((string)($_POST['keputusan'] ?? ''));
        $ditundaSampai = trim((string)($_POST['ditunda_sampai'] ?? ''));
        $ajukanKembali = trim((string)($_POST['dapat_diajukan_kembali'] ?? ''));
        $catatanSurat = trim((string)($_POST['alasan'] ?? ''));
        $idMetodeCair = (int)($_POST['id_metode_cair'] ?? 1);
        $idBankCair = (int)($_POST['id_bank_cair'] ?? 0);
        $noRekCair = trim((string)($_POST['no_rek_cair'] ?? ''));

        if ($idPermintaan <= 0 || !in_array($keputusan, ['Disetujui', 'Ditunda', 'Ditolak'], true)) {
            set_flash('danger', 'Data keputusan penarikan tidak valid.');
            redirect_to('penarikan_simpanan.php');
        }

        try {
            $pdo->beginTransaction();

            $stmtP = $pdo->prepare(
                'SELECT pk.*, rs.saldo, rs.id_anggota, a.nama_lengkap, sp.nama_status
                 FROM permintaan_penarikan pk
                 JOIN rekening_simpanan rs ON rs.id_rekening = pk.id_rekening
                 JOIN anggota a ON a.id_anggota = rs.id_anggota
                 JOIN status_pengajuan sp ON sp.id_status_pengajuan = pk.id_status_pengajuan
                 WHERE pk.id_permintaan_penarikan = ? FOR UPDATE'
            );
            $stmtP->execute([$idPermintaan]);
            $perm = $stmtP->fetch();
            if (!$perm) {
                throw new RuntimeException('Permintaan penarikan tidak ditemukan.');
            }
            if (in_array($perm['nama_status'], ['Disetujui', 'Ditolak', 'Selesai'], true)) {
                throw new RuntimeException('Permintaan penarikan ini sudah memiliki keputusan final.');
            }

            $idStatusBaru = get_or_create_ref($pdo, 'status_pengajuan', 'id_status_pengajuan', 'nama_status', $keputusan);
            $ts = now_ts();
            $today = today_date();

            $pesanParts = ["Keputusan: {$keputusan}."];
            if ($keputusan === 'Ditunda' && $ditundaSampai !== '') {
                $pesanParts[] = "Ditunda sampai: {$ditundaSampai}.";
            }
            if ($ajukanKembali !== '') {
                $pesanParts[] = "Dapat diajukan kembali: {$ajukanKembali}.";
            }
            if ($catatanSurat !== '') {
                $pesanParts[] = "Catatan: {$catatanSurat}";
            }
            $pesanLengkap = implode(' ', $pesanParts);

            $noSurat = generate_code($pdo, 'pemberitahuan_penarikan', 'no_pemberitahuan', 'SRT-TRK-' . date('Ym') . '-', 3);
            $pdo->prepare(
                'INSERT INTO pemberitahuan_penarikan (no_pemberitahuan, id_permintaan_penarikan, tanggal_pemberitahuan, pesan, id_pengguna_pengirim, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$noSurat, $idPermintaan, $today, $pesanLengkap, current_user_id(), $ts, $ts]);

            if ($keputusan === 'Disetujui') {
                $rekStmt = $pdo->prepare('SELECT * FROM rekening_simpanan WHERE id_rekening = ? FOR UPDATE');
                $rekStmt->execute([(int)$perm['id_rekening']]);
                $rek = $rekStmt->fetch();
                $jumlah = (float)$perm['jumlah_diminta'];
                if ((float)$rek['saldo'] < $jumlah) {
                    throw new RuntimeException('Saldo rekening saat ini tidak mencukupi untuk pencairan (' . rupiah($rek['saldo']) . ').');
                }

                $saldoSebelum = (float)$rek['saldo'];
                $saldoSesudah = $saldoSebelum - $jumlah;

                $transferInfo = null;
                if ($idBankCair > 0 && $noRekCair !== '') {
                    $transferInfo = [
                        'id_bank'               => $idBankCair,
                        'no_rekening_tujuan'    => $noRekCair,
                        'nama_pemilik_rekening' => $perm['nama_lengkap'],
                        'no_referensi_transfer' => '',
                    ];
                }

                $idKategoriKas = get_or_create_ref($pdo, 'kategori_kas', 'id_kategori_kas', 'nama_kategori', 'Penarikan Simpanan', ['arus' => 'Keluar']);
                $ketKas = "Penarikan Simpanan {$perm['no_permintaan']} - {$perm['nama_lengkap']}";
                $kas = create_kas_and_kuitansi($pdo, $today, 'Keluar', $idKategoriKas, $idMetodeCair, $jumlah, $ketKas, current_user_id(), $transferInfo);

                $noTrxSmp = generate_code($pdo, 'transaksi_simpanan', 'no_transaksi_simpanan', 'SMP-' . date('Ym') . '-', 4);
                $pdo->prepare(
                    'INSERT INTO transaksi_simpanan (no_transaksi_simpanan, id_rekening, jenis_mutasi, tanggal_transaksi, jumlah, saldo_sebelum, saldo_sesudah, id_transaksi_kas, id_pengguna_petugas, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$noTrxSmp, (int)$rek['id_rekening'], 'Penarikan', $today, $jumlah, $saldoSebelum, $saldoSesudah, $kas['id_transaksi_kas'], current_user_id(), $ts, $ts]);

                $pdo->prepare('UPDATE rekening_simpanan SET saldo = ?, updated_at = ? WHERE id_rekening = ?')
                    ->execute([$saldoSesudah, $ts, (int)$rek['id_rekening']]);
            }

            $pdo->prepare('UPDATE permintaan_penarikan SET id_status_pengajuan = ?, updated_at = ? WHERE id_permintaan_penarikan = ?')
                ->execute([$idStatusBaru, $ts, $idPermintaan]);

            $pdo->commit();
            set_flash('success', "Keputusan penarikan ({$keputusan}) berhasil disimpan dengan surat {$noSurat}.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal memproses keputusan penarikan: ' . $e->getMessage());
        }
        redirect_to('penarikan_simpanan.php');
    }
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$sqlList = 'SELECT pk.*, rs.no_rekening, rs.saldo, a.no_anggota, a.nama_lengkap, js.nama_simpanan, sp.nama_status,
            (SELECT pp.no_pemberitahuan FROM pemberitahuan_penarikan pp WHERE pp.id_permintaan_penarikan = pk.id_permintaan_penarikan ORDER BY pp.id_pemberitahuan DESC LIMIT 1) AS no_surat_terakhir,
            (SELECT pp.tanggal_pemberitahuan FROM pemberitahuan_penarikan pp WHERE pp.id_permintaan_penarikan = pk.id_permintaan_penarikan ORDER BY pp.id_pemberitahuan DESC LIMIT 1) AS tgl_surat_terakhir,
            (SELECT pp.pesan FROM pemberitahuan_penarikan pp WHERE pp.id_permintaan_penarikan = pk.id_permintaan_penarikan ORDER BY pp.id_pemberitahuan DESC LIMIT 1) AS pesan_terakhir
     FROM permintaan_penarikan pk
     JOIN rekening_simpanan rs ON rs.id_rekening = pk.id_rekening
     JOIN anggota a ON a.id_anggota = rs.id_anggota
     JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
     JOIN status_pengajuan sp ON sp.id_status_pengajuan = pk.id_status_pengajuan';
$params = [];
if ($filterStatus !== '') {
    $sqlList .= ' WHERE sp.nama_status = ?';
    $params[] = $filterStatus;
}
$sqlList .= ' ORDER BY pk.id_permintaan_penarikan DESC';
$stmtList = $pdo->prepare($sqlList);
$stmtList->execute($params);
$listPenarikan = $stmtList->fetchAll();

$listRekeningSukarela = $pdo->query(
    "SELECT rs.id_rekening, rs.no_rekening, rs.saldo, a.no_anggota, a.nama_lengkap, js.nama_simpanan
     FROM rekening_simpanan rs
     JOIN anggota a ON a.id_anggota = rs.id_anggota
     JOIN jenis_simpanan js ON js.id_jenis_simpanan = rs.id_jenis_simpanan
     WHERE rs.status = 'Aktif'
     ORDER BY (js.nama_simpanan LIKE '%Sukarela%') DESC, a.nama_lengkap ASC"
)->fetchAll();

$listBank = $pdo->query('SELECT id_bank, nama_bank FROM bank ORDER BY nama_bank')->fetchAll();
$listMetode = $pdo->query("SELECT id_metode_pembayaran, nama_metode FROM metode_pembayaran WHERE nama_metode IN ('Tunai', 'Transfer Bank') ORDER BY id_metode_pembayaran")->fetchAll();
$autoNoPerm = generate_code($pdo, 'permintaan_penarikan', 'no_permintaan', 'TRK-' . date('Ym') . '-', 3);
$autoNoSurat = generate_code($pdo, 'pemberitahuan_penarikan', 'no_pemberitahuan', 'SRT-TRK-' . date('Ym') . '-', 3);

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Permintaan Penarikan Simpanan</h4>
        <p class="text-muted small mb-0">Pengajuan penarikan saldo simpanan serta penerbitan surat keputusan penarikan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTarik">
        <i class="bi bi-plus-lg me-1"></i> Ajukan Penarikan
    </button>
</div>

<div class="table-card">
    <form method="GET" action="penarikan_simpanan.php" class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold small">Daftar Permintaan Penarikan</span>
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <?php foreach (['Menunggu Keputusan', 'Disetujui', 'Ditunda', 'Ditolak'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Formulir</th>
                    <th>Anggota & Rekening</th>
                    <th>Nominal Penarikan</th>
                    <th>Alasan & Info Tujuan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listPenarikan)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada permintaan penarikan simpanan.</td></tr>
                <?php else: ?>
                    <?php foreach ($listPenarikan as $pk): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= e($pk['no_permintaan']) ?>
                                <br><small class="text-muted"><?= e($pk['tanggal_permintaan']) ?></small>
                            </td>
                            <td>
                                <?= e($pk['nama_lengkap']) ?> <br>
                                <small class="text-muted"><?= e($pk['no_anggota']) ?> — <?= e($pk['nama_simpanan']) ?></small>
                            </td>
                            <td class="fw-bold text-danger"><?= rupiah($pk['jumlah_diminta']) ?></td>
                            <td class="small">
                                <?= e($pk['alasan']) ?>
                                <?php if (!empty($pk['no_surat_terakhir'])): ?>
                                    <div class="text-muted mt-1"><i class="bi bi-envelope-check"></i> <?= e($pk['no_surat_terakhir']) ?>: <?= e($pk['pesan_terakhir']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $badge = match ($pk['nama_status']) {
                                    'Disetujui', 'Selesai' => 'bg-success',
                                    'Ditolak' => 'bg-danger',
                                    'Ditunda' => 'bg-secondary',
                                    default => 'bg-warning text-dark',
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= e($pk['nama_status']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (!empty($pk['no_surat_terakhir'])): ?>
                                    <button class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalCetakSurat"
                                            onclick="isiCetakSurat(this)"
                                            data-nosurat="<?= e($pk['no_surat_terakhir']) ?>"
                                            data-tglsurat="<?= e($pk['tgl_surat_terakhir']) ?>"
                                            data-noperm="<?= e($pk['no_permintaan']) ?>"
                                            data-nama="<?= e($pk['nama_lengkap'] . ' (' . $pk['no_anggota'] . ')') ?>"
                                            data-nominal="<?= e(rupiah($pk['jumlah_diminta'])) ?>"
                                            data-pesan="<?= e($pk['pesan_terakhir']) ?>">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if (!in_array($pk['nama_status'], ['Disetujui', 'Ditolak', 'Selesai'], true)): ?>
                                    <button class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalSuratTarik"
                                            onclick="isiModalKeputusan(<?= (int)$pk['id_permintaan_penarikan'] ?>, '<?= e($pk['no_permintaan']) ?>', '<?= e($pk['nama_lengkap']) ?>')">
                                        <i class="bi bi-envelope-paper"></i> Proses
                                    </button>
                                <?php elseif (empty($pk['no_surat_terakhir'])): ?>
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

<!-- Modal Form Pengajuan Penarikan -->
<div class="modal fade" id="modalTarik" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="penarikan_simpanan.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ajukan">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Permintaan Penarikan Simpanan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Formulir (Otomatis)</label>
                    <input type="text" class="form-control bg-light" value="<?= e($autoNoPerm) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Rekening Simpanan Anggota *</label>
                    <select name="id_rekening" class="form-select" required>
                        <?php foreach ($listRekeningSukarela as $rk): ?>
                            <option value="<?= (int)$rk['id_rekening'] ?>">
                                <?= e($rk['no_anggota']) ?> - <?= e($rk['nama_lengkap']) ?> | <?= e($rk['nama_simpanan']) ?> (Saldo: <?= rupiah($rk['saldo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Penarikan (Rp) *</label>
                    <input type="number" name="nominal_penarikan" class="form-control" min="1000" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Metode Pencairan</label>
                        <select name="id_metode" class="form-select">
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Bank Tujuan (Jika Transfer)</label>
                        <select name="id_bank" class="form-select">
                            <option value="0">- Pilih Bank -</option>
                            <?php foreach ($listBank as $bk): ?>
                                <option value="<?= (int)$bk['id_bank'] ?>"><?= e($bk['nama_bank']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Rekening Tujuan</label>
                    <input type="text" name="no_rekening_tujuan" class="form-control" placeholder="Nomor rekening anggota">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan Penarikan *</label>
                    <textarea name="alasan_penarikan" class="form-control" rows="2" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Kirim Permintaan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Penerbitan Surat Pemberitahuan Penarikan -->
<div class="modal fade" id="modalSuratTarik" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="penarikan_simpanan.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="keputusan">
            <input type="hidden" name="id_permintaan_penarikan" id="kepIdPermintaan" value="">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Surat Pemberitahuan Keputusan Penarikan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3" id="kepInfoLabel">Pilih permintaan penarikan.</div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Surat (Otomatis)</label>
                    <input type="text" class="form-control bg-light" value="<?= e($autoNoSurat) ?>" readonly>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Keputusan *</label>
                        <select name="keputusan" class="form-select">
                            <option value="Disetujui">Disetujui (Cairkan Saldo)</option>
                            <option value="Ditunda">Ditunda Sementara</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Metode Pencairan</label>
                        <select name="id_metode_cair" class="form-select">
                            <?php foreach ($listMetode as $mt): ?>
                                <option value="<?= (int)$mt['id_metode_pembayaran'] ?>"><?= e($mt['nama_metode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Bank Transfer (Opsional)</label>
                        <select name="id_bank_cair" class="form-select form-select-sm">
                            <option value="0">- Pilih Bank -</option>
                            <?php foreach ($listBank as $bk): ?>
                                <option value="<?= (int)$bk['id_bank'] ?>"><?= e($bk['nama_bank']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Rekening Tujuan</label>
                        <input type="text" name="no_rek_cair" class="form-control form-control-sm" placeholder="Jika transfer bank">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ditunda Sampai</label>
                        <input type="date" name="ditunda_sampai" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Dapat Diajukan Kembali</label>
                        <input type="date" name="dapat_diajukan_kembali" class="form-control">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan / Catatan Surat</label>
                    <textarea name="alasan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Terbitkan Surat & Proses</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cetak Surat Pemberitahuan -->
<div class="modal fade" id="modalCetakSurat" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header no-print">
                <h6 class="modal-title fw-bold">Surat Pemberitahuan Penarikan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border p-4 rounded bg-white">
                    <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                        <strong>KSP DIGITAL</strong>
                        <span class="text-muted small">No: <span id="srtNo">-</span></span>
                    </div>
                    <p class="small mb-1"><strong>Tanggal Surat:</strong> <span id="srtTgl">-</span></p>
                    <p class="small mb-1"><strong>Ref. Permintaan:</strong> <span id="srtPerm">-</span></p>
                    <p class="small mb-1"><strong>Anggota:</strong> <span id="srtNama">-</span></p>
                    <p class="small mb-3"><strong>Nominal Diminta:</strong> <span id="srtNom">-</span></p>
                    <div class="bg-light p-3 rounded border small" id="srtPesan">-</div>
                </div>
            </div>
            <div class="modal-footer no-print">
                <button type="button" onclick="printModalOnly()" class="btn btn-dark btn-sm"><i class="bi bi-printer me-1"></i> Cetak Surat</button>
            </div>
        </div>
    </div>
</div>

<script>
function isiModalKeputusan(id, noPerm, nama) {
    document.getElementById('kepIdPermintaan').value = id;
    document.getElementById('kepInfoLabel').textContent = 'Permintaan: ' + noPerm + ' — ' + nama;
}
function isiCetakSurat(btn) {
    document.getElementById('srtNo').textContent = btn.dataset.nosurat;
    document.getElementById('srtTgl').textContent = btn.dataset.tglsurat;
    document.getElementById('srtPerm').textContent = btn.dataset.noperm;
    document.getElementById('srtNama').textContent = btn.dataset.nama;
    document.getElementById('srtNom').textContent = btn.dataset.nominal;
    document.getElementById('srtPesan').textContent = btn.dataset.pesan;
}
</script>

<?php include 'includes/footer.php'; ?>
