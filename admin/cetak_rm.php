<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkRole(['admin', 'dokter']);

$no_rm = $_GET['no_rm'] ?? '';
if (!$no_rm) die('No RM tidak valid');

// Get rekam medis detail
$stmt = $conn->prepare("SELECT rm.*, p.nama as nama_pasien, p.nik, p.jenis_kelamin, p.tanggal_lahir, p.alamat, p.no_telepon as telp_pasien, d.nama as nama_dokter, d.spesialisasi, pd.golongan_darah, pd.tinggi_badan, pd.berat_badan, pd.riwayat_alergi 
    FROM rekam_medis rm 
    JOIN pasien p ON rm.id_pasien = p.id 
    LEFT JOIN pasien_detail pd ON p.id = pd.id_pasien
    JOIN dokter d ON rm.id_dokter = d.id 
    WHERE rm.no_rm = ?");
$stmt->bind_param("s", $no_rm);
$stmt->execute();
$rm = $stmt->get_result()->fetch_assoc();

if ($rm) $id = $rm['id'];

if (!$rm) die('Data tidak ditemukan');

// Get resep
$resepList = $conn->query("SELECT * FROM resep WHERE id_rekam_medis = $id ORDER BY id ASC");

// Calculate age
$birthDate = new DateTime($rm['tanggal_lahir']);
$now = new DateTime();
$age = $now->diff($birthDate)->y;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekam Medis <?= $rm['no_rm'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Times+New+Roman&family=Inter:wght@400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', 'Segoe UI', sans-serif; color: #1a1a1a; padding: 0; background: #e2e8f0; }
        
        .print-btn-area { padding: 20px; text-align: center; background: #fff; border-bottom: 1px solid #cbd5e1; margin-bottom: 20px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; transition: 0.2s; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .btn-secondary { background: #64748b; color: #fff; }
        .btn-secondary:hover { background: #475569; }
        
        .page { max-width: 210mm; width: 100%; min-height: 297mm; margin: 0 auto; padding: 15mm 20mm 20mm; position: relative; background: #fff; box-shadow: 0 0 20px rgba(0,0,0,0.1); overflow-x: auto; }

        /* === KOP SURAT === */
        .kop-surat { display: flex; align-items: center; gap: 20px; padding-bottom: 12px; border-bottom: 4px solid #1a365d; position: relative; }
        .kop-surat::after { content:''; position:absolute; bottom:4px; left:0; right:0; border-bottom: 1.5px solid #1a365d; }
        .kop-logo { width: 75px; height: 75px; border: 2px solid #1a365d; border-radius: 12px; display:flex; align-items:center; justify-content:center; font-size: 36px; flex-shrink: 0; background: linear-gradient(135deg, #ebf8ff, #e2e8f0); }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { font-family: 'Times New Roman', Georgia, serif; font-size: 20px; font-weight: bold; color: #1a365d; letter-spacing: 2px; text-transform: uppercase; line-height: 1.3; }
        .kop-text h2 { font-family: 'Times New Roman', Georgia, serif; font-size: 14px; font-weight: normal; color: #2d3748; margin-top: 2px; }
        .kop-text .kop-address { font-size: 10px; color: #4a5568; margin-top: 4px; line-height: 1.5; }
        .kop-placeholder { width: 75px; flex-shrink: 0; }

        /* === NOMOR SURAT === */
        .nomor-surat { text-align: center; margin: 18px 0 6px; font-size: 10px; color: #4a5568; }
        .nomor-surat span { border-bottom: 1px solid #a0aec0; padding-bottom: 2px; }

        /* === JUDUL === */
        .report-title { text-align: center; margin: 12px 0 20px; }
        .report-title h3 { font-family: 'Times New Roman', Georgia, serif; font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 3px; color: #1a365d; text-decoration: underline; text-underline-offset: 4px; }

        /* === TABLES === */
        h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #1a365d; margin: 24px 0 8px; font-weight: 700; border-left: 3px solid #1a365d; padding-left: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 16px; }
        .table-info th { width: 25%; background: #f8fafc; text-align: left; padding: 8px 12px; color: #475569; font-weight: 600; border: 1px solid #e2e8f0; }
        .table-info td { padding: 8px 12px; border: 1px solid #e2e8f0; color: #1e293b; }
        
        .table-data th { background: #1a365d; color: #fff; padding: 8px 10px; text-align: left; font-weight: 600; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid #1a365d; }
        .table-data td { padding: 8px 10px; border: 1px solid #e2e8f0; color: #1e293b; }
        .table-data tr:nth-child(even) td { background: #f8fafc; }

        /* === TTD === */
        .signature-area { display: flex; justify-content: space-between; margin-top: 50px; page-break-inside: avoid; }
        .sig-block { text-align: center; width: 200px; }
        .sig-block .sig-title { font-size: 10px; color: #4a5568; margin-bottom: 2px; }
        .sig-block .sig-name { font-size: 11px; font-weight: 700; color: #1a365d; border-top: 1.5px solid #1a365d; padding-top: 4px; display: inline-block; min-width: 160px; margin-top: 60px;}
        .sig-block .sig-nip { font-size: 9px; color: #718096; margin-top: 2px; }

        /* === FOOTER === */
        .page-footer { position: absolute; bottom: 10mm; left: 20mm; right: 20mm; border-top: 1px solid #e2e8f0; padding-top: 8px; display: flex; justify-content: space-between; font-size: 8px; color: #a0aec0; }

        /* === RESPONSIVE SCREEN VIEW === */
        @media screen and (max-width: 768px) {
            body { padding-bottom: 70px; }
            .print-btn-area { position: fixed; bottom: 0; left: 0; right: 0; z-index: 999; margin: 0; padding: 12px; box-shadow: 0 -4px 15px rgba(0,0,0,0.1); }
            .btn { flex: 1; padding: 12px; font-size: 13px; }
            .page { padding: 20px 15px 40px; min-height: auto; }
            .kop-surat { flex-direction: column; text-align: center; gap: 10px; }
            .kop-placeholder { display: none; }
            .kop-text h1 { font-size: 16px; }
            .kop-text h2 { font-size: 12px; }
            .signature-area { margin-top: 30px; gap: 10px; justify-content: space-around; }
            .sig-block { width: auto; max-width: 48%; }
            .sig-block .sig-name { min-width: 120px; }
            .table-info th, .table-info td, .table-data th, .table-data td { font-size: 9px; padding: 6px; }
            .page-footer { left: 15px; right: 15px; position: relative; bottom: auto; margin-top: 20px; }
        }

        @media print {
            @page { size: A4; margin: 0; }
            body { padding: 0; margin: 0; background: #fff; }
            .print-btn-area { display: none !important; }
            .page { padding: 15mm 20mm; margin: 0; box-shadow: none; width: 100%; box-sizing: border-box; }
            tfoot .page-footer-space { height: 40px; }
            .page-footer { position: fixed; bottom: 10mm; left: 20mm; right: 20mm; border-top: 1px solid #e2e8f0; padding-top: 8px; display: flex; justify-content: space-between; font-size: 8px; color: #a0aec0; }
            .table-data tr:nth-child(even) td { background: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .table-data th { background: #1a365d !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .table-info th { background: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="print-btn-area">
    <button onclick="window.print()" class="btn btn-primary">
        <i class="fas fa-print"></i> Cetak Rekam Medis
    </button>
    <button onclick="window.close()" class="btn btn-secondary">
        <i class="fas fa-times"></i> Tutup
    </button>
</div>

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

            <div class="nomor-surat">
                <span>No. RM: <?= $rm['no_rm'] ?></span>
            </div>

            <div class="report-title">
                <h3>REKAM MEDIS PASIEN</h3>
            </div>
        </td></tr></thead>
        <tbody><tr><td>
            <h4>Data Pasien</h4>
            <table class="table-info">
                <tr><th>NIK</th><td><?= $rm['nik'] ?></td></tr>
                <tr><th>Nama Pasien</th><td><?= htmlspecialchars($rm['nama_pasien']) ?></td></tr>
                <tr><th>Jenis Kelamin</th><td><?= $rm['jenis_kelamin'] ?></td></tr>
                <tr><th>Umur</th><td><?= $age ?> tahun</td></tr>
                <tr><th>Golongan Darah</th><td><?= $rm['golongan_darah'] ?? 'Tidak Diketahui' ?></td></tr>
                <?php if (!empty($rm['tinggi_badan']) || !empty($rm['berat_badan'])): ?>
                <tr><th>Fisik</th><td>Tinggi: <?= $rm['tinggi_badan'] ? $rm['tinggi_badan'].' cm' : '-' ?> / Berat: <?= $rm['berat_badan'] ? $rm['berat_badan'].' kg' : '-' ?></td></tr>
                <?php endif; ?>
                <?php if (!empty($rm['riwayat_alergi'])): ?>
                <tr><th>Riwayat Alergi</th><td style="color: #e53e3e; font-weight: bold;"><?= htmlspecialchars($rm['riwayat_alergi']) ?></td></tr>
                <?php endif; ?>
                <tr><th>Alamat</th><td><?= htmlspecialchars($rm['alamat']) ?></td></tr>
                <tr><th>No. Telepon</th><td><?= htmlspecialchars($rm['telp_pasien']) ?></td></tr>
            </table>

            <h4>Data Pemeriksaan</h4>
            <table class="table-info">
                <tr><th>Tanggal Periksa</th><td><?= date('d F Y', strtotime($rm['tanggal_pemeriksaan'])) ?></td></tr>
                <tr><th>Dokter Pemeriksa</th><td><?= htmlspecialchars($rm['nama_dokter']) ?> (<?= $rm['spesialisasi'] ?>)</td></tr>
                <tr><th>Keluhan</th><td><?= nl2br(htmlspecialchars($rm['keluhan'])) ?></td></tr>
                <tr><th>Diagnosa</th><td><?= nl2br(htmlspecialchars($rm['diagnosa'])) ?></td></tr>
                <tr><th>Tindakan</th><td><?= nl2br(htmlspecialchars($rm['tindakan'])) ?></td></tr>
                <tr><th>Keterangan</th><td><?= nl2br(htmlspecialchars($rm['keterangan'] ?: '-')) ?></td></tr>
            </table>

            <?php if ($resepList->num_rows > 0): ?>
            <h4>Resep Obat</h4>
            <table class="table-data">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">No</th>
                        <th>Nama Obat</th>
                        <th>Dosis</th>
                        <th>Aturan Pakai</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $n = 1; while ($resep = $resepList->fetch_assoc()): ?>
                    <tr>
                        <td style="text-align: center;"><?= $n++ ?></td>
                        <td><strong><?= htmlspecialchars($resep['nama_obat']) ?></strong></td>
                        <td><?= htmlspecialchars($resep['dosis']) ?></td>
                        <td><?= htmlspecialchars($resep['aturan_pakai']) ?></td>
                        <td><?= htmlspecialchars($resep['keterangan'] ?: '-') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <div class="signature-area">
                <div class="sig-block">
                    <div class="sig-title">Pasien,</div>
                    <div class="sig-name"><?= htmlspecialchars($rm['nama_pasien']) ?></div>
                    <div class="sig-nip">NIK. <?= $rm['nik'] ?></div>
                </div>
                <div class="sig-block">
                    <div class="sig-title">Makale, <?= date('d F Y') ?></div>
                    <div class="sig-title">Dokter Pemeriksa,</div>
                    <div class="sig-name"><?= htmlspecialchars($rm['nama_dokter']) ?></div>
                    <div class="sig-nip">Spesialis <?= $rm['spesialisasi'] ?></div>
                </div>
            </div>
        </td></tr></tbody>
        <tfoot><tr><td><div class="page-footer-space"></div></td></tr></tfoot>
    </table>

    <div class="page-footer" style="justify-content: center;">
        <span>Dokumen RM cetak ini sah dan diterbitkan oleh SIMRS Sinar Kasih</span>
    </div>
</div>

</body>
</html>
