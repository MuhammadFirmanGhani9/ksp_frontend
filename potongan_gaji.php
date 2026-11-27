<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekap & Realisasi Potongan Gaji (Payroll)</h4>
        <p class="text-muted small mb-0">Daftar tagihan pemotongan gaji bulanan dan pencatatan realisasi dari bagian penggajian.</p>
    </div>
    <div class="d-flex gap-2">
        <select class="form-select form-select-sm">
            <option>Periode: November 2026 (PTG-202611)</option>
            <option>Periode: Oktober 2026 (PTG-202610)</option>
        </select>
        <button class="btn btn-primary btn-sm text-nowrap">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Susun Daftar Baru
        </button>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Anggota</th>
                    <th>Pot. Simpanan Wajib</th>
                    <th>Pot. Angsuran</th>
                    <th>Pot. Tunggakan</th>
                    <th>Total Tagihan</th>
                    <th>Terealisasi</th>
                    <th class="text-end">Input Realisasi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Budi Santoso</strong><br><small class="text-muted">ANG-2026-0001</small></td>
                    <td>Rp 150.000</td>
                    <td>Rp 1.180.000</td>
                    <td>Rp 0</td>
                    <td class="fw-bold">Rp 1.330.000</td>
                    <td><span class="badge bg-success">Rp 1.330.000 (Penuh)</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalRealisasiGaji">
                            Update Hasil
                        </button>
                    </td>
                </tr>
                <tr>
                    <td><strong>Rizky Pratama</strong><br><small class="text-muted">ANG-2026-0003</small></td>
                    <td>Rp 150.000</td>
                    <td>Rp 0</td>
                    <td>Rp 150.000</td>
                    <td class="fw-bold">Rp 300.000</td>
                    <td><span class="badge bg-warning text-dark">Belum Direalisasi</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalRealisasiGaji">
                            Input Hasil
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Input Hasil Potongan Gaji -->
<div class="modal fade" id="modalRealisasiGaji" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Realisasi Pemotongan Gaji</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Terealisasi (Rp) *</label>
                    <input type="number" name="potongan_terealisasi" class="form-control" value="300000" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Realisasi</label>
                    <input type="date" name="tanggal_realisasi" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan Tidak Terpotong (Jika kurang dari tagihan)</label>
                    <textarea name="alasan_tidak_terpotong" class="form-control" rows="2" placeholder="Contoh: Gaji tidak mencukupi / cuti di luar tanggungan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Simpan & Terbitkan Bukti Potongan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>