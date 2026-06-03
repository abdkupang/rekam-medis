<?php
$pageTitle = 'Dashboard Pasien';
$pageSubtitle = 'Selamat datang di portal pasien';
require_once '../includes/header.php';
checkRole(['pasien']);

$pasienId = getUserRefId();

// Get patient info
$pasienInfo = $conn->query("SELECT * FROM pasien WHERE id = $pasienId")->fetch_assoc();

// Stats
$totalRM = $conn->query("SELECT COUNT(*) as c FROM rekam_medis WHERE id_pasien = $pasienId")->fetch_assoc()['c'];
$totalResep = $conn->query("SELECT COUNT(*) as c FROM resep r JOIN rekam_medis rm ON r.id_rekam_medis = rm.id WHERE rm.id_pasien = $pasienId")->fetch_assoc()['c'];
$lastVisit = $conn->query("SELECT tanggal_pemeriksaan FROM rekam_medis WHERE id_pasien = $pasienId ORDER BY tanggal_pemeriksaan DESC LIMIT 1")->fetch_assoc();

// Recent records
$recentResult = $conn->query("SELECT rm.*, d.nama as nama_dokter, d.spesialisasi 
    FROM rekam_medis rm 
    JOIN dokter d ON rm.id_dokter = d.id 
    WHERE rm.id_pasien = $pasienId
    ORDER BY rm.tanggal_pemeriksaan DESC LIMIT 5");
$recentRM = [];
while ($r = $recentResult->fetch_assoc()) $recentRM[] = $r;

require_once '../includes/sidebar.php';
?>

<!-- Patient Info Card -->
<div class="card mb-3">
    <div class="card-body" style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
        <div style="width:60px;height:60px;border-radius:16px;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:white;">
            <i class="fas fa-user"></i>
        </div>
        <div style="flex:1;">
            <h2 style="font-size:1.2rem;font-weight:700;"><?= htmlspecialchars($pasienInfo['nama'] ?? '') ?></h2>
            <p class="text-muted" style="font-size:0.85rem;">
                NIK: <?= $pasienInfo['nik'] ?? '' ?> &bull; 
                <?= $pasienInfo['jenis_kelamin'] ?? '' ?> &bull;
                <?= htmlspecialchars($pasienInfo['alamat'] ?? '') ?>
            </p>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card"><div class="stat-card-header"><span>Total Kunjungan</span><div class="stat-icon blue"><i class="fas fa-notes-medical"></i></div></div><div class="stat-value"><?= $totalRM ?></div></div>
    <div class="stat-card"><div class="stat-card-header"><span>Total Resep</span><div class="stat-icon green"><i class="fas fa-prescription-bottle-alt"></i></div></div><div class="stat-value"><?= $totalResep ?></div></div>
    <div class="stat-card"><div class="stat-card-header"><span>Kunjungan Terakhir</span><div class="stat-icon purple"><i class="fas fa-calendar-check"></i></div></div><div class="stat-value" style="font-size:1.2rem;"><?= $lastVisit ? date('d/m/Y', strtotime($lastVisit['tanggal_pemeriksaan'])) : '-' ?></div></div>
</div>

<!-- Recent -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-history" style="color: var(--primary)"></i> Riwayat Pemeriksaan</h2>
        <a href="rekam_medis" class="btn btn-sm btn-secondary">Lihat Semua <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="card-body-np">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>No. RM</th><th>Dokter</th><th>Tanggal</th><th>Diagnosa</th></tr></thead>
                <tbody>
                    <?php if (count($recentRM) > 0): ?>
                        <?php foreach ($recentRM as $row): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= $row['no_rm'] ?></span></td>
                            <td><?= htmlspecialchars($row['nama_dokter']) ?><br><small class="text-muted"><?= $row['spesialisasi'] ?></small></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?></td>
                            <td><?= htmlspecialchars(substr($row['diagnosa'], 0, 50)) ?>...</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="fas fa-folder-open"></i><h3>Belum ada riwayat pemeriksaan</h3><p>Data pemeriksaan akan muncul setelah Anda berkunjung</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php if(count($recentRM) > 0): ?> <?php foreach($recentRM as $row): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= htmlspecialchars($row['nama_dokter']) ?></span>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">No. RM</span><span class="m-card-value"><?= $row['no_rm'] ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Spesialis</span><span class="m-card-value"><?= htmlspecialchars($row['spesialisasi']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Diagnosa</span><span class="m-card-value"><?= htmlspecialchars($row['diagnosa']) ?></span></div>
                </div>
            </div>
            <?php endforeach; ?> <?php else: ?>
            <div class="empty-state"><i class="fas fa-folder-open"></i><h3>Belum ada riwayat</h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

