<header class="topbar">
    <div>
        <span class="text-muted small">Sistem Informasi Koperasi Simpan Pinjam</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="small text-muted d-none d-md-inline">
            <i class="bi bi-person-circle me-1"></i> <?= e(current_user_name()) ?>
        </span>
        <?php if (current_real_role() === 'Admin'): ?>
            <div class="dropdown">
                <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-badge me-1"></i> Peran Aktif: <strong><?= e($current_role) ?></strong>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="?set_role=Admin">Admin</a></li>
                    <li><a class="dropdown-item" href="?set_role=Kasir">Kasir</a></li>
                    <li><a class="dropdown-item" href="?set_role=Analis">Analis</a></li>
                    <li><a class="dropdown-item" href="?set_role=Manajer">Manajer</a></li>
                    <li><a class="dropdown-item" href="?set_role=Petugas%20Penggajian">Petugas Penggajian</a></li>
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
