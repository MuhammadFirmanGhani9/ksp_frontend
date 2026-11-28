<header class="topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" onclick="toggleSidebar()" aria-label="Buka menu">
            <i class="bi bi-list fs-6"></i>
        </button>
        <span class="text-muted small">Sistem Informasi Koperasi Simpan Pinjam</span>
    </div>
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <a href="profil.php" class="small text-decoration-none text-dark d-none d-sm-inline-flex align-items-center gap-1" title="Pengaturan Profil & Password">
            <i class="bi bi-person-circle text-primary"></i>
            <span class="fw-medium"><?= e(current_user_name()) ?></span>
        </a>
        <?php if (is_super_admin()): ?>
            <a href="admin.php" class="btn btn-dark btn-sm d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-shield-lock-fill text-warning"></i> Panel Admin
            </a>
            <div class="dropdown">
                <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-badge me-1"></i> Peran: <strong><?= e($current_role) ?></strong>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header small">Simulasi Peran (Mode Admin)</h6></li>
                    <li><a class="dropdown-item" href="?set_role=Admin">Admin</a></li>
                    <li><a class="dropdown-item" href="?set_role=Kasir">Kasir</a></li>
                    <li><a class="dropdown-item" href="?set_role=Analis">Analis</a></li>
                    <li><a class="dropdown-item" href="?set_role=Manajer">Manajer</a></li>
                    <li><a class="dropdown-item" href="?set_role=Petugas%20Penggajian">Petugas Penggajian</a></li>
                    <li><a class="dropdown-item" href="?set_role=Anggota">Anggota</a></li>
                </ul>
            </div>
        <?php else: ?>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                <i class="bi bi-person-badge me-1"></i> <?= e($current_role) ?>
            </span>
        <?php endif; ?>
    </div>
</header>
<main class="content-body">
<?php render_flash(); ?>
