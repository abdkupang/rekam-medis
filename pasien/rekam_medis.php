<?php
$pageTitle = 'Rekam Medis Saya';
$pageSubtitle = 'Riwayat pemeriksaan dan diagnosa Anda';
require_once '../includes/header.php';
checkRole(['pasien']);

$pasienId = getUserRefId();

$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'tgl_desc';

$whereClause = "WHERE rm.id_pasien = $pasienId";
if ($q) {
    $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR rm.keluhan LIKE '%$q%' OR rm.diagnosa LIKE '%$q%' OR d.nama LIKE '%$q%')";
}

$orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
if ($sort === 'tgl_desc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC";
elseif ($sort === 'nama_asc') $orderClause = "ORDER BY d.nama ASC";
elseif ($sort === 'nama_desc') $orderClause = "ORDER BY d.nama DESC";

$rmResult = $conn->query("SELECT rm.*, d.nama as nama_dokter, d.spesialisasi 
    FROM rekam_medis rm 
    JOIN dokter d ON rm.id_dokter = d.id 
    $whereClause $orderClause");
$rmList = [];
while ($r = $rmResult->fetch_assoc()) $rmList[] = $r;

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-notes-medical" style="color: var(--primary)"></i> Riwayat Rekam Medis</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari rekam medis..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <select name="sort" class="form-control" onchange="this.form.submit()" style="width: auto;">
                    <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="tgl_asc" <?= $sort === 'tgl_asc' ? 'selected' : '' ?>>Terlama</option>
                    <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama Dokter (A-Z)</option>
                    <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama Dokter (Z-A)</option>
                </select>
                <noscript><button type="submit" class="btn btn-secondary btn-sm">Filter</button></noscript>
            </form>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($rmList) > 0): ?>
            <?php foreach ($rmList as $row): ?>
            <div class="card rekam-medis-group" style="margin:16px; border-radius: var(--radius);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); cursor: pointer; display: flex; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div style="flex:1;">
                        <span class="badge badge-info" style="font-size:0.8rem;"><?= $row['no_rm'] ?></span>
                        &nbsp;
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d F Y', strtotime($row['tanggal_pemeriksaan'])) ?>
                        </span>
                        <div class="mt-1">
                            <span class="badge badge-success">
                                <i class="fas fa-user-md"></i> <?= htmlspecialchars($row['nama_dokter']) ?> — <?= $row['spesialisasi'] ?>
                            </span>
                        </div>
                    </div>
                    <div style="color: var(--text-secondary); width: 30px; text-align:right;">
                        <i class="fas fa-chevron-down accordion-icon"></i>
                    </div>
                </div>
                <div class="card-body accordion-body" style="display: none; border-top: 1px solid var(--border);">
                    <div class="detail-list">
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-comment-medical"></i> Keluhan</div>
                            <div class="detail-value"><?= htmlspecialchars($row['keluhan']) ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-stethoscope"></i> Diagnosa</div>
                            <div class="detail-value"><?= htmlspecialchars($row['diagnosa']) ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-hand-holding-medical"></i> Tindakan</div>
                            <div class="detail-value"><?= htmlspecialchars($row['tindakan']) ?></div>
                        </div>
                        <?php if ($row['keterangan']): ?>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-info-circle"></i> Keterangan</div>
                            <div class="detail-value"><?= htmlspecialchars($row['keterangan']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php
                    // Get prescriptions for this record
                    $resepRM = $conn->query("SELECT * FROM resep WHERE id_rekam_medis = " . $row['id']);
                    $resepItems = [];
                    while ($rs = $resepRM->fetch_assoc()) $resepItems[] = $rs;
                    if (count($resepItems) > 0):
                    ?>
                    <div class="mt-2">
                        <h4 style="font-size:0.88rem; font-weight:600; color:var(--text-secondary); margin-bottom:10px;">
                            <i class="fas fa-pills"></i> Resep Obat
                        </h4>
                        <!-- Desktop table -->
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Nama Obat</th><th>Dosis</th><th>Jumlah</th><th>Aturan Pakai</th><th>Status</th><th>Ket</th></tr></thead>
                                <tbody>
                                    <?php foreach ($resepItems as $resep): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($resep['nama_obat']) ?></strong></td>
                                        <td><span class="badge badge-warning"><?= htmlspecialchars($resep['dosis']) ?></span></td>
                                        <td><?= $resep['jumlah'] ?></td>
                                        <td><?= htmlspecialchars($resep['aturan_pakai']) ?></td>
                                        <td>
                                            <?php if ($resep['status'] === 'diklaim'): ?>
                                            <span class="badge badge-diklaim"><i class="fas fa-check-circle"></i> Selesai</span>
                                            <?php else: ?>
                                            <span class="badge badge-warning">Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($resep['keterangan'] ?: '-') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- Mobile cards for prescriptions -->
                        <div class="mobile-card-list">
                            <?php foreach ($resepItems as $resep): ?>
                            <div class="m-card" style="margin-bottom:6px;">
                                <div class="m-card-header">
                                    <span class="m-card-title"><?= htmlspecialchars($resep['nama_obat']) ?></span>
                                    <div style="display:flex; gap:4px; align-items:center;">
                                        <span class="badge badge-warning"><?= htmlspecialchars($resep['dosis']) ?> (<?= $resep['jumlah'] ?>)</span>
                                        <?php if ($resep['status'] === 'diklaim'): ?>
                                        <span class="badge badge-diklaim" style="padding:2px 6px; font-size:0.7rem;"><i class="fas fa-check"></i></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="m-card-row"><span class="m-card-label">Aturan</span><span class="m-card-value"><?= htmlspecialchars($resep['aturan_pakai']) ?></span></div>
                                <?php if ($resep['keterangan']): ?>
                                <div class="m-card-row"><span class="m-card-label">Ket</span><span class="m-card-value"><?= htmlspecialchars($resep['keterangan']) ?></span></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <h3>Belum ada rekam medis</h3>
                <p>Data rekam medis Anda akan muncul setelah pemeriksaan</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</script>

<?php require_once '../includes/footer.php'; ?>
