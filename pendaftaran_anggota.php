<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pendaftaran Anggota Baru</h4>
        <p class="text-muted small mb-0">Input biodata anggota, data kepegawaian, dan berkas persyaratan.</p>
    </div>
    <a href="data_anggota.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Anggota
    </a>
</div>

<form action="" method="POST" enctype="multipart/form-data">
    <div class="row g-4">
        <!-- Kolom Kiri: Biodata & Kepegawaian -->
        <div class="col-lg-8">
            <div class="stat-card mb-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">1. Data Pribadi Anggota</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIK (16 Digit) *</label>
                        <input type="text" name="nik" class="form-control" maxlength="16" placeholder="1371xxxxxxxxxxxx" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" class="form-control" placeholder="Sesuai KTP" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Lahir</label>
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
                        <select name="id_status_perkawinan" class="form-select">
                            <?php foreach ($ref_status_perkawinan as $i => $st): ?>
                                <option value="<?= $i+1 ?>"><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp *</label>
                        <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan"></textarea>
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
                        <input type="number" name="penghasilan_per_bulan" class="form-control" placeholder="5000000" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pekerjaan / Jabatan</label>
                        <select name="id_pekerjaan" class="form-select">
                            <?php foreach ($ref_pekerjaan as $i => $pk): ?>
                                <option value="<?= $i+1 ?>"><?= $pk ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unit Kerja</label>
                        <select name="id_unit_kerja" class="form-select">
                            <?php foreach ($ref_unit_kerja as $i => $uk): ?>
                                <option value="<?= $i+1 ?>"><?= $uk ?></option>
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
                    <input type="text" name="no_formulir" class="form-control bg-light" value="REG-202611-004" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pendaftaran</label>
                    <input type="text" name="no_bukti_pendaftaran" class="form-control bg-light" value="BKT-REG-004" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Daftar</label>
                    <input type="date" name="tanggal_daftar" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Petugas</label>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional..."></textarea>
                </div>
            </div>

            <div class="stat-card mb-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">4. Upload Dokumen Syarat</h6>
                <?php foreach ($ref_jenis_dokumen as $i => $dok): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold"><?= $dok ?></label>
                        <input type="file" name="dokumen[<?= $i+1 ?>]" class="form-control form-control-sm">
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