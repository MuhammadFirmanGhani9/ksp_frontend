<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Operasional & Pengesahan Arsip</h4>
        <p class="text-muted small mb-0">Alur permintaan laporan, rekonsiliasi saldo, hingga pengesahan arsip oleh pimpinan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalMintaLaporan">
        <i class="bi bi-plus-lg me-1"></i> Buat Permintaan Laporan
    </button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Permintaan / Laporan</th>
                    <th>Jenis Laporan</th>
                    <th>Periode</th>
                    <th>Batas Waktu</th>
                    <th>Selisih Rekonsiliasi</th>
                    <th>Status Pengesahan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>LAP-202611-004</strong><br><small class="text-muted">Req: REQ-LAP-004</small></td>
                    <td>Laporan Arus Kas & Simpan Pinjam Bulanan</td>
                    <td>01 Nov 2026 - 30 Nov 2026</td>
                    <td>2026-12-05</td>
                    <td class="text-success fw-semibold">Rp 0 (Sesuai)</td>
                    <td><span class="badge bg-warning text-dark">Menunggu Pengesahan</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalSahkanLaporan">
                            <i class="bi bi-patch-check"></i> Sahkan & Arsipkan
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Permintaan Laporan -->
<div class="modal fade" id="modalMintaLaporan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Buat Permintaan Laporan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Laporan *</label>
                    <select name="id_jenis_laporan" class="form-select">
                        <option value="1">Laporan Arus Kas & Simpan Pinjam Bulanan</option>
                        <option value="2">Laporan Kolektibilitas Pinjaman</option>
                        <option value="3">Laporan Realisasi Potongan Gaji</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Mulai</label>
                        <input type="date" name="periode_mulai" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Periode Selesai</label>
                        <input type="date" name="periode_selesai" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Batas Waktu Penyusunan</label>
                    <input type="date" name="batas_waktu" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Permintaan</label>
                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Kirim Permintaan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pengesahan Laporan -->
<div class="modal fade" id="modalSahkanLaporan" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pengesahan & Pengarsipan Laporan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Pengesahan</label>
                        <input type="text" name="no_pengesahan" class="form-control bg-light" value="SAH-202611-004" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Arsip Resmi *</label>
                        <input type="text" name="no_arsip" class="form-control" value="ARS/KSP/XI/2026/004" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Hasil Pemeriksaan & Status</label>
                    <select name="status_pengesahan" class="form-select">
                        <option value="Disahkan">Disahkan (Valid & Lengkap)</option>
                        <option value="Revisi">Perlu Revisi</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Evaluasi</label>
                    <textarea name="catatan_evaluasi" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Sahkan Laporan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>