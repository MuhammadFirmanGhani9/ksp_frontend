<?php $page = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-bank2 text-info fs-4"></i>
        <span>KSP Digital</span>
    </div>

    <a href="dashboard.php" class="<?= $page == 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>

    <div class="sidebar-heading">Keanggotaan</div>
    <a href="pendaftaran_anggota.php" class="<?= $page == 'pendaftaran_anggota.php' ? 'active' : '' ?>">
        <i class="bi bi-person-plus"></i> Pendaftaran Anggota
    </a>
    <a href="data_anggota.php" class="<?= $page == 'data_anggota.php' ? 'active' : '' ?>">
        <i class="bi bi-people"></i> Data Anggota
    </a>
    <a href="perubahan_data.php" class="<?= $page == 'perubahan_data.php' ? 'active' : '' ?>">
        <i class="bi bi-pencil-square"></i> Perubahan Data
    </a>

    <div class="sidebar-heading">Simpanan</div>
    <a href="rekening_simpanan.php" class="<?= $page == 'rekening_simpanan.php' ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Rekening & Setoran</a>
    <a href="simpanan_wajib.php" class="<?= $page == 'simpanan_wajib.php' ? 'active' : '' ?>"><i class="bi bi-calendar-check"></i> Simpanan Wajib</a>
    <a href="penarikan_simpanan.php" class="<?= $page == 'penarikan_simpanan.php' ? 'active' : '' ?>"><i class="bi bi-box-arrow-up-right"></i> Penarikan Simpanan</a>

    <div class="sidebar-heading">Pinjaman</div>
    <a href="pengajuan_pinjaman.php" class="<?= $page == 'pengajuan_pinjaman.php' ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i> Pengajuan Pinjaman</a>
    <?php if (in_array($current_role, ['Admin', 'Analis'], true)): ?>
        <a href="analisis_pinjaman.php" class="<?= $page == 'analisis_pinjaman.php' ? 'active' : '' ?>"><i class="bi bi-calculator"></i> Analisis Kelayakan</a>
    <?php endif; ?>
    <?php if (in_array($current_role, ['Admin', 'Manajer'], true)): ?>
        <a href="keputusan_pinjaman.php" class="<?= $page == 'keputusan_pinjaman.php' ? 'active' : '' ?>"><i class="bi bi-check2-circle"></i> Keputusan & Akad</a>
    <?php endif; ?>
    <a href="angsuran_pinjaman.php" class="<?= $page == 'angsuran_pinjaman.php' ? 'active' : '' ?>"><i class="bi bi-cash-stack"></i> Pencairan & Angsuran</a>

    <div class="sidebar-heading">Keuangan & Payroll</div>
    <a href="transaksi_kas.php" class="<?= $page == 'transaksi_kas.php' ? 'active' : '' ?>"><i class="bi bi-receipt"></i> Kas & Kuitansi</a>
    <a href="potongan_gaji.php" class="<?= $page == 'potongan_gaji.php' ? 'active' : '' ?>"><i class="bi bi-scissors"></i> Potongan Gaji</a>

    <div class="sidebar-heading">Laporan & Master</div>
    <a href="laporan.php" class="<?= $page == 'laporan.php' ? 'active' : '' ?>"><i class="bi bi-file-bar-graph"></i> Laporan & Pengesahan</a>
    <?php if ($current_role === 'Admin'): ?>
        <a href="master_data.php" class="<?= $page == 'master_data.php' ? 'active' : '' ?>"><i class="bi bi-gear"></i> Data Master</a>
    <?php endif; ?>

    <div class="mt-auto pt-3 border-top border-secondary">
        <a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left"></i> Keluar</a>
    </div>
</aside>
<div class="main-content">
