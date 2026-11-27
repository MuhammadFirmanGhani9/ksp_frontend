<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Permohonan Perubahan Data Anggota</h4>
        <p class="text-muted small mb-0">Pengajuan pembaruan biodata anggota beserta perbandingan data lama dan data baru.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAjukanUbah">
        <i class="bi bi-plus-lg me-1"></i> Buat Permohonan Baru
    </button>
</div>

<div class="table-card">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>No. Formulir</th>
                <th>Anggota</th>
                <th>Tanggal</th>
                <th>Detail Perubahan (Lama vs Baru)</th>
                <th>Status</th>
                <th class="text-end">Konfirmasi Petugas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dummy_perubahan as $ubh): ?>
            <tr>
                <td class="fw-semibold"><?= $ubh['no_formulir'] ?></td>
                <td><?= $ubh['nama_lengkap'] ?> <br><small class="text-muted"><?= $ubh['no_anggota'] ?></small></td>
                <td><?= $ubh['tanggal_permohonan'] ?></td>
                <td>
                    <?php foreach ($ubh['perubahan'] as $det): ?>
                        <div class="small mb-1">
                            <span class="badge bg-secondary"><?= $det['nama_field'] ?></span>:
                            <del class="text-danger"><?= $det['data_lama'] ?></del> &rarr;
                            <strong class="text-success"><?= $det['data_baru'] ?></strong>
                        </div>
                    <?php endforeach; ?>
                </td>
                <td><span class="badge bg-warning text-dark"><?= $ubh['status'] ?></span></td>
                <td class="text-end">
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Konfirmasi</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Form Ajukan Perubahan Data -->
<div class="modal fade" id="modalAjukanUbah" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Permohonan Perubahan Data</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Anggota</label>
                    <select name="id_anggota" class="form-select">
                        <?php foreach ($dummy_anggota as $ang): ?>
                            <option value="<?= $ang['id_anggota'] ?>"><?= $ang['no_anggota'] ?> - <?= $ang['nama_lengkap'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Field yang Diubah</label>
                    <select name="nama_field" class="form-select">
                        <option value="alamat">Alamat</option>
                        <option value="no_hp">No. HP</option>
                        <option value="id_unit_kerja">Unit Kerja</option>
                        <option value="penghasilan_per_bulan">Penghasilan Per Bulan</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Data Baru</label>
                    <input type="text" name="data_baru" class="form-control" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Dokumen Pendukung (Opsional)</label>
                    <input type="file" name="dokumen_perubahan" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Ajukan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>