<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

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
                    <th>Metode Angsuran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold text-primary">PNJ-202611-001</td>
                    <td>2026-11-26</td>
                    <td>Budi Santoso <br><small class="text-muted">ANG-2026-0001</small></td>
                    <td class="fw-semibold">Rp 15.000.000</td>
                    <td>12 Bulan</td>
                    <td>Potong Gaji</td>
                    <td><span class="badge bg-warning text-dark">Menunggu Analisis</span></td>
                </tr>
                <tr>
                    <td class="fw-semibold text-primary">PNJ-202611-002</td>
                    <td>2026-11-20</td>
                    <td>Siti Aminah <br><small class="text-muted">ANG-2026-0002</small></td>
                    <td class="fw-semibold">Rp 8.000.000</td>
                    <td>6 Bulan</td>
                    <td>Potong Gaji</td>
                    <td><span class="badge bg-info text-dark">Menunggu Keputusan Manajer</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Pengajuan Pinjaman -->
<div class="modal fade" id="modalPengajuan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Formulir Pengajuan Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Formulir</label>
                        <input type="text" name="no_formulir" class="form-control bg-light" value="PNJ-202611-003" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Pengajuan</label>
                        <input type="date" name="tanggal_pengajuan" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Pilih Anggota Pemohon *</label>
                        <select name="id_anggota" class="form-select" required>
                            <?php foreach ($dummy_anggota as $ang): ?>
                                <option value="<?= $ang['id_anggota'] ?>"><?= $ang['no_anggota'] ?> - <?= $ang['nama_lengkap'] ?> (Gaji: Rp <?= number_format($ang['penghasilan_per_bulan'],0,',','.') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nominal Diajukan (Rp) *</label>
                        <input type="number" name="nominal_diajukan" class="form-control" placeholder="10000000" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jangka Waktu (Bulan) *</label>
                        <input type="number" name="jangka_waktu_bulan" class="form-control" placeholder="12" min="1" max="60" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Metode Angsuran *</label>
                        <select name="id_metode_angsuran" class="form-select">
                            <option value="3">Potong Gaji</option>
                            <option value="2">Transfer Bank</option>
                            <option value="1">Tunai</option>
                        </select>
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