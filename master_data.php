<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Data Master & Manajemen Pengguna</h4>
    <p class="text-muted small mb-0">Pengaturan akun petugas sistem, hak akses peran, dan data referensi koperasi.</p>
</div>

<ul class="nav nav-tabs mb-4" id="masterTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPengguna">Pengguna & Peran</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabUnit">Unit Kerja & Pekerjaan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBank">Bank & Jenis Simpanan</button></li>
</ul>

<div class="tab-content">
    <!-- Tab Pengguna -->
    <div class="tab-pane fade show active" id="tabPengguna">
        <div class="table-card">
            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Daftar Akun Petugas (Tabel PENGGUNA)</span>
                <button class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Pengguna</button>
            </div>
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Status Akun</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Ahmad Fauzi</td><td>admin_ksp</td><td><span class="badge bg-dark">Admin</span></td><td><span class="badge bg-success">Aktif</span></td></tr>
                    <tr><td>Rina Marlina</td><td>kasir_rina</td><td><span class="badge bg-primary">Kasir</span></td><td><span class="badge bg-success">Aktif</span></td></tr>
                    <tr><td>Dedi Kurniawan</td><td>analis_dedi</td><td><span class="badge bg-info text-dark">Analis</span></td><td><span class="badge bg-success">Aktif</span></td></tr>
                    <tr><td>Hendra Wijaya</td><td>manajer_hendra</td><td><span class="badge bg-warning text-dark">Manajer</span></td><td><span class="badge bg-success">Aktif</span></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab Unit Kerja & Pekerjaan -->
    <div class="tab-pane fade" id="tabUnit">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Unit Kerja</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($ref_unit_kerja as $uk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <?= $uk ?> <span class="badge bg-light text-dark border">Aktif</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Pekerjaan / Jabatan</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($ref_pekerjaan as $pk): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <?= $pk ?> <span class="badge bg-light text-dark border">Aktif</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Bank & Jenis Simpanan -->
    <div class="tab-pane fade" id="tabBank">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Bank Mitra</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($ref_bank as $bk): ?>
                            <li class="list-group-item px-0"><?= $bk ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h6 class="fw-bold mb-3">Master Jenis Simpanan</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($ref_jenis_simpanan as $js): ?>
                            <li class="list-group-item px-0"><?= $js ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>