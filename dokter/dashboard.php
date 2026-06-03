<?php
$pageTitle = 'Dashboard Dokter';
$pageSubtitle = 'Selamat datang kembali, Dokter';
require_once '../includes/header.php';
checkRole(['dokter']);

$dokterId = getUserRefId();

// Get statistics
$totalPasienDitangani = $conn->query("SELECT COUNT(DISTINCT id_pasien) as c FROM rekam_medis WHERE id_dokter = $dokterId")->fetch_assoc()['c'];

// Data untuk Chart Kunjungan Pasien Dokter (1 Bulan Terakhir)
$chartDataQuery = $conn->query("
    SELECT tanggal_pemeriksaan, COUNT(*) as frekuensi
    FROM rekam_medis
    WHERE id_dokter = $dokterId AND tanggal_pemeriksaan >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
    GROUP BY tanggal_pemeriksaan
    ORDER BY tanggal_pemeriksaan ASC
");
$chartLabels = [];
$chartData = [];
while ($row = $chartDataQuery->fetch_assoc()) {
    $chartLabels[] = date('d M Y', strtotime($row['tanggal_pemeriksaan']));
    $chartData[] = $row['frekuensi'];
}
$totalResep = $conn->query("SELECT COUNT(*) as c FROM resep r JOIN rekam_medis rm ON r.id_rekam_medis = rm.id WHERE rm.id_dokter = $dokterId")->fetch_assoc()['c'];
$rmHariIni = $conn->query("SELECT COUNT(*) as c FROM rekam_medis WHERE id_dokter = $dokterId AND tanggal_pemeriksaan = CURDATE()")->fetch_assoc()['c'];

// Get doctor info
$dokterInfo = $conn->query("SELECT * FROM dokter WHERE id = $dokterId")->fetch_assoc();

// Recent records
$recentResult = $conn->query("SELECT rm.*, p.nama as nama_pasien 
    FROM rekam_medis rm 
    JOIN pasien p ON rm.id_pasien = p.id 
    WHERE rm.id_dokter = $dokterId
    ORDER BY rm.created_at DESC LIMIT 5");
$recentRM = [];
while ($r = $recentResult->fetch_assoc()) $recentRM[] = $r;

require_once '../includes/sidebar.php';
?>

<!-- Welcome Card -->
<div class="card mb-3">
    <div class="card-body" style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
        <div style="width:60px;height:60px;border-radius:16px;background:linear-gradient(135deg,var(--success),#059669);display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:white;">
            <i class="fas fa-user-md"></i>
        </div>
        <div>
            <h2 style="font-size:1.2rem;font-weight:700;"><?= htmlspecialchars($dokterInfo['nama'] ?? getUserName()) ?></h2>
            <p class="text-muted" style="font-size:0.88rem;">
                <span class="badge badge-success"><?= htmlspecialchars($dokterInfo['spesialisasi'] ?? '') ?></span>
                &nbsp; <?= htmlspecialchars($dokterInfo['jadwal_praktek'] ?? '') ?>
            </p>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card"><div class="stat-card-header"><span>Pasien Ditangani</span><div class="stat-icon blue"><i class="fas fa-users"></i></div></div><div class="stat-value"><?= $totalPasienDitangani ?></div></div>
    <div class="stat-card"><div class="stat-card-header"><span>Total Resep</span><div class="stat-icon purple"><i class="fas fa-prescription-bottle-alt"></i></div></div><div class="stat-value"><?= $totalResep ?></div></div>
    <div class="stat-card"><div class="stat-card-header"><span>Pemeriksaan Hari Ini</span><div class="stat-icon orange"><i class="fas fa-calendar-check"></i></div></div><div class="stat-value"><?= $rmHariIni ?></div></div>
</div>

<!-- Chart Kunjungan Pasien -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-header">
        <h2><i class="fas fa-chart-area" style="color: var(--primary)"></i> Grafik Kunjungan Pasien (1 Bulan Terakhir)</h2>
    </div>
    <div class="card-body" style="position: relative; height: 300px; width: 100%;">
        <canvas id="rmChart"></canvas>
    </div>
</div>

<!-- Recent Records -->
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-clock" style="color: var(--primary)"></i> Pemeriksaan Terakhir</h2>
        <a href="rekam_medis" class="btn btn-sm btn-secondary">Lihat Semua <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="card-body-np">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>No. RM</th><th>Pasien</th><th>Tanggal</th><th>Diagnosa</th></tr></thead>
                <tbody>
                    <?php if (count($recentRM) > 0): ?>
                        <?php foreach ($recentRM as $row): ?>
                        <tr>
                            <td><span class="badge badge-info"><?= $row['no_rm'] ?></span></td>
                            <td><?= htmlspecialchars($row['nama_pasien']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?></td>
                            <td><?= htmlspecialchars(substr($row['diagnosa'], 0, 50)) ?>...</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="fas fa-folder-open"></i><h3>Belum ada data</h3><p>Data pemeriksaan akan muncul di sini</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php if(count($recentRM) > 0): ?> <?php foreach($recentRM as $row): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $row['no_rm'] ?></span>
                        <strong style="margin-left: 8px; font-size: 1rem;"><?= htmlspecialchars($row['nama_pasien']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">Diagnosa</span><span class="m-card-value"><?= htmlspecialchars($row['diagnosa']) ?></span></div>
                </div>
            </div>
            <?php endforeach; ?> <?php else: ?>
            <div class="empty-state"><i class="fas fa-folder-open"></i><h3>Belum ada data</h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('rmChart').getContext('2d');
    
    // Gradient styling for beauty
    let gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(14, 165, 233, 0.4)'); // theme primary light
    gradient.addColorStop(1, 'rgba(14, 165, 233, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Jumlah Pasien',
                data: <?= json_encode($chartData) ?>,
                borderColor: '#0ea5e9', /* Tema hospital blue */
                backgroundColor: gradient,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#0ea5e9',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverBackgroundColor: '#0ea5e9',
                pointHoverBorderColor: '#ffffff',
                pointHoverRadius: 6,
                borderWidth: 3,
                fill: true,
                tension: 0.3 // Garis lebih luwes (smooth)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: { size: 13, family: "'Inter', sans-serif" },
                    bodyFont: { size: 14, weight: 'bold', family: "'Inter', sans-serif" },
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' Pasien Dilayani';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(203, 213, 225, 0.4)',
                        borderDash: [5, 5]
                    },
                    ticks: {
                        stepSize: 1,
                        color: '#64748b'
                    },
                    title: {
                        display: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#64748b'
                    },
                    title: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

