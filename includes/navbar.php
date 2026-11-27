<header class="topbar">
    <div>
        <span class="text-muted small">Sistem Informasi Koperasi Simpan Pinjam</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="dropdown">
            <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-person-badge me-1"></i> Peran Aktif: <strong><?= $current_role ?></strong>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="?set_role=Admin">Admin</a></li>
                <li><a class="dropdown-item" href="?set_role=Kasir">Kasir</a></li>
                <li><a class="dropdown-item" href="?set_role=Analis">Analis Pinjaman</a></li>
                <li><a class="dropdown-item" href="?set_role=Manajer">Manajer</a></li>
                <li><a class="dropdown-item" href="?set_role=Petugas Penggajian">Petugas Penggajian</a></li>
            </ul>
        </div>
    </div>
</header>
<main class="content-body">