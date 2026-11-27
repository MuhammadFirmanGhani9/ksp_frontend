<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Analisis Kelayakan Pinjaman</h4>
    <p class="text-muted small mb-0">Evaluasi rasio penghasilan, kewajiban lain, serta rekomendasi plafon oleh Analis.</p>
</div>

<div class="row g-4">
    <!-- Antrean Pengajuan -->
    <div class="col-lg-5">
        <div class="table-card">
            <div class="p-3 border-bottom bg-white fw-bold">Antrean Perlu Dianalisis</div>
            <div class="list-group list-group-flush">
                <a href="#" class="list-group-item list-group-item-action active">
                    <div class="d-flex justify-content-between">
                        <strong>PNJ-202611-001</strong>
                        <small>2026-11-26</small>
                    </div>
                    <div>Budi Santoso (ANG-2026-0001)</div>
                    <small>Pengajuan: Rp 15.000.000 (12 Bulan)</small>
                </a>
            </div>
        </div>
    </div>

    <!-- Form Hasil Analisis -->
    <div class="col-lg-7">
        <form class="stat-card" method="POST">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-primary">Lembar Analisis: PNJ-202611-001 (Budi Santoso)</h6>
            <div class="alert alert-light border small mb-3">
                <strong>Info Pemohon:</strong> Penghasilan Bulanan Rp 6.500.000 | Simpanan Wajib Rp 150.000/bln | Pengajuan Rp 15.000.000 (12 bln).
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">No. Analisis</label>
                    <input type="text" name="no_analisis" class="form-control bg-light" value="ANL-202611-001" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Tanggal Analisis</label>
                    <input type="date" name="tanggal_analisis" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kewajiban / Cicilan Lain (Rp) *</label>
                    <input type="number" name="kewajiban_lain" class="form-control" value="1000000" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kemampuan Bayar / Bulan (Rp) *</label>
                    <input type="number" name="kemampuan_bayar" class="form-control" value="1800000" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Hasil Kelayakan *</label>
                    <select name="hasil_kelayakan" class="form-select">
                        <option value="Layak">Layak</option>
                        <option value="Layak dengan Catatan">Layak dengan Catatan</option>
                        <option value="Tidak Layak">Tidak Layak</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Plafon Rekomendasi (Rp)</label>
                    <input type="number" name="plafon_rekomendasi" class="form-control" value="15000000">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tenor Rekomendasi (Bln)</label>
                    <input type="number" name="jangka_waktu_rekomendasi" class="form-control" value="12">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Catatan Analis</label>
                    <textarea name="catatan_analis" class="form-control" rows="3" placeholder="Tuliskan hasil verifikasi kemampuan bayar..."></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Simpan Hasil Analisis
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>