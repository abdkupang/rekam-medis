<?php
$pageTitle = 'Resep Obat Saya';
$pageSubtitle = 'Daftar resep obat yang diberikan kepada Anda';
require_once '../includes/header.php';
checkRole(['pasien']);

$pasienId = getUserRefId();

// Get all prescriptions for this patient
// Get all prescriptions for this patient
$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'tgl_desc';

$whereClause = "WHERE rm.id_pasien = $pasienId";
if ($q) {
    $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR r.nama_obat LIKE '%$q%' OR d.nama LIKE '%$q%')";
}

$orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC, r.id ASC";
if ($sort === 'tgl_desc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC, r.id ASC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC, r.id ASC";
elseif ($sort === 'nama_asc') $orderClause = "ORDER BY d.nama ASC, rm.tanggal_pemeriksaan DESC";
elseif ($sort === 'nama_desc') $orderClause = "ORDER BY d.nama DESC, rm.tanggal_pemeriksaan DESC";

$resepResult = $conn->query("SELECT r.*, rm.no_rm, rm.tanggal_pemeriksaan, d.nama as nama_dokter, d.spesialisasi 
    FROM resep r 
    JOIN rekam_medis rm ON r.id_rekam_medis = rm.id 
    JOIN dokter d ON rm.id_dokter = d.id 
    $whereClause $orderClause");

$grouped = [];
while ($r = $resepResult->fetch_assoc()) {
    $rmId = $r['id_rekam_medis'];
    if (!isset($grouped[$rmId])) {
        $grouped[$rmId] = [
            'no_rm' => $r['no_rm'],
            'tanggal' => $r['tanggal_pemeriksaan'],
            'dokter' => $r['nama_dokter'],
            'spesialis' => $r['spesialisasi'],
            'items' => []
        ];
    }
    $grouped[$rmId]['items'][] = $r;
}

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-prescription-bottle-alt" style="color: var(--success)"></i> Rekap Resep Obat Anda</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari resep obat..." value="<?= htmlspecialchars($q) ?>">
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

        <?php if (count($grouped) > 0): ?>
            <?php foreach ($grouped as $rmId => $group): ?>
            <div class="card rekam-medis-group" style="margin:16px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(16,185,129,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $group['no_rm'] ?></span>
                        <div style="margin-top: 4px; font-size: 0.9rem;" class="text-muted">Dari: <?= htmlspecialchars($group['dokter']) ?> <small>(<?= $group['spesialis'] ?>)</small></div>
                    </div>
                    <div style="display:flex; gap: 10px; flex-wrap:wrap; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($group['tanggal'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s;"></i>
                    </div>
                </div>
                
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <!-- Dekstop view -->
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama Obat</th>
                                    <th>Dosis</th>
                                    <th>Jumlah</th>
                                    <th>Aturan Pakai</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['items'] as $item): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['nama_obat']) ?></strong></td>
                                    <td><span class="badge badge-warning"><?= htmlspecialchars($item['dosis']) ?></span></td>
                                    <td><?= $item['jumlah'] ?></td>
                                    <td><?= htmlspecialchars($item['aturan_pakai']) ?></td>
                                    <td>
                                        <?php if ($item['status'] === 'diklaim'): ?>
                                        <span class="badge badge-diklaim"><i class="fas fa-check-circle"></i> Selesai</span>
                                        <?php else: ?>
                                        <span class="badge badge-warning">Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['keterangan'] ?: '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile view -->
                    <div class="mobile-card-list">
                        <?php foreach ($group['items'] as $item): ?>
                        <div class="m-card" style="margin-bottom: 8px;">
                            <div class="m-card-header">
                                <span class="m-card-title"><?= htmlspecialchars($item['nama_obat']) ?></span>
                                <div style="display:flex; gap:4px; align-items:center;">
                                    <span class="badge badge-warning"><?= htmlspecialchars($item['dosis']) ?> (<?= $item['jumlah'] ?>)</span>
                                    <?php if ($item['status'] === 'diklaim'): ?>
                                    <span class="badge badge-diklaim" style="padding:2px 6px; font-size:0.7rem;"><i class="fas fa-check"></i></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="m-card-row"><span class="m-card-label">Aturan</span><span class="m-card-value"><?= htmlspecialchars($item['aturan_pakai']) ?></span></div>
                            <?php if ($item['keterangan']): ?>
                            <div class="m-card-row"><span class="m-card-label">Keterangan</span><span class="m-card-value"><?= htmlspecialchars($item['keterangan']) ?></span></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-prescription-bottle"></i>
                <h3>Belum ada resep obat</h3>
                <p>Resep obat Anda akan muncul setelah pemeriksaan</p>
            </div>
        <?php endif; ?>
    </div>
</div>



<?php require_once '../includes/footer.php'; ?>
