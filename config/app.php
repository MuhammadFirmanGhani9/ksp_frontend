<?php
/**
 * Bootstrap Aplikasi, Auth, Flash Message, dan Helper Umum - KSP Digital
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/database.php';

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function now_ts(): string
{
    return date('Y-m-d H:i:s');
}

function today_date(): string
{
    return date('Y-m-d');
}

function nama_bulan(int $bulan): string
{
    $list = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return $list[$bulan] ?? (string)$bulan;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): void
{
    $flash = get_flash();
    if (!$flash) {
        return;
    }
    $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show small" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function redirect_to(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = (string)($_POST['csrf_token'] ?? '');
    return $token !== '' && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(string $redirectUrl): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.');
        redirect_to($redirectUrl);
    }
}

/**
 * Ekspor array baris data sebagai file CSV (UTF-8 BOM agar rapi di Excel).
 */
function export_csv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_user_name(): string
{
    return (string)($_SESSION['nama_lengkap'] ?? 'Petugas');
}

function current_role(): string
{
    return (string)($_SESSION['role'] ?? 'Admin');
}

function current_real_role(): string
{
    return (string)($_SESSION['real_role'] ?? current_role());
}

function current_username(): string
{
    return (string)($_SESSION['username'] ?? '');
}

/**
 * Hanya akun resmi dengan username 'admin' dan peran asli 'Admin' yang berhak membuka Halaman Admin.
 */
function is_super_admin(): bool
{
    return is_logged_in()
        && strtolower(current_username()) === 'admin'
        && current_real_role() === 'Admin';
}

function require_super_admin(): void
{
    require_login();
    if (!is_super_admin()) {
        set_flash('danger', 'Akses ditolak. Halaman Admin hanya dapat diakses dengan login username "admin".');
        redirect_to('dashboard.php');
    }
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
        redirect_to('index.php');
    }

    // Izinkan akun admin mengganti peran tampilan sementara untuk keperluan demo
    if (isset($_GET['set_role']) && is_super_admin()) {
        $allowed = ['Admin', 'Kasir', 'Analis', 'Manajer', 'Petugas Penggajian', 'Anggota'];
        $target = trim((string)$_GET['set_role']);
        if (in_array($target, $allowed, true)) {
            $_SESSION['role'] = $target;
        }
        $cleanUrl = strtok($_SERVER['REQUEST_URI'], '?');
        redirect_to($cleanUrl ?: 'admin.php');
    }
}

function require_role(array $allowedRoles): void
{
    if (is_super_admin()) {
        return;
    }
    if (!in_array(current_role(), $allowedRoles, true)) {
        set_flash('danger', 'Akses ditolak. Peran Anda (' . current_role() . ') tidak memiliki izin membuka halaman ini.');
        redirect_to('dashboard.php');
    }
}

/**
 * Buat nomor kode unik berurutan berdasarkan prefix, tabel, dan kolom.
 */
function generate_code(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE ? ORDER BY {$column} DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last && preg_match('/(\d+)$/', (string)$last, $m)) {
        $next = ((int)$m[1]) + 1;
    }
    return $prefix . str_pad((string)$next, $pad, '0', STR_PAD_LEFT);
}

/**
 * Cari ID di tabel referensi berdasarkan nama; buat otomatis jika belum ada.
 */
function get_or_create_ref(PDO $pdo, string $table, string $pkCol, string $nameCol, string $nameValue, array $extraCols = []): int
{
    $stmt = $pdo->prepare("SELECT {$pkCol} FROM {$table} WHERE {$nameCol} = ? LIMIT 1");
    $stmt->execute([$nameValue]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }

    $cols = array_merge([$nameCol], array_keys($extraCols), ['created_at', 'updated_at']);
    $vals = array_merge([$nameValue], array_values($extraCols), [now_ts(), now_ts()]);
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $colList = implode(', ', $cols);

    $ins = $pdo->prepare("INSERT INTO {$table} ({$colList}) VALUES ({$placeholders})");
    $ins->execute($vals);
    return (int)$pdo->lastInsertId();
}

/**
 * Ambil atau buat baris tabel `periode` untuk bulan & tahun tertentu.
 */
function get_or_create_periode(PDO $pdo, int $bulan, int $tahun): int
{
    $stmt = $pdo->prepare('SELECT id_periode FROM periode WHERE bulan = ? AND tahun = ? LIMIT 1');
    $stmt->execute([$bulan, $tahun]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }

    $start = sprintf('%04d-%02d-01', $tahun, $bulan);
    $end = date('Y-m-t', strtotime($start));
    $ins = $pdo->prepare('INSERT INTO periode (bulan, tahun, tanggal_mulai, tanggal_selesai, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute([$bulan, $tahun, $start, $end, now_ts(), now_ts()]);
    return (int)$pdo->lastInsertId();
}

/**
 * Ambil atau buat rekening simpanan untuk anggota & jenis simpanan tertentu.
 */
function get_or_create_rekening(PDO $pdo, int $idAnggota, int $idJenisSimpanan, bool $forUpdate = false): array
{
    $sql = 'SELECT * FROM rekening_simpanan WHERE id_anggota = ? AND id_jenis_simpanan = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idAnggota, $idJenisSimpanan]);
    $rek = $stmt->fetch();
    if ($rek) {
        return $rek;
    }

    $noRek = sprintf('REK-%02d-%04d-%s', $idJenisSimpanan, $idAnggota, date('ym'));
    // Pastikan unik
    $chk = $pdo->prepare('SELECT COUNT(*) FROM rekening_simpanan WHERE no_rekening = ?');
    $chk->execute([$noRek]);
    if ((int)$chk->fetchColumn() > 0) {
        $noRek .= '-' . random_int(10, 99);
    }

    $ins = $pdo->prepare('INSERT INTO rekening_simpanan (no_rekening, id_anggota, id_jenis_simpanan, saldo, tanggal_buka, status, created_at, updated_at) VALUES (?, ?, ?, 0.00, ?, ?, ?, ?)');
    $ins->execute([$noRek, $idAnggota, $idJenisSimpanan, today_date(), 'Aktif', now_ts(), now_ts()]);

    $stmt2 = $pdo->prepare('SELECT * FROM rekening_simpanan WHERE id_rekening = ?');
    $stmt2->execute([$pdo->lastInsertId()]);
    return $stmt2->fetch();
}

/**
 * Catat transaksi kas + otomatis terbitkan kuitansi (+ opsional transfer_bank).
 */
function create_kas_and_kuitansi(
    PDO $pdo,
    string $tanggal,
    string $arah,
    int $idKategoriKas,
    int $idMetodePembayaran,
    float $jumlah,
    string $keterangan,
    int $idPengguna,
    ?array $transferInfo = null
): array {
    $ym = date('Ym', strtotime($tanggal));
    $noKas = generate_code($pdo, 'transaksi_kas', 'no_transaksi', "KAS-{$ym}-", 4);
    $ts = now_ts();

    $stmtKas = $pdo->prepare(
        'INSERT INTO transaksi_kas (no_transaksi, tanggal_transaksi, arah, id_kategori_kas, id_metode_pembayaran, jumlah, keterangan, id_pengguna_bendahara, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtKas->execute([$noKas, $tanggal, $arah, $idKategoriKas, $idMetodePembayaran, $jumlah, $keterangan, $idPengguna, $ts, $ts]);
    $idKas = (int)$pdo->lastInsertId();

    $noKwt = generate_code($pdo, 'kuitansi', 'no_kuitansi', "KWT-{$ym}-", 4);
    $stmtKwt = $pdo->prepare(
        'INSERT INTO kuitansi (no_kuitansi, id_transaksi_kas, tanggal_cetak, id_pengguna_pencetak, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmtKwt->execute([$noKwt, $idKas, $tanggal, $idPengguna, $ts, $ts]);

    if ($transferInfo && !empty($transferInfo['id_bank']) && !empty($transferInfo['no_rekening_tujuan'])) {
        $noRef = trim((string)($transferInfo['no_referensi_transfer'] ?? ''));
        if ($noRef === '') {
            $noRef = generate_code($pdo, 'transfer_bank', 'no_referensi_transfer', "TRF-{$ym}-", 4);
        }
        $stmtTrf = $pdo->prepare(
            'INSERT INTO transfer_bank (id_transaksi_kas, id_bank, no_rekening_tujuan, nama_pemilik_rekening, no_referensi_transfer, tanggal_transfer, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtTrf->execute([
            $idKas,
            (int)$transferInfo['id_bank'],
            trim((string)$transferInfo['no_rekening_tujuan']),
            trim((string)($transferInfo['nama_pemilik_rekening'] ?? 'Anggota Koperasi')),
            $noRef,
            $tanggal,
            'Berhasil',
            $ts,
            $ts,
        ]);
    }

    return ['id_transaksi_kas' => $idKas, 'no_transaksi' => $noKas, 'no_kuitansi' => $noKwt];
}

/**
 * Upload file aman ke folder uploads/<subdir>.
 */
function handle_upload(array $file, string $subdir, array $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file (kode error: ' . $file['error'] . ').');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file maksimal 5 MB.');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Ekstensi file tidak diizinkan (hanya: ' . implode(', ', $allowedExt) . ').');
    }

    $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0775, true);
    }

    $safeName = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $baseDir . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('Tidak dapat menyimpan file unggahan ke server.');
    }

    return 'uploads/' . $subdir . '/' . $safeName;
}
