<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Keputusan Manajer & Pembuatan Akad Pinjaman</h4>
    <p class="text-muted small mb-0">Persetujuan plafon, penerbitan surat keputusan, dan penyusunan perjanjian akad pinjaman.</p>
</div>

<div class="table-card mb-4">
    <div class="p-3 border-bottom bg-white fw-bold">Pengajuan Selesai Dianalisis</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pengajuan</th>
                    <th>Anggota</th>
                    <th>Rekomendasi Analis</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">PNJ-202611-002</td>
                    <td>Siti Aminah (ANG-2026-0002)</td>
                    <td><span class="badge bg-success">Layak</span> — Rp 8.000.000 (6 Bln)</td>
                    <td><span class="badge bg-info text-dark">Menunggu Keputusan</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalKeputusan">
                            <i class="bi bi-gavel"></i> Putuskan
                        </button>
                        <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalAkad">
                            <i class="bi bi-file-earmark-ruled"></i> Buat Akad
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Keputusan Manajer (KEPUTUSAN_PINJAMAN & SURAT_PINJAMAN) -->
<div class="modal fade" id="modalKeputusan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Keputusan Pinjaman & Penerbitan Surat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Keputusan Manajer *</label>
                        <select name="keputusan" class="form-select">
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Keputusan</label>
                        <input type="date" name="tanggal_keputusan" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Plafon Disetujui (Rp)</label>
                        <input type="number" name="plafon_disetujui" class="form-control" value="8000000">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Persen Jasa (% / bln)</label>
                        <input type="number" step="0.01" name="persen_jasa" class="form-control" value="1.50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Persen Denda (%)</label>
                        <input type="number" step="0.01" name="persen_denda" class="form-control" value="0.50">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Ketentuan Lain / Alasan Penolakan</label>
                        <textarea name="ketentuan_lain" class="form-control" rows="2"></textarea>
                    </div>
                    <hr class="my-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Surat Keputusan (SURAT_PINJAMAN)</label>
                        <input type="text" name="no_surat" class="form-control bg-light" value="SK-PNJ-202611-002" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Perihal Surat</label>
                        <input type="text" name="perihal" class="form-control" value="Persetujuan Permohonan Pinjaman">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Simpan Keputusan & Terbitkan Surat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Akad Perjanjian Pinjaman (Tabel PINJAMAN) -->
<div class="modal fade" id="modalAkad" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pembuatan Akad Perjanjian Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Pinjaman</label>
                        <input type="text" name="no_pinjaman" class="form-control bg-light" value="KRD-202611-002" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Surat Perjanjian (Akad)</label>
                        <input type="text" name="no_perjanjian" class="form-control bg-light" value="PK-KSP-202611-002" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Perjanjian</label>
                        <input type="date" name="tanggal_perjanjian" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jatuh Tempo Angsuran Pertama</label>
                        <input type="date" name="tanggal_jatuh_tempo_pertama" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tempat Perjanjian</label>
                        <input type="text" name="tempat_perjanjian" class="form-control" value="Kantor Pusat KSP Digital, Padang">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Saksi 1</label>
                        <input type="text" name="nama_saksi_1" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Saksi 2</label>
                        <input type="text" name="nama_saksi_2" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Sahkan Akad Pinjaman</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>