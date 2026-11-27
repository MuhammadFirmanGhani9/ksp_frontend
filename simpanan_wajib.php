<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kewajiban Simpanan Wajib</h4>
        <p class="text-muted small mb-0">Pemantauan tagihan iuran wajib bulanan anggota dan pembuatan tagihan massal.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalGenerateWajib">
        <i class="bi bi-calendar-plus me-1"></i> Generate Tagihan Bulan Ini
    </button>
</div>

<div class="table-card">
    <div class="p-3 border-bottom bg-white d-flex gap-2">
        <select class="form-select form-select-sm w-auto">
            <option>November 2026</option>
            <option>Oktober 2026</option>
        </select>
        <select class="form-select form-select-sm w-auto">
            <option value="">Semua Status</option>
            <option>Lunas</option>
            <option>Belum Lunas</option>
        </select>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama Anggota</th>
                    <th>Unit Kerja</th>
                    <th>Periode</th>
                    <th>Nominal Kewajiban</th>
                    <th>Status Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">ANG-2026-0001</td>
                    <td>Budi Santoso</td>
                    <td>Divisi Keuangan</td>
                    <td>11 / 2026</td>
                    <td>Rp 150.000</td>
                    <td><span class="badge bg-success">Lunas</span></td>
                </tr>
                <tr>
                    <td class="fw-semibold">ANG-2026-0002</td>
                    <td>Siti Aminah</td>
                    <td>Divisi Operasional</td>
                    <td>11 / 2026</td>
                    <td>Rp 150.000</td>
                    <td><span class="badge bg-success">Lunas</span></td>
                </tr>
                <tr>
                    <td class="fw-semibold">ANG-2026-0003</td>
                    <td>Rizky Pratama</td>
                    <td>Divisi Produksi</td>
                    <td>11 / 2026</td>
                    <td>Rp 150.000</td>
                    <td><span class="badge bg-danger">Belum Lunas</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Generate Tagihan -->
<div class="modal fade" id="modalGenerateWajib" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Generate Kewajiban Simpanan Wajib</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Bulan</label>
                        <input type="number" name="periode_bulan" class="form-control" value="12" min="1" max="12">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Tahun</label>
                        <input type="number" name="periode_tahun" class="form-control" value="2026">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nominal Kewajiban Default (Rp)</label>
                    <input type="number" name="nominal_kewajiban" class="form-control" value="150000" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Terbitkan Kewajiban</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>