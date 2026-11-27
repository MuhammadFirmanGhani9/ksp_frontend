<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Anggota Koperasi</h4>
        <p class="text-muted small mb-0">Daftar seluruh anggota beserta status keanggotaan dan kelengkapan dokumen.</p>
    </div>
    <a href="pendaftaran_anggota.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Anggota Baru
    </a>
</div>

<div class="table-card">
    <div class="p-3 border-bottom d-flex justify-content-between gap-2 bg-white">
        <input type="text" class="form-control form-control-sm w-25" placeholder="Cari No. Anggota / NIK / Nama...">
        <select class="form-select form-select-sm w-auto">
            <option value="">Semua Unit Kerja</option>
            <?php foreach ($ref_unit_kerja as $uk): ?>
                <option><?= $uk ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama Lengkap & NIK</th>
                    <th>Unit Kerja / NIP</th>
                    <th>Penghasilan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dummy_anggota as $ang): ?>
                <tr>
                    <td class="fw-semibold text-primary"><?= $ang['no_anggota'] ?></td>
                    <td>
                        <div class="fw-semibold"><?= $ang['nama_lengkap'] ?></div>
                        <small class="text-muted">NIK: <?= $ang['nik'] ?></small>
                    </td>
                    <td>
                        <div><?= $ang['unit_kerja'] ?></div>
                        <small class="text-muted">NIP: <?= $ang['nip_id_karyawan'] ?></small>
                    </td>
                    <td>Rp <?= number_format($ang['penghasilan_per_bulan'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($ang['status_keanggotaan'] == 'Aktif'): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark"><?= $ang['status_keanggotaan'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetail<?= $ang['id_anggota'] ?>">
                            <i class="bi bi-eye"></i> Detail
                        </button>
                    </td>
                </tr>

                <!-- Modal Detail Anggota -->
                <div class="modal fade" id="modalDetail<?= $ang['id_anggota'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h6 class="modal-title fw-bold">Detail Profil: <?= $ang['nama_lengkap'] ?> (<?= $ang['no_anggota'] ?>)</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3 small">
                                    <div class="col-md-6"><strong>NIK:</strong> <?= $ang['nik'] ?></div>
                                    <div class="col-md-6"><strong>TTL:</strong> <?= $ang['tempat_lahir'] ?>, <?= $ang['tanggal_lahir'] ?></div>
                                    <div class="col-md-6"><strong>No. HP:</strong> <?= $ang['no_hp'] ?></div>
                                    <div class="col-md-6"><strong>Email:</strong> <?= $ang['email'] ?></div>
                                    <div class="col-md-6"><strong>Pekerjaan:</strong> <?= $ang['pekerjaan'] ?></div>
                                    <div class="col-md-6"><strong>Tanggal Aktif:</strong> <?= $ang['tanggal_aktif'] ?></div>
                                    <div class="col-12"><strong>Alamat:</strong> <?= $ang['alamat'] ?></div>
                                </div>
                                <hr>
                                <h6 class="small fw-bold mb-2">Dokumen Terlampir (Tabel DOKUMEN_ANGGOTA)</h6>
                                <div class="d-flex gap-2">
                                    <span class="badge bg-light text-dark border p-2"><i class="bi bi-file-earmark-check text-success me-1"></i> KTP.pdf</span>
                                    <span class="badge bg-light text-dark border p-2"><i class="bi bi-file-earmark-check text-success me-1"></i> Slip_Gaji.pdf</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>