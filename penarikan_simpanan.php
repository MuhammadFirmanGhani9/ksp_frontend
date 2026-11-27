<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'data_dummy.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Permintaan Penarikan Simpanan</h4>
        <p class="text-muted small mb-0">Pengajuan penarikan saldo simpanan sukarela serta penerbitan surat keputusan penarikan.</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTarik">
        <i class="bi bi-plus-lg me-1"></i> Ajukan Penarikan
    </button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Formulir</th>
                    <th>Anggota</th>
                    <th>Nominal Penarikan</th>
                    <th>Rekening Tujuan</th>
                    <th>Alasan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">TRK-202611-014</td>
                    <td>Siti Aminah <br><small class="text-muted">ANG-2026-0002</small></td>
                    <td class="fw-bold text-danger">Rp 2.500.000</td>
                    <td>Bank Nagari<br><small class="text-muted">2100.0210.88912-1</small></td>
                    <td>Keperluan biaya pendidikan</td>
                    <td><span class="badge bg-warning text-dark">Menunggu Keputusan</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalSuratTarik">
                            <i class="bi bi-envelope-paper"></i> Proses Keputusan
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Pengajuan Penarikan -->
<div class="modal fade" id="modalTarik" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Form Permintaan Penarikan Simpanan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Formulir</label>
                    <input type="text" name="no_formulir" class="form-control bg-light" value="TRK-202611-015" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Anggota *</label>
                    <select name="id_anggota" class="form-select">
                        <?php foreach ($dummy_anggota as $ang): ?>
                            <option value="<?= $ang['id_anggota'] ?>"><?= $ang['no_anggota'] ?> - <?= $ang['nama_lengkap'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Penarikan (Rp) *</label>
                    <input type="number" name="nominal_penarikan" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Metode Pencairan</label>
                        <select name="id_metode" class="form-select">
                            <option value="2">Transfer Bank</option>
                            <option value="1">Tunai</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Bank Tujuan</label>
                        <select name="id_bank" class="form-select">
                            <?php foreach ($ref_bank as $i => $bk): ?>
                                <option value="<?= $i+1 ?>"><?= $bk ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Rekening Tujuan</label>
                    <input type="text" name="no_rekening_tujuan" class="form-control" placeholder="Nomor rekening anggota">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan Penarikan</label>
                    <textarea name="alasan_penarikan" class="form-control" rows="2" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Kirim Permintaan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Penerbitan Surat Pemberitahuan Penarikan (PEMBERITAHUAN_PENARIKAN) -->
<div class="modal fade" id="modalSuratTarik" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Surat Pemberitahuan Keputusan Penarikan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Surat</label>
                    <input type="text" name="no_surat" class="form-control bg-light" value="SRT-TRK-202611-014" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keputusan *</label>
                    <select name="keputusan" class="form-select">
                        <option value="Disetujui">Disetujui (Siap Dicairkan)</option>
                        <option value="Ditunda">Ditunda Sementara</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ditunda Sampai (Jika Ditunda)</label>
                        <input type="date" name="ditunda_sampai" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Dapat Diajukan Kembali</label>
                        <input type="date" name="dapat_diajukan_kembali" class="form-control">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alasan / Catatan Surat</label>
                    <textarea name="alasan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success btn-sm">Terbitkan Surat</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>