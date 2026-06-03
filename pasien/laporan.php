<?php
$pageTitle = 'Laporan Saya';
$pageSubtitle = 'Cetak laporan riwayat medis Anda';
require_once '../includes/header.php';
checkRole(['pasien']);

$pasienId = getUserRefId();
$pasienData = $conn->query("SELECT * FROM pasien WHERE id = $pasienId")->fetch_assoc();

// Period filter
$filterType = $_GET['type'] ?? 'rekam_medis';
$periode = $_GET['periode'] ?? 'semua';

$today = date('Y-m-d');
switch ($periode) {
    case 'semua': $filterFrom = '2000-01-01'; $filterTo = date('Y-m-d', strtotime('+1 year')); break;
    case '1minggu': $filterFrom = date('Y-m-d', strtotime('-1 week')); $filterTo = $today; break;
    case '2minggu': $filterFrom = date('Y-m-d', strtotime('-2 weeks')); $filterTo = $today; break;
    case '1bulan': $filterFrom = date('Y-m-d', strtotime('-1 month')); $filterTo = $today; break;
    case '3bulan': $filterFrom = date('Y-m-d', strtotime('-3 months')); $filterTo = $today; break;
    case '6bulan': $filterFrom = date('Y-m-d', strtotime('-6 months')); $filterTo = $today; break;
    case '1tahun': $filterFrom = date('Y-m-d', strtotime('-1 year')); $filterTo = $today; break;
    case '2tahun': $filterFrom = date('Y-m-d', strtotime('-2 years')); $filterTo = $today; break;
    case 'tahun_ini': $filterFrom = date('Y-01-01'); $filterTo = $today; break;
    case 'bulan_ini': $filterFrom = date('Y-m-01'); $filterTo = $today; break;
    default:
        $filterFrom = $_GET['from'] ?? date('Y-01-01');
        $filterTo = $_GET['to'] ?? $today;
        break;
}

$periodeLabels = [
    'semua' => 'Semua Data',
    '1minggu' => '1 Minggu Terakhir',
    '2minggu' => '2 Minggu Terakhir',
    'bulan_ini' => 'Bulan Ini',
    '1bulan' => '1 Bulan Terakhir',
    '3bulan' => '3 Bulan Terakhir',
    '6bulan' => '6 Bulan Terakhir',
    'tahun_ini' => 'Tahun Ini',
    '1tahun' => '1 Tahun Terakhir',
    '2tahun' => '2 Tahun Terakhir',
    'custom' => 'Kustom',
];

$reportData = null;
$reportTitle = '';

$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? '';

if ($filterType === 'rekam_medis') {
    $reportTitle = 'Laporan Riwayat Rekam Medis';
    if (!$sort) $sort = 'tgl_desc';
    $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
    if ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC";
    elseif ($sort === 'nama_asc') $orderClause = "ORDER BY d.nama ASC";
    elseif ($sort === 'nama_desc') $orderClause = "ORDER BY d.nama DESC";

    $whereClause = "rm.id_pasien = $pasienId AND rm.tanggal_pemeriksaan BETWEEN '$filterFrom' AND '$filterTo'";
    if ($q) $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR d.nama LIKE '%$q%' OR rm.diagnosa LIKE '%$q%')";

    $reportData = $conn->query("SELECT rm.*, d.nama as nama_dokter, d.spesialisasi 
        FROM rekam_medis rm 
        JOIN dokter d ON rm.id_dokter = d.id 
        WHERE $whereClause
        $orderClause");
} elseif ($filterType === 'resep') {
    $reportTitle = 'Laporan Resep Obat Saya';
    if (!$sort) $sort = 'tgl_desc';
    $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
    if ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC";
    elseif ($sort === 'nama_asc') $orderClause = "ORDER BY d.nama ASC";
    elseif ($sort === 'nama_desc') $orderClause = "ORDER BY d.nama DESC";

    $whereClause = "rm.id_pasien = $pasienId AND rm.tanggal_pemeriksaan BETWEEN '$filterFrom' AND '$filterTo'";
    if ($q) $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR d.nama LIKE '%$q%' OR r.nama_obat LIKE '%$q%')";
    
    $reportData = $conn->query("SELECT r.*, rm.no_rm, rm.tanggal_pemeriksaan, d.nama as nama_dokter 
        FROM resep r 
        JOIN rekam_medis rm ON r.id_rekam_medis = rm.id 
        JOIN dokter d ON rm.id_dokter = d.id 
        WHERE $whereClause
        $orderClause");
}

$reportList = [];
if ($reportData) {
    while ($r = $reportData->fetch_assoc()) {
        $reportList[] = $r;
    }
}

require_once '../includes/sidebar.php';

?>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" id="filterForm">
            <!-- Row 1: Main filters -->
            <div class="d-flex align-center gap-2 flex-wrap" style="margin-bottom: 12px;">
                <div class="form-group" style="margin-bottom:0; min-width:150px;">
                    <label style="font-size:0.78rem;">Jenis Laporan</label>
                    <select name="type" class="form-control" onchange="this.form.submit()">
                        <option value="rekam_medis" <?= $filterType === 'rekam_medis' ? 'selected' : '' ?>>Rekam Medis</option>
                        <option value="resep" <?= $filterType === 'resep' ? 'selected' : '' ?>>Resep Obat</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0; min-width:150px;">
                    <label style="font-size:0.78rem;">Pencarian</label>
                    <input type="text" name="q" class="form-control" placeholder="Cari..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <div class="form-group" style="margin-bottom:0; min-width:130px;">
                    <label style="font-size:0.78rem;">Urutan</label>
                    <select name="sort" class="form-control" onchange="this.form.submit()">
                        <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="tgl_asc" <?= $sort === 'tgl_asc' ? 'selected' : '' ?>>Terlama</option>
                        <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                        <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Date range -->
            <div class="d-flex align-center gap-2 flex-wrap">
                <div class="form-group" style="margin-bottom:0; min-width:150px;">
                    <label style="font-size:0.78rem;">Periode</label>
                    <select name="periode" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($periodeLabels as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $periode === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-size:0.78rem;">Dari Tanggal</label>
                    <input type="date" name="from" class="form-control" value="<?= $filterFrom ?>">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-size:0.78rem;">Sampai Tanggal</label>
                    <input type="date" name="to" class="form-control" value="<?= $filterTo ?>">
                </div>
                <div class="form-group" style="margin-bottom:0; align-self:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Terapkan</button>
                </div>
            </div>

            <!-- Summary Row -->
            <div style="display:flex; align-items:center; justify-content:space-between; margin-top:12px; padding-top:12px; border-top:1px solid var(--border);">
                <span class="text-muted" style="font-size:0.82rem;">
                    <i class="fas fa-database"></i>
                    <?= $periodeLabels[$periode] ?? 'Kustom' ?>: <?= date('d/m/Y', strtotime($filterFrom)) ?> — <?= date('d/m/Y', strtotime($filterTo)) ?>
                    &bull; <strong><?= count($reportList) ?></strong> data
                </span>
                <button type="button" class="btn btn-success btn-sm" onclick="printReport()"><i class="fas fa-print"></i> Cetak</button>
            </div>
        </form>
    </div>
</div>

<script>
function setPeriodeCustom() {
    const sel = document.querySelector('select[name="periode"]');
    if (sel) sel.value = 'custom';
}
</script>

<div class="card" id="reportArea">
    <div class="card-header">
        <h2><i class="fas fa-file-alt" style="color: var(--primary)"></i> <?= $reportTitle ?></h2>
    </div>
    <div class="card-body-np">
        <?php if ($filterType === 'rekam_medis'): ?>
        <div class="table-responsive print-table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>No</th><th>Tanggal</th><th>Keluhan</th><th>Dokter</th><th>Diagnosa</th><th>Tindakan</th></tr>
                </thead>
                <tbody>
                    <?php $n=1; if(count($reportList) > 0): foreach($reportList as $r): ?>
                    <tr>
                        <td><?= $n++ ?></td>
                        <td>
                            <span style="color:var(--text-secondary); font-size:0.85rem;"><i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($r['tanggal_pemeriksaan'])) ?></span>
                            <div style="margin-top:4px;"><span class="badge badge-info" style="font-size:0.75rem;"><?= $r['no_rm'] ?></span></div>
                        </td>
                        <td><?= htmlspecialchars($r['keluhan']) ?></td>
                        <td><strong><?= htmlspecialchars($r['nama_dokter']) ?></strong></td>
                        <td><strong><?= htmlspecialchars($r['diagnosa']) ?></strong></td>
                        <td><?= htmlspecialchars($r['tindakan']) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="fas fa-folder-open"></i><h3>Tidak ada data</h3></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php if(count($reportList) > 0): foreach($reportList as $r): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $r['no_rm'] ?></span>
                        <strong style="margin-left:8px; font-size:0.9rem;"><?= htmlspecialchars($r['nama_dokter']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($r['tanggal_pemeriksaan'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">Keluhan</span><span class="m-card-value"><?= htmlspecialchars($r['keluhan']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Diagnosa</span><span class="m-card-value"><?= htmlspecialchars($r['diagnosa']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Tindakan</span><span class="m-card-value"><?= htmlspecialchars($r['tindakan']) ?></span></div>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div class="empty-state"><i class="fas fa-folder-open"></i><h3>Tidak ada data</h3></div>
            <?php endif; ?>
        </div>

        <?php elseif ($filterType === 'resep'): ?>
        <?php 
        $groupedResep = [];
        if(count($reportList) > 0) {
            foreach($reportList as $r) {
                if (!isset($groupedResep[$r['no_rm']])) {
                    $groupedResep[$r['no_rm']] = [
                        'dokter' => $r['nama_dokter'],
                        'tanggal' => $r['tanggal_pemeriksaan'],
                        'items' => []
                    ];
                }
                $groupedResep[$r['no_rm']]['items'][] = $r;
            }
        }
        ?>
        <div class="print-table-wrapper" style="display:none;">
            <?php if(count($groupedResep) > 0): foreach($groupedResep as $rmId => $group): ?>
            <div style="margin-bottom: 20px; page-break-inside: avoid; border: 1px solid #e2e8f0; padding: 10px; border-radius: 6px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; border-bottom: 2px solid #1a365d; padding-bottom: 6px;">
                    <div style="font-weight: bold; color: #1a365d; font-size: 11px;">Dokter: <?= htmlspecialchars($group['dokter']) ?></div>
                    <div style="font-size: 10px; color: #4a5568;">Tgl: <?= date('d/m/Y', strtotime($group['tanggal'])) ?></div>
                </div>
                <table class="table" style="margin-bottom: 0;">
                    <thead><tr><th>Obat</th><th>Dosis</th><th>Jumlah</th><th>Aturan Pakai</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        <?php foreach($group['items'] as $item): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['nama_obat']) ?></strong></td>
                            <td><?= htmlspecialchars($item['dosis']) ?></td>
                            <td><?= $item['jumlah'] ?></td>
                            <td><?= htmlspecialchars($item['aturan_pakai']) ?></td>
                            <td><?= htmlspecialchars($item['keterangan'] ?: '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; else: ?>
            <div class="empty-state"><h3>Tidak ada data</h3></div>
            <?php endif; ?>
        </div>

        <div>
        <div>
            <?php if(count($groupedResep) > 0): foreach($groupedResep as $rmId => $group): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(139,92,246,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $rmId ?></span>
                        <strong style="margin-left:8px; font-size:0.9rem;">dr. <?= htmlspecialchars($group['dokter']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($group['tanggal'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Nama Obat</th><th>Dosis</th><th>Jumlah</th><th>Aturan Pakai</th><th>Status</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                <?php foreach($group['items'] as $item): ?>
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
                    <div class="mobile-card-list">
                        <?php foreach($group['items'] as $item): ?>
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
                            <?php if($item['keterangan']): ?><div class="m-card-row"><span class="m-card-label">Keterangan</span><span class="m-card-value"><?= htmlspecialchars($item['keterangan']) ?></span></div><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div class="empty-state"><i class="fas fa-folder-open"></i><h3>Tidak ada data</h3></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleCustomDate(val) {
    const row = document.getElementById('customDateRow');
    if (row) row.style.display = val === 'custom' ? 'flex' : 'none';
}

function printReport() {
    const content = document.getElementById('reportArea');
    const totalData = <?= count($reportList) ?>;
    
    if (totalData === 0) {
        showToast('danger', 'Tidak ada riwayat untuk dicetak. Silakan ubah filter atau periode terlebih dahulu.');
        return;
    }
    
    const win = window.open('', '_blank');
    win.document.write(`
        <html><head>
            <title><?= $reportTitle ?> - <?= htmlspecialchars($pasienData['nama']) ?></title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Inter', 'Segoe UI', sans-serif; color: #1a1a1a; padding: 0; background: #fff; }
                .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 15mm 20mm 20mm; position: relative; }
                .kop-surat { display: flex; align-items: center; gap: 20px; padding-bottom: 12px; border-bottom: 4px solid #1a365d; position: relative; }
                .kop-surat::after { content:''; position:absolute; bottom:4px; left:0; right:0; border-bottom: 1.5px solid #1a365d; }
                .kop-logo { width: 75px; height: 75px; border: 2px solid #1a365d; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size: 36px; flex-shrink: 0; background: linear-gradient(135deg, #ebf8ff, #e2e8f0); }
                .kop-text { flex: 1; text-align: center; }
                .kop-text h1 { font-family: 'Times New Roman', Georgia, serif; font-size: 20px; font-weight: bold; color: #1a365d; letter-spacing: 2px; text-transform: uppercase; line-height: 1.3; }
                .kop-text h2 { font-family: 'Times New Roman', Georgia, serif; font-size: 14px; font-weight: normal; color: #2d3748; margin-top: 2px; }
                .kop-text .kop-address { font-size: 10px; color: #4a5568; margin-top: 4px; line-height: 1.5; }
                .kop-placeholder { width: 75px; flex-shrink: 0; }
                .nomor-surat { text-align: center; margin: 18px 0 6px; font-size: 10px; color: #4a5568; }
                .nomor-surat span { border-bottom: 1px solid #a0aec0; padding-bottom: 2px; }
                .report-title { text-align: center; margin: 12px 0 20px; }
                .report-title h3 { font-family: 'Times New Roman', Georgia, serif; font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 3px; color: #1a365d; text-decoration: underline; text-underline-offset: 4px; }
                .report-title p { font-size: 10.5px; color: #4a5568; margin-top: 6px; }
                .patient-info { background: #f7fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 16px; margin-bottom: 16px; }
                .patient-info h4 { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #1a365d; margin-bottom: 8px; font-weight: 700; }
                .patient-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; font-size: 10px; color: #2d3748; }
                .patient-grid .pg-item { display:flex; gap:4px; padding: 2px 0; }
                .patient-grid .pg-label { font-weight: 600; min-width: 100px; }
                table { width: 100%; border-collapse: collapse; font-size: 9.5px; margin-bottom: 16px; }
                th { background: #1a365d; color: #fff; padding: 8px 10px; text-align: left; font-weight: 600; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; }
                td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; color: #2d3748; vertical-align: top; }
                tr:nth-child(even) td { background: #f7fafc; }
                th:first-child, td:first-child { text-align: center; width: 35px; }
                .report-summary { background: #f7fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 30px; font-size: 10px; color: #2d3748; display:flex; justify-content:space-between; }
                .report-summary strong { color: #1a365d; }
                .signature-area { display: flex; justify-content: flex-end; margin-top: 40px; }
                .sig-block { text-align: center; width: 200px; }
                .sig-space { height: 60px; }
                .sig-name { font-weight: bold; text-decoration: underline; }
                .sig-nip { font-size: 9px; color: #4a5568; }
                .page-footer { position: absolute; bottom: 10mm; left: 20mm; right: 20mm; border-top: 1px solid #e2e8f0; padding-top: 8px; display: flex; justify-content: space-between; font-size: 8px; color: #a0aec0; }
                @media print {
                    @page { size: A4; margin: 0; }
                    body { padding: 0; margin: 0; }
                    .page { padding: 15mm 20mm; min-height: auto; width: 100%; box-shadow: none; }
                    tfoot .page-footer-space { height: 40px; }
                    .page-footer { position: fixed; bottom: 10mm; left: 20mm; right: 20mm; padding-top: 8px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; font-size: 8px; color: #a0aec0; }
                    tr:nth-child(even) td { background: #f7fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                    th { background: #1a365d !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
                @media screen { .page { box-shadow: 0 0 20px rgba(0,0,0,0.1); margin: 20px auto; } }
            </style>
        </head><body>
            <div class="page">
                <table style="width: 100%; border: none; margin: 0; padding: 0;">
                    <thead><tr><td>
                        <!-- KOP SURAT -->
                        <div class="kop-surat">
                            <div class="kop-logo" style="border: none; background: transparent;"><img src="../assets/image/logo.png" style="width: 70px; height: auto;"></div>
                            <div class="kop-text">
                                <h2>YAYASAN SINAR KASIH TANA TORAJA</h2>
                                <h1>RUMAH SAKIT SINAR KASIH</h1>
                                <div class="kop-address">
                                    Jl. Pongtiku No. 1, Makale, Tana Toraja, Sulawesi Selatan 91811<br>
                                    Telp: (0423) 123456 &bull; Fax: (0423) 123457 &bull; Email: info@rssinarkasih.com
                                </div>
                            </div>
                            <div class="kop-placeholder"></div>
                        </div>

                        <!-- NOMOR SURAT -->
                        <div class="nomor-surat">
                            <span>No: LAP/${new Date().getFullYear()}/${String(new Date().getMonth()+1).padStart(2,'0')}/${String(Math.floor(Math.random()*9000)+1000)}</span>
                        </div>

                        <!-- JUDUL -->
                        <div class="report-title">
                            <h3><?= strtoupper($reportTitle) ?></h3>
                            <?php if (isset($filterFrom) && $periode !== 'semua'): ?>
                            <p>Periode: <?= date('d F Y', strtotime($filterFrom)) ?> s/d <?= date('d F Y', strtotime($filterTo)) ?></p>
                            <?php else: ?>
                            <p>Data per tanggal <?= date('d F Y') ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="report-info">
                            <div class="info-item"><span class="info-label">Tanggal Cetak:</span> ${new Date().toLocaleDateString('id-ID', {weekday:'long', day:'2-digit',month:'long',year:'numeric'})}</div>
                            <div class="info-item"><span class="info-label">Total Data:</span> ${totalData} record</div>
                            <div class="info-item"><span class="info-label">Dicetak oleh:</span> Pasien <?= htmlspecialchars($pasienData['nama']) ?></div>
                        </div>

                        <div class="patient-info">
                            <h4>📋 Data Pasien</h4>
                            <div class="patient-grid">
                                <div class="pg-item"><span class="pg-label">Nama:</span> <?= htmlspecialchars($pasienData['nama']) ?></div>
                                <div class="pg-item"><span class="pg-label">NIK:</span> <?= $pasienData['nik'] ?></div>
                                <div class="pg-item"><span class="pg-label">Jenis Kelamin:</span> <?= $pasienData['jenis_kelamin'] ?></div>
                                <div class="pg-item"><span class="pg-label">Tgl Lahir:</span> <?= date('d F Y', strtotime($pasienData['tanggal_lahir'])) ?></div>
                                <div class="pg-item"><span class="pg-label">Alamat:</span> <?= htmlspecialchars($pasienData['alamat']) ?></div>
                                <div class="pg-item"><span class="pg-label">No. Telepon:</span> <?= htmlspecialchars($pasienData['no_telepon']) ?></div>
                            </div>
                        </div>
                    </td></tr></thead>
                    
                    <tbody><tr><td>
                        <!-- TABLE -->
                        ${content.querySelector('.print-table-wrapper').innerHTML}

                        <!-- SUMMARY -->
                        <div class="report-summary">
                            <span>Total data yang ditampilkan: <strong>${totalData} record</strong></span>
                            <span>Dicetak pada: <strong>${new Date().toLocaleDateString('id-ID', {day:'2-digit',month:'long',year:'numeric'})} ${new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'})}</strong></span>
                        </div>

                        <!-- TANDA TANGAN -->
                        <div class="signature-area">
                            <div class="sig-block">
                                <div class="sig-title">Makale, ${new Date().toLocaleDateString('id-ID', {day:'2-digit',month:'long',year:'numeric'})}</div>
                                <div class="sig-title"><strong>Pasien</strong></div>
                                <div class="sig-space"></div>
                                <div class="sig-name"><?= htmlspecialchars($pasienData['nama']) ?></div>
                                <div class="sig-nip">NIK. <?= $pasienData['nik'] ?></div>
                            </div>
                        </div>
                    </td></tr></tbody>
                    
                    <tfoot><tr><td><div class="page-footer-space"></div></td></tr></tfoot>
                </table>

                <!-- PAGE FOOTER (FIXED) -->
                <div class="page-footer" style="justify-content: center;">
                    <span>Dokumen ini dicetak secara otomatis oleh SIMRS Sinar Kasih</span>
                </div>
            </div>
        </body></html>
    `);
    win.document.close();
    setTimeout(() => win.print(), 600);
}
</script>

<?php require_once '../includes/footer.php'; ?>

