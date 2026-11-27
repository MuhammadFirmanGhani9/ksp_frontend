<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<h4 class="fw-bold mb-4">Dashboard Operasional Koperasi</h4>

<!-- Kartu Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Total Anggota Aktif</small>
            <h3 class="fw-bold text-primary mt-1">1.248</h3>
            <span class="text-success small"><i class="bi bi-arrow-up"></i> +12 bulan ini</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Total Saldo Simpanan</small>
            <h3 class="fw-bold text-success mt-1">Rp 4,85 M</h3>
            <span class="text-muted small">Pokok, Wajib & Sukarela</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Pinjaman Aktif Berjalan</small>
            <h3 class="fw-bold text-warning mt-1">Rp 3,12 M</h3>
            <span class="text-muted small">312 rekening pinjaman</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3">
            <small class="text-muted">Menunggu Persetujuan</small>
            <h3 class="fw-bold text-danger mt-1">7 Berkas</h3>
            <span class="text-muted small">Pinjaman & Penarikan</span>
        </div>
    </div>
</div>

<!-- Tabel Antrean Tugas Terbaru -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3">Antrean Pengajuan Terbaru</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Formulir</th>
                    <th>Nama Anggota</th>
                    <th>Jenis Pengajuan</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>PNJ-202611-001</td>
                    <td>Budi Santoso</td>
                    <td>Pengajuan Pinjaman</td>
                    <td>Rp 15.000.000</td>
                    <td><span class="badge bg-warning text-dark">Menunggu Analisis</span></td>
                    <td><a href="#" class="btn btn-sm btn-primary">Detail</a></td>
                </tr>
                <tr>
                    <td>TRK-202611-014</td>
                    <td>Siti Aminah</td>
                    <td>Penarikan Simpanan Sukarela</td>
                    <td>Rp 2.500.000</td>
                    <td><span class="badge bg-info text-dark">Verifikasi Kasir</span></td>
                    <td><a href="#" class="btn btn-sm btn-primary">Detail</a></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 