<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pdo = db();

$allowedFields = [
    'alamat'                => 'Alamat',
    'no_hp'                 => 'No. HP',
    'email'                 => 'Email',
    'id_unit_kerja'         => 'Unit Kerja',
    'id_pekerjaan'          => 'Pekerjaan',
    'penghasilan_per_bulan' => 'Penghasilan Per Bulan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('perubahan_data.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'ajukan') {
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);
        $namaField = (string)($_POST['nama_field'] ?? '');
        $dataBaru = trim((string)($_POST['data_baru'] ?? ''));

        if ($idAnggota <= 0 || !array_key_exists($namaField, $allowedFields) || $dataBaru === '') {
            set_flash('danger', 'Lengkapi data permohonan perubahan dengan benar.');
            redirect_to('perubahan_data.php');
        }

        try {
            $pdo->beginTransaction();

            $stmtAng = $pdo->prepare('SELECT * FROM anggota WHERE id_anggota = ? LIMIT 1');
            $stmtAng->execute([$idAnggota]);
            $ang = $stmtAng->fetch();
            if (!$ang) {
                throw new RuntimeException('Anggota tidak ditemukan.');
            }

            $dataLama = (string)($ang[$namaField] ?? '');
            $ym = date('Ym');
            $noFormulir = generate_code($pdo, 'permohonan_perubahan_data', 'no_formulir', "UBH-{$ym}-", 3);
            $ts = now_ts();
            $today = today_date();

            $stmtPerm = $pdo->prepare(
                'INSERT INTO permohonan_perubahan_data (no_formulir, id_anggota, tanggal_permohonan, id_pengguna_penerima, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtPerm->execute([$noFormulir, $idAnggota, $today, current_user_id(), 'Menunggu Konfirmasi', $ts, $ts]);
            $idPermohonan = (int)$pdo->lastInsertId();

            $stmtDet = $pdo->prepare(
                'INSERT INTO detail_perubahan_data (id_permohonan, nama_field, data_lama, data_baru, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmtDet->execute([$idPermohonan, $namaField, $dataLama, $dataBaru, $ts, $ts]);

            // Dokumen pendukung opsional
            if (!empty($_FILES['dokumen_perubahan']['name'])) {
                $path = handle_upload($_FILES['dokumen_perubahan'], 'dokumen_perubahan');
                if ($path) {
                    $idJenisDok = (int)($_POST['id_jenis_dokumen'] ?? 0);
                    if ($idJenisDok <= 0) {
                        $idJenisDok = get_or_create_ref($pdo, 'jenis_dokumen', 'id_jenis_dokumen', 'nama_dokumen', 'KTP');
                    }
                    $stmtDok = $pdo->prepare(
                        'INSERT INTO dokumen_perubahan_data (id_permohonan, id_jenis_dokumen, path_file, tanggal_upload, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmtDok->execute([$idPermohonan, $idJenisDok, $path, $today, $ts, $ts]);
                }
            }

            $pdo->commit();
            set_flash('success', "Permohonan perubahan data {$noFormulir} berhasil diajukan.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mengajukan perubahan data: ' . $e->getMessage());
        }
        redirect_to('perubahan_data.php');
    }

    if ($action === 'konfirmasi' || $action === 'tolak') {
        $idPermohonan = (int)($_POST['id_permohonan'] ?? 0);
        try {
            $pdo->beginTransaction();

            $stmtP = $pdo->prepare('SELECT * FROM permohonan_perubahan_data WHERE id_permohonan = ? FOR UPDATE');
            $stmtP->execute([$idPermohonan]);
            $perm = $stmtP->fetch();
            if (!$perm) {
                throw new RuntimeException('Permohonan tidak ditemukan.');
            }
            if ($perm['status'] !== 'Menunggu Konfirmasi') {
                throw new RuntimeException('Permohonan ini sudah diproses sebelumnya.');
            }

            $ts = now_ts();
            if ($action === 'konfirmasi') {
                $stmtDets = $pdo->prepare('SELECT * FROM detail_perubahan_data WHERE id_permohonan = ?');
                $stmtDets->execute([$idPermohonan]);
                $details = $stmtDets->fetchAll();

                foreach ($details as $det) {
                    $col = $det['nama_field'];
                    if (!array_key_exists($col, $allowedFields)) {
                        continue;
                    }
                    $val = $det['data_baru'];
                    if (in_array($col, ['id_unit_kerja', 'id_pekerjaan'], true)) {
                        $val = (int)$val;
                    } elseif ($col === 'penghasilan_per_bulan') {
                        $val = (float)$val;
                    }
                    $updAng = $pdo->prepare("UPDATE anggota SET {$col} = ?, updated_at = ? WHERE id_anggota = ?");
                    $updAng->execute([$val, $ts, (int)$perm['id_anggota']]);
                }

                $noKonf = generate_code($pdo, 'konfirmasi_perubahan_data', 'no_konfirmasi', 'KNF-' . date('Ym') . '-', 3);
                $stmtKonf = $pdo->prepare(
                    'INSERT INTO konfirmasi_perubahan_data (no_konfirmasi, id_permohonan, tanggal_konfirmasi, id_pengguna_petugas, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmtKonf->execute([$noKonf, $idPermohonan, today_date(), current_user_id(), $ts, $ts]);

                $updP = $pdo->prepare('UPDATE permohonan_perubahan_data SET status = ?, updated_at = ? WHERE id_permohonan = ?');
                $updP->execute(['Dikonfirmasi', $ts, $idPermohonan]);
                set_flash('success', "Permohonan {$perm['no_formulir']} dikonfirmasi ({$noKonf}) dan data anggota telah diperbarui.");
            } else {
                $updP = $pdo->prepare('UPDATE permohonan_perubahan_data SET status = ?, updated_at = ? WHERE id_permohonan = ?');
                $updP->execute(['Ditolak', $ts, $idPermohonan]);
                set_flash('warning', "Permohonan {$perm['no_formulir']} ditolak.");
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal memproses permohonan: ' . $e->getMessage());
        }
        redirect_to('perubahan_data.php');
    }
}

$listPermohonan = $pdo->query(
    'SELECT p.*, a.no_anggota, a.nama_lengkap, k.no_konfirmasi, k.tanggal_konfirmasi
     FROM permohonan_perubahan_data p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     LEFT JOIN konfirmasi_perubahan_data k ON k.id_permohonan = p.id_permohonan
     ORDER BY p.id_permohonan DESC'
)->fetchAll();

$detailsMap = [];
$dokMap = [];
if (!empty($listPermohonan)) {
    $ids = array_column($listPermohonan, 'id_permohonan');
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stDet = $pdo->prepare("SELECT * FROM detail_perubahan_data WHERE id_permohonan IN ({$in})");
    $stDet->execute($ids);
    foreach ($stDet->fetchAll() as $d) {
        $detailsMap[(int)$d['id_permohonan']][] = $d;
    }

    $stDok = $pdo->prepare("SELECT * FROM dokumen_perubahan_data WHERE id_permohonan IN ({$in})");
    $stDok->execute($ids);
    foreach ($stDok->fetchAll() as $dk) {
        $dokMap[(int)$dk['id_permohonan']][] = $dk;
    }
}

$listAnggota = $pdo->query('SELECT id_anggota, no_anggota, nama_lengkap FROM anggota ORDER BY nama_lengkap')->fetchAll();
$unitMap = $pdo->query('SELECT id_unit_kerja, nama_unit FROM unit_kerja')->fetchAll(PDO::FETCH_KEY_PAIR);
$pekMap = $pdo->query('SELECT id_pekerjaan, nama_pekerjaan FROM pekerjaan')->fetchAll(PDO::FETCH_KEY_PAIR);
$listJenisDokumen = $pdo->query('SELECT id_jenis_dokumen, nama_dokumen FROM jenis_dokumen ORDER BY id_jenis_dokumen')->fetchAll();

function format_field_value(string $field, ?string $val, array $unitMap, array $pekMap): string
{
    if ($val === null || $val === '') {
        return '-';
    }
    if ($field === 'id_unit_kerja') {
        return $unitMap[(int)$val] ?? $val;
    }
    if ($field === 'id_pekerjaan') {
        return $pekMap[(int)$val] ?? $val;
    }
    if ($field === 'penghasilan_per_bulan') {
        return rupiah($val);
    }
    return $val;
}

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Permohonan Perubahan Data Anggota</h4>
        <p class="text-muted small mb-0">Pengajuan pembaruan biodata anggota beserta perbandingan data lama dan data baru.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAjukanUbah">
        <i class="bi bi-plus-lg me-1"></i> Buat Permohonan Baru
    </button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Formulir</th>
                    <th>Anggota</th>
                    <th>Tanggal</th>
                    <th>Detail Perubahan (Lama vs Baru)</th>
                    <th>Status</th>
                    <th class="text-end">Konfirmasi Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($listPermohonan)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada permohonan perubahan data.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listPermohonan as $ubh): ?>
                        <?php
                        $dets = $detailsMap[(int)$ubh['id_permohonan']] ?? [];
                        $doks = $dokMap[(int)$ubh['id_permohonan']] ?? [];
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= e($ubh['no_formulir']) ?>
                                <?php if (!empty($ubh['no_konfirmasi'])): ?>
                                    <br><small class="text-success"><?= e($ubh['no_konfirmasi']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($ubh['nama_lengkap']) ?> <br><small class="text-muted"><?= e($ubh['no_anggota']) ?></small></td>
                            <td><?= e($ubh['tanggal_permohonan']) ?></td>
                            <td>
                                <?php foreach ($dets as $det): ?>
                                    <div class="small mb-1">
                                        <span class="badge bg-secondary"><?= e($allowedFields[$det['nama_field']] ?? $det['nama_field']) ?></span>:
                                        <del class="text-danger"><?= e(format_field_value($det['nama_field'], $det['data_lama'], $unitMap, $pekMap)) ?></del> &rarr;
                                        <strong class="text-success"><?= e(format_field_value($det['nama_field'], $det['data_baru'], $unitMap, $pekMap)) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                                <?php foreach ($doks as $dk): ?>
                                    <a href="<?= e($dk['path_file']) ?>" target="_blank" class="badge bg-light text-dark border text-decoration-none">
                                        <i class="bi bi-paperclip"></i> Lampiran
                                    </a>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php
                                $badge = match ($ubh['status']) {
                                    'Dikonfirmasi' => 'bg-success',
                                    'Ditolak' => 'bg-danger',
                                    default => 'bg-warning text-dark',
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= e($ubh['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <?php if ($ubh['status'] === 'Menunggu Konfirmasi'): ?>
                                    <form method="POST" action="perubahan_data.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_permohonan" value="<?= (int)$ubh['id_permohonan'] ?>">
                                        <button type="submit" name="action" value="konfirmasi" class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi dan terapkan perubahan ke profil anggota?')">
                                            <i class="bi bi-check-lg"></i> Konfirmasi
                                        </button>
                                        <button type="submit" name="action" value="tolak" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak permohonan ini?')">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Ajukan Perubahan Data -->
<div class="modal fade" id="modalAjukanUbah" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="perubahan_data.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="ajukan">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Permohonan Perubahan Data</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Anggota *</label>
                    <select name="id_anggota" class="form-select" required>
                        <?php foreach ($listAnggota as $ang): ?>
                            <option value="<?= (int)$ang['id_anggota'] ?>"><?= e($ang['no_anggota']) ?> - <?= e($ang['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Field yang Diubah *</label>
                    <select name="nama_field" id="fieldSelect" class="form-select" onchange="toggleDataBaruInput()">
                        <?php foreach ($allowedFields as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3" id="wrapText">
                    <label class="form-label small fw-semibold">Data Baru *</label>
                    <input type="text" name="data_baru" id="inputTextBaru" class="form-control" required>
                </div>
                <div class="mb-3 d-none" id="wrapUnit">
                    <label class="form-label small fw-semibold">Unit Kerja Baru *</label>
                    <select id="selectUnitBaru" class="form-select">
                        <?php foreach ($unitMap as $idU => $namaU): ?>
                            <option value="<?= (int)$idU ?>"><?= e($namaU) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3 d-none" id="wrapPekerjaan">
                    <label class="form-label small fw-semibold">Pekerjaan Baru *</label>
                    <select id="selectPekBaru" class="form-select">
                        <?php foreach ($pekMap as $idP => $namaP): ?>
                            <option value="<?= (int)$idP ?>"><?= e($namaP) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-0">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Jenis Dokumen</label>
                        <select name="id_jenis_dokumen" class="form-select form-select-sm">
                            <?php foreach ($listJenisDokumen as $jd): ?>
                                <option value="<?= (int)$jd['id_jenis_dokumen'] ?>"><?= e($jd['nama_dokumen']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Dokumen Pendukung (Opsional)</label>
                        <input type="file" name="dokumen_perubahan" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Ajukan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleDataBaruInput() {
    const field = document.getElementById('fieldSelect').value;
    const wrapText = document.getElementById('wrapText');
    const wrapUnit = document.getElementById('wrapUnit');
    const wrapPek = document.getElementById('wrapPekerjaan');
    const inputText = document.getElementById('inputTextBaru');
    const selUnit = document.getElementById('selectUnitBaru');
    const selPek = document.getElementById('selectPekBaru');

    wrapText.classList.add('d-none');
    wrapUnit.classList.add('d-none');
    wrapPek.classList.add('d-none');
    inputText.removeAttribute('name');
    inputText.required = false;
    selUnit.removeAttribute('name');
    selPek.removeAttribute('name');

    if (field === 'id_unit_kerja') {
        wrapUnit.classList.remove('d-none');
        selUnit.setAttribute('name', 'data_baru');
    } else if (field === 'id_pekerjaan') {
        wrapPek.classList.remove('d-none');
        selPek.setAttribute('name', 'data_baru');
    } else {
        wrapText.classList.remove('d-none');
        inputText.setAttribute('name', 'data_baru');
        inputText.required = true;
        inputText.type = field === 'penghasilan_per_bulan' ? 'number' : (field === 'email' ? 'email' : 'text');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
