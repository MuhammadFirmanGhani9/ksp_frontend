<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekening & Setoran Simpanan</h4>
        <p class="text-muted small mb-0">Kelola saldo rekening simpanan pokok, wajib, sukarela, dan input transaksi setoran.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSetoran">
        <i class="bi bi-plus-circle me-1"></i> Input Setoran Baru
    </button>
</div>

<!-- Ringkasan Saldo Per Jenis -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-primary">
            <small class="text-muted fw-semibold">Simpanan Pokok</small>
            <h4 class="fw-bold mt-1 mb-0">Rp 624.000.000</h4>
            <small class="text-muted">1.248 Rekening Aktif</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-success">
            <small class="text-muted fw-semibold">Simpanan Wajib</small>
            <h4 class="fw-bold mt-1 mb-0">Rp 2.840.000.000</h4>
            <small class="text-muted">Akumulasi iuran bulanan</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card border-start border-4 border-info">
            <small class="text-muted fw-semibold">Simpanan Sukarela</small>
            <h4 class="fw-bold mt-1 mb-0">Rp 1.386.000.000</h4>
            <small class="text-muted">Dapat ditarik sewaktu-waktu</small>
        </div>
    </div>
</div>

<!-- Tabel Rekening & Mutasi -->
<div class="table-card mb-4">
    <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Riwayat Transaksi Simpanan Terbaru</h6>
        <select class="form-select form-select-sm w-auto">
            <option value="">Semua Jenis Simpanan</option>
            <?php foreach ($ref_jenis_simpanan as $js): ?>
                <option><?= $js ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Anggota</th>
                    <th>Jenis Simpanan</th>
                    <th>Tipe</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold text-primary">SMP-202611-089</td>
                    <td>2026-11-27</td>
                    <td>Budi Santoso <br><small class="text-muted">ANG-2026-0001</small></td>
                    <td>Simpanan Sukarela</td>
                    <td><span class="badge bg-success">Setoran</span></td>
                    <td>11 / 2026</td>
                    <td class="fw-semibold text-success">+ Rp 500.000</td>
                    <td>Transfer Bank</td>
                </tr>
                <tr>
                    <td class="fw-semibold text-primary">SMP-202611-088</td>
                    <td>2026-11-25</td>
                    <td>Siti Aminah <br><small class="text-muted">ANG-2026-0002</small></td>
                    <td>Simpanan Wajib</td>
                    <td><span class="badge bg-success">Setoran</span></td>
                    <td>11 / 2026</td>
                    <td class="fw-semibold text-success">+ Rp 150.000</td>
                    <td>Potong Gaji</td>
                </tr>
                <tr>
                    <td class="fw-semibold text-primary">SMP-202611-085</td>
                    <td>2026-11-20</td>
                    <td>Budi Santoso <br><small class="text-muted">ANG-2026-0001</small></td>
                    <td>Simpanan Sukarela</td>
                    <td><span class="badge bg-danger">Penarikan</span></td>
                    <td>11 / 2026</td>
                    <td class="fw-semibold text-danger">- Rp 1.000.000</td>
                    <td>Tunai Kasir</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Input Setoran -->
<div class="modal fade" id="modalSetoran" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Transaksi Setoran Simpanan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Transaksi</label>
                    <input type="text" name="no_transaksi" class="form-control bg-light" value="SMP-202611-090" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Anggota *</label>
                    <select name="id_anggota" class="form-select" required>
                        <?php foreach ($dummy_anggota as $ang): ?>
                            <option value="<?= $ang['id_anggota'] ?>"><?= $ang['no_anggota'] ?> - <?= $ang['nama_lengkap'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jenis Simpanan *</label>
                        <select name="id_jenis_simpanan" class="form-select">
                            <?php foreach ($ref_jenis_simpanan as $i => $js): ?>
                                <option value="<?= $i+1 ?>"><?= $js ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                        <select name="id_metode" class="form-select">
                            <option value="1">Tunai</option>
                            <option value="2">Transfer Bank</option>
                            <option value="3">Potong Gaji</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Periode Bulan</label>
                        <input type="number" name="periode_bulan" class="form-control" min="1" max="12" value="11">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Periode Tahun</label>
                        <input type="number" name="periode_tahun" class="form-control" value="2026">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Setoran (Rp) *</label>
                    <input type="number" name="nominal" class="form-control" placeholder="150000" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Setoran</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>