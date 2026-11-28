<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

// Ambil data master untuk dropdown
$listStatusPerkawinan = $pdo->query('SELECT id_status_perkawinan, nama_status FROM status_perkawinan ORDER BY id_status_perkawinan')->fetchAll();
$listPekerjaan = $pdo->query('SELECT id_pekerjaan, nama_pekerjaan FROM pekerjaan ORDER BY id_pekerjaan')->fetchAll();
$listUnitKerja = $pdo->query('SELECT id_unit_kerja, nama_unit FROM unit_kerja ORDER BY id_unit_kerja')->fetchAll();
$listJenisDokumen = $pdo->query('SELECT id_jenis_dokumen, nama_dokumen FROM jenis_dokumen ORDER BY id_jenis_dokumen')->fetchAll();
$listStatusKeanggotaan = $pdo->query('SELECT id_status_keanggotaan, nama_status FROM status_keanggotaan ORDER BY id_status_keanggotaan')->fetchAll();

// Generate nomor otomatis
$ym = date('Ym');
$autoNoFormulir = generate_code($pdo, 'pendaftaran_anggota', 'no_formulir', "REG-{$ym}-", 3);
$autoNoBukti = generate_code($pdo, 'pendaftaran_anggota', 'no_bukti_pendaftaran', "BKT-REG-{$ym}-", 3);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('pendaftaran_anggota.php');
    $nik = trim((string)($_POST['nik'] ?? ''));
    $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
    $tempatLahir = trim((string)($_POST['tempat_lahir'] ?? ''));
    $tanggalLahir = trim((string)($_POST['tanggal_lahir'] ?? ''));
    $jenisKelamin = ($_POST['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
    $idStatusPerkawinan = (int)($_POST['id_status_perkawinan'] ?? 0);
    $noHp = trim((string)($_POST['no_hp'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $alamat = trim((string)($_POST['alamat'] ?? ''));
    $nip = trim((string)($_POST['nip_id_karyawan'] ?? ''));
    $penghasilan = (float)($_POST['penghasilan_per_bulan'] ?? 0);
    $idPekerjaan = (int)($_POST['id_pekerjaan'] ?? 0);
    $idUnitKerja = (int)($_POST['id_unit_kerja'] ?? 0);
    $tanggalDaftar = trim((string)($_POST['tanggal_daftar'] ?? today_date()));
    $catatan = trim((string)($_POST['catatan'] ?? ''));
    $idStatusKeanggotaan = (int)($_POST['id_status_keanggotaan'] ?? 0);

    if ($nik === '' || strlen($nik) !== 16 || !ctype_digit($nik)) {
        set_flash('danger', 'NIK harus terdiri dari 16 digit angka.');
        redirect_to('pendaftaran_anggota.php');
    }
    if ($namaLengkap === '' || $nip === '' || $noHp === '') {
        set_flash('danger', 'Nama lengkap, No. HP, dan NIP/ID Karyawan wajib diisi.');
        redirect_to('pendaftaran_anggota.php');
    }
    if ($email === '') {
        $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nip)) . '@anggota.ksp.local';
    }
    if ($alamat === '') {
        $alamat = '-';
    }

    try {
        $pdo->beginTransaction();

        // Cek duplikat NIK / NIP
        $dup = $pdo->prepare('SELECT no_anggota, nik, nip_id_karyawan FROM anggota WHERE nik = ? OR nip_id_karyawan = ? LIMIT 1');
        $dup->execute([$nik, $nip]);
        if ($existing = $dup->fetch()) {
            throw new RuntimeException('NIK atau NIP/ID Karyawan sudah terdaftar atas nomor anggota ' . $existing['no_anggota'] . '.');
        }

        if ($idStatusKeanggotaan <= 0) {
            $idStatusKeanggotaan = get_or_create_ref($pdo, 'status_keanggotaan', 'id_status_keanggotaan', 'nama_status', 'Menunggu Verifikasi');
        }

        $tahun = date('Y', strtotime($tanggalDaftar));
        $noAnggota = generate_code($pdo, 'anggota', 'no_anggota', "ANG-{$tahun}-", 4);
        $noFormulir = generate_code($pdo, 'pendaftaran_anggota', 'no_formulir', 'REG-' . date('Ym', strtotime($tanggalDaftar)) . '-', 3);
        $noBukti = generate_code($pdo, 'pendaftaran_anggota', 'no_bukti_pendaftaran', 'BKT-REG-' . date('Ym', strtotime($tanggalDaftar)) . '-', 3);
        $ts = now_ts();

        $stmtAng = $pdo->prepare(
            'INSERT INTO anggota (
                no_anggota, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin,
                id_status_perkawinan, alamat, no_hp, email, id_pekerjaan, id_unit_kerja,
                nip_id_karyawan, penghasilan_per_bulan, id_status_keanggotaan, tanggal_aktif,
                created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtAng->execute([
            $noAnggota, $nik, $namaLengkap, $tempatLahir, $tanggalLahir, $jenisKelamin,
            $idStatusPerkawinan, $alamat, $noHp, $email, $idPekerjaan, $idUnitKerja,
            $nip, $penghasilan, $idStatusKeanggotaan, $tanggalDaftar,
            $ts, $ts,
        ]);
        $idAnggota = (int)$pdo->lastInsertId();

        $stmtReg = $pdo->prepare(
            'INSERT INTO pendaftaran_anggota (
                no_formulir, no_bukti_pendaftaran, id_anggota, id_pengguna_penerima,
                tanggal_daftar, catatan, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtReg->execute([
            $noFormulir, $noBukti, $idAnggota, current_user_id(),
            $tanggalDaftar, $catatan !== '' ? $catatan : null, $ts, $ts,
        ]);

        // Upload dokumen syarat jika ada file dikirim
        if (!empty($_FILES['dokumen']['name']) && is_array($_FILES['dokumen']['name'])) {
            $stmtDok = $pdo->prepare(
                'INSERT INTO dokumen_anggota (id_anggota, id_jenis_dokumen, path_file, tanggal_upload, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($_FILES['dokumen']['name'] as $idJenisDok => $fileName) {
                if (empty($fileName)) {
                    continue;
                }
                $singleFile = [
                    'name'     => $_FILES['dokumen']['name'][$idJenisDok],
                    'type'     => $_FILES['dokumen']['type'][$idJenisDok],
                    'tmp_name' => $_FILES['dokumen']['tmp_name'][$idJenisDok],
                    'error'    => $_FILES['dokumen']['error'][$idJenisDok],
                    'size'     => $_FILES['dokumen']['size'][$idJenisDok],
                ];
                $savedPath = handle_upload($singleFile, 'dokumen_anggota');
                if ($savedPath) {
                    $stmtDok->execute([$idAnggota, (int)$idJenisDok, $savedPath, $tanggalDaftar, $ts, $ts]);
                }
            }
        }

        // Buka otomatis rekening simpanan (Pokok, Wajib, Sukarela)
        $jenisList = $pdo->query('SELECT id_jenis_simpanan FROM jenis_simpanan ORDER BY id_jenis_simpanan')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($jenisList as $idJs) {
            get_or_create_rekening($pdo, $idAnggota, (int)$idJs);
        }

        $pdo->commit();
        set_flash('success', "Pendaftaran anggota {$namaLengkap} ({$noAnggota}) berhasil disimpan dengan No. Formulir {$noFormulir}.");
        redirect_to('data_anggota.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal menyimpan pendaftaran: ' . $e->getMessage());
        redirect_to('pendaftaran_anggota.php');
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pendaftaran Anggota Baru</h4>
        <p class="text-muted small mb-0">Input biodata anggota, data kepegawaian, dan berkas persyaratan.</p>
    </div>
    <a href="data_anggota.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Anggota
    </a>
</div>

<form action="pendaftaran_anggota.php" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <!-- Kolom Kiri: Biodata & Kepegawaian -->
        <div class="col-lg-8">
            <div class="stat-card mb-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">1. Data Pribadi Anggota</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIK (16 Digit) *</label>
                        <input type="text" name="nik" class="form-control" maxlength="16" minlength="16" pattern="\d{16}" placeholder="1371xxxxxxxxxxxx" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" class="form-control" placeholder="Sesuai KTP" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tempat Lahir *</label>
                        <input type="text" name="tempat_lahir" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Lahir *</label>
                        <input type="date" name="tanggal_lahir" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Perkawinan</label>
                        <select name="id_status_perkawinan" class="form-select" required>
                            <?php foreach ($listStatusPerkawinan as $st): ?>
                                <option value="<?= (int)$st['id_status_perkawinan'] ?>"><?= e($st['nama_status']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp *</label>
                        <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email *</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap *</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan" required></textarea>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">2. Data Kepegawaian & Penghasilan</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIP / ID Karyawan *</label>
                        <input type="text" name="nip_id_karyawan" class="form-control" placeholder="EMP-xxxx" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Penghasilan Per Bulan (Rp) *</label>
                        <input type="number" name="penghasilan_per_bulan" class="form-control" min="0" placeholder="5000000" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pekerjaan / Jabatan</label>
                        <select name="id_pekerjaan" class="form-select" required>
                            <?php foreach ($listPekerjaan as $pk): ?>
                                <option value="<?= (int)$pk['id_pekerjaan'] ?>"><?= e($pk['nama_pekerjaan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unit Kerja</label>
                        <select name="id_unit_kerja" class="form-select" required>
                            <?php foreach ($listUnitKerja as $uk): ?>
                                <option value="<?= (int)$uk['id_unit_kerja'] ?>"><?= e($uk['nama_unit']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Administrasi Pendaftaran & Upload Dokumen -->
        <div class="col-lg-4">
            <div class="stat-card mb-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">3. Registrasi Formulir</h6>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Formulir (Otomatis)</label>
                    <input type="text" name="no_formulir" class="form-control bg-light" value="<?= e($autoNoFormulir) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pendaftaran</label>
                    <input type="text" name="no_bukti_pendaftaran" class="form-control bg-light" value="<?= e($autoNoBukti) ?>" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Daftar</label>
                    <input type="date" name="tanggal_daftar" class="form-control" value="<?= today_date() ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Awal Keanggotaan</label>
                    <select name="id_status_keanggotaan" class="form-select">
                        <?php foreach ($listStatusKeanggotaan as $sk): ?>
                            <option value="<?= (int)$sk['id_status_keanggotaan'] ?>" <?= $sk['nama_status'] === 'Aktif' ? 'selected' : '' ?>>
                                <?= e($sk['nama_status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Petugas</label>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional..."></textarea>
                </div>
            </div>

            <div class="stat-card mb-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">4. Upload Dokumen Syarat</h6>
                <?php foreach ($listJenisDokumen as $dok): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= e($dok['nama_dokumen']) ?></label>
                        <input type="file" name="dokumen[<?= (int)$dok['id_jenis_dokumen'] ?>]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-save me-1"></i> Simpan Pendaftaran Anggota
            </button>
        </div>
    </div>
</form>

<?php include 'includes/footer.php'; ?>
