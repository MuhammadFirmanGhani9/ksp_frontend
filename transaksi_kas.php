<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Buku Kas, Transfer Bank & Kuitansi</h4>
        <p class="text-muted small mb-0">Pencatatan arus kas masuk/keluar operasional koperasi serta pencetakan kuitansi resmi.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKas">
        <i class="bi bi-plus-circle me-1"></i> Catat Transaksi Kas
    </button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Kuitansi</th>
                    <th>Tanggal</th>
                    <th>Kategori Kas</th>
                    <th>Arus</th>
                    <th>Metode / Referensi Bank</th>
                    <th>Nominal</th>
                    <th class="text-end">Cetak</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold text-primary">KWT-202611-101</td>
                    <td>2026-11-27</td>
                    <td>Setoran Simpanan Sukarela</td>
                    <td><span class="badge bg-success">Kas Masuk</span></td>
                    <td>Transfer Bank (Ref: TRF-998120)</td>
                    <td class="fw-semibold text-success">Rp 500.000</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPreviewKuitansi">
                            <i class="bi bi-printer"></i> Kuitansi
                        </button>
                    </td>
                </tr>
                <tr>
                    <td class="fw-semibold text-primary">KWT-202611-100</td>
                    <td>2026-11-24</td>
                    <td>Pencairan Pinjaman Anggota</td>
                    <td><span class="badge bg-danger">Kas Keluar</span></td>
                    <td>Tunai Kasir</td>
                    <td class="fw-semibold text-danger">Rp 12.000.000</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPreviewKuitansi">
                            <i class="bi bi-printer"></i> Kuitansi
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Catat Transaksi Kas -->
<div class="modal fade" id="modalKas" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Catat Transaksi Kas & Detail Transfer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori Kas *</label>
                    <select name="id_kategori_kas" class="form-select">
                        <option value="1">[Masuk] Setoran Simpanan</option>
                        <option value="2">[Masuk] Pembayaran Angsuran</option>
                        <option value="3">[Keluar] Pencairan Pinjaman</option>
                        <option value="4">[Keluar] Penarikan Simpanan</option>
                        <option value="5">[Keluar] Biaya Operasional Kantor</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nominal (Rp) *</label>
                        <input type="number" name="nominal" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Metode Pembayaran</label>
                    <select name="id_metode" class="form-select">
                        <option value="1">Tunai</option>
                        <option value="2">Transfer Bank</option>
                    </select>
                </div>
                <div class="p-3 bg-light rounded border">
                    <small class="fw-bold text-muted d-block mb-2">Detail Transfer Bank (Isi jika metode Transfer)</small>
                    <div class="mb-2">
                        <select name="id_bank" class="form-select form-select-sm">
                            <?php foreach ($ref_bank as $i => $bk): ?>
                                <option value="<?= $i+1 ?>"><?= $bk ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="text" name="no_rekening" class="form-control form-control-sm" placeholder="No. Rekening">
                        </div>
                        <div class="col-6">
                            <input type="text" name="no_referensi" class="form-control form-control-sm" placeholder="No. Referensi Transfer">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Simpan & Terbitkan Kuitansi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Cetak Kuitansi -->
<div class="modal fade" id="modalPreviewKuitansi" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Preview Kuitansi Resmi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border p-4 rounded bg-white">
                    <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                        <strong>KSP DIGITAL</strong>
                        <span class="text-muted small">No: KWT-202611-101</span>
                    </div>
                    <p class="small mb-1"><strong>Tanggal Terbit:</strong> 27 November 2026</p>
                    <p class="small mb-1"><strong>Telah Terima Dari:</strong> Budi Santoso (ANG-2026-0001)</p>
                    <p class="small mb-3"><strong>Untuk Pembayaran:</strong> Setoran Simpanan Sukarela</p>
                    <div class="bg-light p-2 rounded fw-bold text-center fs-5">Rp 500.000,-</div>
                    <div class="text-end mt-4 small text-muted">Kasir Bertugas,<br><br><strong>( Admin Kasir )</strong></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm"><i class="bi bi-printer me-1"></i> Cetak Kuitansi</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>