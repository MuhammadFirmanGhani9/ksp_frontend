<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pencairan & Jadwal Angsuran Pinjaman</h4>
        <p class="text-muted small mb-0">Realisasi pencairan dana oleh kasir dan kartu kontrol angsuran bulanan anggota.</p>
    </div>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalPencairan">
        <i class="bi bi-cash-coin me-1"></i> Input Pencairan Pinjaman
    </button>
</div>

<!-- Kartu Info Pinjaman Terpilih -->
<div class="stat-card mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Pilih Rekening Pinjaman Aktif</label>
            <select class="form-select form-select-sm fw-semibold">
                <option>KRD-202610-001 — Budi Santoso (Rp 12.000.000)</option>
                <option>KRD-202611-002 — Siti Aminah (Rp 8.000.000)</option>
            </select>
        </div>
        <div class="col-md-2">
            <small class="text-muted d-block">Pokok Pinjaman</small>
            <strong>Rp 12.000.000</strong>
        </div>
        <div class="col-md-2">
            <small class="text-muted d-block">Tenor / Jasa</small>
            <strong>12 Bln / 1.5%</strong>
        </div>
        <div class="col-md-2">
            <small class="text-muted d-block">Sisa Pokok</small>
            <strong class="text-danger">Rp 10.000.000</strong>
        </div>
        <div class="col-md-2 text-md-end">
            <span class="badge bg-primary">Status: Berjalan</span>
        </div>
    </div>
</div>

<!-- Tabel Jadwal Angsuran -->
<div class="table-card">
    <div class="p-3 border-bottom bg-white fw-bold">Kartu Jadwal Angsuran (JADWAL_ANGSURAN)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Angsuran Ke</th>
                    <th>Jatuh Tempo</th>
                    <th>Pokok</th>
                    <th>Jasa (Bunga)</th>
                    <th>Total Tagihan</th>
                    <th>Status Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">1</td>
                    <td>2026-10-25</td>
                    <td>Rp 1.000.000</td>
                    <td>Rp 180.000</td>
                    <td class="fw-semibold">Rp 1.180.000</td>
                    <td><span class="badge bg-success">Lunas</span></td>
                    <td class="text-end"><button class="btn btn-sm btn-light" disabled>Terbayar</button></td>
                </tr>
                <tr>
                    <td class="fw-semibold">2</td>
                    <td>2026-11-25</td>
                    <td>Rp 1.000.000</td>
                    <td>Rp 180.000</td>
                    <td class="fw-semibold">Rp 1.180.000</td>
                    <td><span class="badge bg-success">Lunas</span></td>
                    <td class="text-end"><button class="btn btn-sm btn-light" disabled>Terbayar</button></td>
                </tr>
                <tr>
                    <td class="fw-semibold">3</td>
                    <td>2026-12-25</td>
                    <td>Rp 1.000.000</td>
                    <td>Rp 180.000</td>
                    <td class="fw-semibold">Rp 1.180.000</td>
                    <td><span class="badge bg-warning text-dark">Belum Bayar</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalBayarAngsuran">
                            Bayar Angsuran
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Pencairan Pinjaman -->
<div class="modal fade" id="modalPencairan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Pencairan Dana Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pencairan</label>
                    <input type="text" name="no_bukti" class="form-control bg-light" value="PCR-202611-002" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Akad Pinjaman Siap Cair</label>
                    <select name="id_pinjaman" class="form-select">
                        <option value="2">KRD-202611-002 — Siti Aminah (Rp 8.000.000)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah Dicairkan (Rp)</label>
                    <input type="number" name="jumlah_dicairkan" class="form-control" value="8000000" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Tanggal Pencairan</label>
                    <input type="date" name="tanggal_pencairan" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Proses Pencairan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pembayaran Angsuran -->
<div class="modal fade" id="modalBayarAngsuran" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pembayaran Angsuran Ke-3</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Bukti Pembayaran</label>
                    <input type="text" name="no_bukti" class="form-control bg-light" value="ANGS-202611-045" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Dibayar (Rp)</label>
                    <input type="number" name="nominal_dibayar" class="form-control" value="1180000" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>