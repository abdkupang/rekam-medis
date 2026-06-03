<?php
$pageTitle = 'Resep Obat';
$pageSubtitle = 'Kelola resep obat pasien Anda';
require_once '../includes/header.php';
checkRole(['dokter']);

$dokterId = getUserRefId();

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $id_rm = intval($_POST['id_rekam_medis']);
        // Verify this RM belongs to this doctor
        $check = $conn->prepare("SELECT id FROM rekam_medis WHERE id=? AND id_dokter=?");
        $check->bind_param("ii", $id_rm, $dokterId);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            setFlash('danger', 'Akses ditolak.');
            redirect('resep');
        }
        
        $id_obat = intval($_POST['id_obat']);
        $dosis = sanitize($conn, $_POST['dosis']);
        $jumlah = intval($_POST['jumlah'] ?? 1);
        $aturan = sanitize($conn, $_POST['aturan_pakai']);
        $keterangan = sanitize($conn, $_POST['keterangan']);
        
        // Get obat data
        $obatStmt = $conn->prepare("SELECT nama_obat, stok FROM obat WHERE id = ?");
        $obatStmt->bind_param("i", $id_obat);
        $obatStmt->execute();
        $obatData = $obatStmt->get_result()->fetch_assoc();

        if (!$obatData) {
            setFlash('danger', 'Obat tidak ditemukan.');
            redirect('resep');
        }

        if ($obatData['stok'] < $jumlah) {
            setFlash('danger', 'Stok obat "' . $obatData['nama_obat'] . '" tidak mencukupi. Sisa stok: ' . $obatData['stok']);
            redirect('resep');
        }

        $nama_obat = $obatData['nama_obat'];
        
        $stmt = $conn->prepare("INSERT INTO resep (id_rekam_medis, id_obat, nama_obat, dosis, jumlah, aturan_pakai, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iississ", $id_rm, $id_obat, $nama_obat, $dosis, $jumlah, $aturan, $keterangan);
        
        if ($stmt->execute()) {
            $updateStok = $conn->prepare("UPDATE obat SET stok = stok - ? WHERE id = ?");
            $updateStok->bind_param("ii", $jumlah, $id_obat);
            $updateStok->execute();
            setFlash('success', 'Resep obat berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah resep.');
        }
        redirect('resep');
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        
        // Cek apakah resep sudah diklaim
        $cekKlaim = $conn->prepare("SELECT status FROM resep WHERE id = ?");
        $cekKlaim->bind_param("i", $id);
        $cekKlaim->execute();
        $resepData = $cekKlaim->get_result()->fetch_assoc();
        
        if ($resepData && $resepData['status'] === 'diklaim') {
            setFlash('danger', 'Resep yang sudah diklaim tidak dapat diedit.');
            redirect('resep');
        }
        
        $id_rm = intval($_POST['id_rekam_medis']);
        $id_obat = intval($_POST['id_obat']);
        $dosis = sanitize($conn, $_POST['dosis']);
        $jumlah = intval($_POST['jumlah'] ?? 1);
        $aturan = sanitize($conn, $_POST['aturan_pakai']);
        $keterangan = sanitize($conn, $_POST['keterangan']);
        
        $obatStmt = $conn->prepare("SELECT nama_obat FROM obat WHERE id = ?");
        $obatStmt->bind_param("i", $id_obat);
        $obatStmt->execute();
        $obatData = $obatStmt->get_result()->fetch_assoc();
        $nama_obat = $obatData ? $obatData['nama_obat'] : '';
        
        $stmt = $conn->prepare("UPDATE resep SET id_rekam_medis=?, id_obat=?, nama_obat=?, dosis=?, jumlah=?, aturan_pakai=?, keterangan=? WHERE id=?");
        $stmt->bind_param("iississi", $id_rm, $id_obat, $nama_obat, $dosis, $jumlah, $aturan, $keterangan, $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Resep obat berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui resep.');
        }
        redirect('resep');
    }
    
    // Klaim resep - only by the doctor who created the RM
    if ($action === 'klaim') {
        $id = intval($_POST['id']);
        
        // Verify this resep belongs to doctor's RM
        $cekOwner = $conn->prepare("SELECT r.id FROM resep r JOIN rekam_medis rm ON r.id_rekam_medis = rm.id WHERE r.id = ? AND rm.id_dokter = ?");
        $cekOwner->bind_param("ii", $id, $dokterId);
        $cekOwner->execute();
        if ($cekOwner->get_result()->num_rows === 0) {
            setFlash('danger', 'Anda tidak memiliki akses untuk mengklaim resep ini.');
            redirect('resep');
        }
        
        $stmt = $conn->prepare("UPDATE resep SET status='diklaim', diklaim_oleh=? WHERE id=? AND status='aktif'");
        $stmt->bind_param("ii", $dokterId, $id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            setFlash('success', 'Resep berhasil diklaim.');
        } else {
            setFlash('danger', 'Resep sudah diklaim sebelumnya.');
        }
        redirect('resep');
    }
    
    // Klaim semua resep dalam satu RM
    if ($action === 'klaim_semua') {
        $id_rm = intval($_POST['id_rekam_medis']);
        
        $cekOwner = $conn->prepare("SELECT id FROM rekam_medis WHERE id = ? AND id_dokter = ?");
        $cekOwner->bind_param("ii", $id_rm, $dokterId);
        $cekOwner->execute();
        if ($cekOwner->get_result()->num_rows === 0) {
            setFlash('danger', 'Akses ditolak.');
            redirect('resep');
        }
        
        $stmt = $conn->prepare("UPDATE resep SET status='diklaim', diklaim_oleh=? WHERE id_rekam_medis=? AND status='aktif'");
        $stmt->bind_param("ii", $dokterId, $id_rm);
        
        if ($stmt->execute()) {
            setFlash('success', $stmt->affected_rows . ' resep berhasil diklaim.');
        } else {
            setFlash('danger', 'Gagal mengklaim resep.');
        }
        redirect('resep');
    }
}

// Get resep for this doctor only
$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'tgl_desc';

$whereClause = "WHERE rm.id_dokter = $dokterId";
if ($q) {
    $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR p.nama LIKE '%$q%' OR r.nama_obat LIKE '%$q%')";
}

$orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC, r.created_at ASC";
if ($sort === 'tgl_desc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC, r.created_at ASC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC, r.created_at ASC";
elseif ($sort === 'nama_asc') $orderClause = "ORDER BY p.nama ASC, rm.tanggal_pemeriksaan DESC";
elseif ($sort === 'nama_desc') $orderClause = "ORDER BY p.nama DESC, rm.tanggal_pemeriksaan DESC";

$resepResult = $conn->query("SELECT r.*, rm.no_rm, rm.tanggal_pemeriksaan, p.nama as nama_pasien 
    FROM resep r 
    JOIN rekam_medis rm ON r.id_rekam_medis = rm.id 
    JOIN pasien p ON rm.id_pasien = p.id 
    $whereClause $orderClause");
$grouped = [];
while ($r = $resepResult->fetch_assoc()) {
    $rmId = $r['id_rekam_medis'];
    if (!isset($grouped[$rmId])) {
        $grouped[$rmId] = [
            'no_rm' => $r['no_rm'],
            'tanggal' => $r['tanggal_pemeriksaan'],
            'pasien' => $r['nama_pasien'],
            'id_rekam_medis' => $rmId,
            'items' => [],
            'has_unclaimed' => false
        ];
    }
    if ($r['status'] === 'aktif') $grouped[$rmId]['has_unclaimed'] = true;
    $grouped[$rmId]['items'][] = $r;
}

$rmOptions = $conn->query("SELECT rm.id, rm.no_rm, p.nama as nama_pasien 
    FROM rekam_medis rm 
    JOIN pasien p ON rm.id_pasien = p.id 
    WHERE rm.id_dokter = $dokterId
    ORDER BY rm.tanggal_pemeriksaan DESC");

// Get obat list for select
$obatList = $conn->query("SELECT id, nama_obat, jenis, stok, satuan FROM obat ORDER BY nama_obat ASC");
$obatArr = [];
while ($o = $obatList->fetch_assoc()) $obatArr[] = $o;

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-prescription-bottle-alt" style="color: var(--success)"></i> Resep Obat Pasien Saya</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari resep..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <select name="sort" class="form-control" onchange="this.form.submit()" style="width: auto;">
                    <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="tgl_asc" <?= $sort === 'tgl_asc' ? 'selected' : '' ?>>Terlama</option>
                    <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                    <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                </select>
                <noscript><button type="submit" class="btn btn-secondary btn-sm">Filter</button></noscript>
            </form>
            <button class="btn btn-primary btn-sm" onclick="openAddModal()"><i class="fas fa-plus"></i> Tambah Resep</button>
        </div>
    </div>
    <div class="card-body-np">

        <?php if (count($grouped) > 0): ?>
            <?php foreach ($grouped as $rmId => $group): ?>
            <div class="card rekam-medis-group" style="margin:16px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $group['no_rm'] ?></span>
                        <strong style="margin-left: 8px; font-size: 1rem;"><?= htmlspecialchars($group['pasien']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; flex-wrap:wrap; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($group['tanggal'])) ?>
                        </span>
                        <?php if ($group['has_unclaimed']): ?>
                        <form method="POST" style="display:inline" onclick="event.stopPropagation();">
                            <input type="hidden" name="action" value="klaim_semua">
                            <input type="hidden" name="id_rekam_medis" value="<?= $rmId ?>">
                            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check-double"></i> Klaim Semua</button>
                        </form>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-sm" onclick="event.stopPropagation(); openAddModalWithRm(<?= $rmId ?>)"><i class="fas fa-plus"></i> Tambah Obat</button>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr><th>Nama Obat</th><th>Dosis</th><th>Jumlah</th><th>Aturan Pakai</th><th>Status</th><th>Keterangan</th><th width="120">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group['items'] as $item): ?>
                                <?php $isDiklaim = $item['status'] === 'diklaim'; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['nama_obat']) ?></strong></td>
                                    <td><span class="badge badge-warning"><?= htmlspecialchars($item['dosis']) ?></span></td>
                                    <td><?= $item['jumlah'] ?></td>
                                    <td><?= htmlspecialchars($item['aturan_pakai']) ?></td>
                                    <td>
                                        <?php if ($isDiklaim): ?>
                                        <span class="badge badge-diklaim"><i class="fas fa-check-circle"></i> Diklaim</span>
                                        <?php else: ?>
                                        <span class="badge badge-warning">Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['keterangan'] ?: '-') ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <?php if (!$isDiklaim): ?>
                                            <button class="btn btn-warning btn-sm" onclick='editResep(<?= json_encode($item) ?>)'><i class="fas fa-edit"></i></button>
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="action" value="klaim">
                                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Klaim resep"><i class="fas fa-check"></i></button>
                                            </form>
                                            <?php else: ?>
                                            <button class="btn btn-warning btn-sm btn-disabled" disabled><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-success btn-sm btn-disabled" disabled><i class="fas fa-check"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mobile-card-list">
                        <?php foreach ($group['items'] as $item): ?>
                        <?php $isDiklaim = $item['status'] === 'diklaim'; ?>
                        <div class="m-card" style="margin-bottom: 8px;">
                            <div class="m-card-header">
                                <span class="m-card-title"><?= htmlspecialchars($item['nama_obat']) ?></span>
                                <?php if ($isDiklaim): ?>
                                <span class="badge badge-diklaim"><i class="fas fa-check-circle"></i> Diklaim</span>
                                <?php else: ?>
                                <span class="badge badge-warning">Aktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="m-card-row"><span class="m-card-label">Dosis</span><span class="m-card-value"><?= htmlspecialchars($item['dosis']) ?></span></div>
                            <div class="m-card-row"><span class="m-card-label">Jumlah</span><span class="m-card-value"><?= $item['jumlah'] ?></span></div>
                            <div class="m-card-row"><span class="m-card-label">Aturan</span><span class="m-card-value"><?= htmlspecialchars($item['aturan_pakai']) ?></span></div>
                            <?php if (!$isDiklaim): ?>
                            <div class="m-card-actions mt-2 pt-2 border-top">
                                <button class="btn btn-warning btn-sm" onclick='editResep(<?= json_encode($item) ?>)'><i class="fas fa-edit"></i> Edit</button>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="klaim">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Klaim</button>
                                </form>
                            </div>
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
                <p>Klik tombol "Tambah Resep" untuk menambah resep baru</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Resep Obat</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label>Rekam Medis</label>
                    <select name="id_rekam_medis" id="add_id_rm" class="form-control select2" style="width: 100%;" required>
                        <option value="">Pilih Rekam Medis</option>
                        <?php $rmOptions->data_seek(0); while ($rm = $rmOptions->fetch_assoc()): ?>
                        <option value="<?= $rm['id'] ?>"><?= $rm['no_rm'] ?> — <?= htmlspecialchars($rm['nama_pasien']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Obat</label>
                    <select name="id_obat" id="add_id_obat" class="form-control select2" style="width: 100%;" required onchange="updateStokInfo(this, 'add')">
                        <option value="">Pilih Obat</option>
                        <?php foreach ($obatArr as $ob): ?>
                        <option value="<?= $ob['id'] ?>" data-nama="<?= htmlspecialchars($ob['nama_obat']) ?>" data-stok="<?= $ob['stok'] ?>" <?= $ob['stok'] <= 0 ? 'disabled' : '' ?>>
                            <?= htmlspecialchars($ob['nama_obat']) ?> (<?= $ob['jenis'] ?>) — Stok: <?= $ob['stok'] ?> <?= $ob['satuan'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small id="addStokInfo" style="display: block; margin-top: 6px; font-weight: 500; font-size: 0.85rem; color: var(--text-muted);"></small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Dosis</label>
                        <input type="text" name="dosis" class="form-control" placeholder="Contoh: 500mg" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" name="jumlah" class="form-control" value="1" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Aturan Pakai</label>
                    <input type="text" name="aturan_pakai" class="form-control" placeholder="Contoh: 3x1 sehari" required>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" class="form-control" placeholder="Keterangan tambahan"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="this.closest('.modal-overlay').classList.remove('active')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color: var(--warning)"></i> Edit Resep Obat</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Rekam Medis</label>
                    <select name="id_rekam_medis" id="edit_id_rm" class="form-control select2" style="width: 100%;" required>
                        <option value="">Pilih Rekam Medis</option>
                        <?php $rmOptions->data_seek(0); while ($rm = $rmOptions->fetch_assoc()): ?>
                        <option value="<?= $rm['id'] ?>"><?= $rm['no_rm'] ?> — <?= htmlspecialchars($rm['nama_pasien']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Obat</label>
                    <select name="id_obat" id="edit_id_obat" class="form-control select2" style="width: 100%;" required onchange="updateStokInfo(this, 'edit')">
                        <option value="">Pilih Obat</option>
                        <?php foreach ($obatArr as $ob): ?>
                        <option value="<?= $ob['id'] ?>"><?= htmlspecialchars($ob['nama_obat']) ?> (<?= $ob['jenis'] ?>) — Stok: <?= $ob['stok'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small id="editStokInfo" style="display: block; margin-top: 6px; font-weight: 500; font-size: 0.85rem; color: var(--text-muted);"></small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Dosis</label>
                        <input type="text" name="dosis" id="edit_dosis" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" name="jumlah" id="edit_jumlah" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Aturan Pakai</label>
                    <input type="text" name="aturan_pakai" id="edit_aturan" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" id="edit_keterangan" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="this.closest('.modal-overlay').classList.remove('active')">Batal</button>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Perbarui</button>
            </div>
        </form>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
/* Restyle Select2 Container for Theme */
.select2-container .select2-selection--single {
    height: 42px !important;
    border: 1px solid var(--border) !important;
    border-radius: var(--radius) !important;
    background-color: var(--bg-input) !important;
    display: flex;
    align-items: center;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: var(--text-primary) !important;
    padding-left: 16px !important;
    padding-right: 32px !important;
    width: 100%;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px !important;
    right: 8px !important;
}

/* Disabled State */
.select2-container--default.select2-container--disabled .select2-selection--single {
    background-color: var(--bg-card) !important;
    opacity: 0.8;
}
.select2-container--default.select2-container--disabled .select2-selection--single .select2-selection__rendered {
    color: var(--text-muted) !important;
    padding-right: 16px !important;
}
.select2-container--default.select2-container--disabled .select2-selection__arrow {
    display: none !important;
}

/* Dropdown Menu */
.select2-dropdown {
    border: 1px solid var(--border) !important;
    background-color: var(--bg-card) !important;
    border-radius: var(--radius) !important;
    box-shadow: 0 4px 14px rgba(0,0,0,0.3) !important;
    z-index: 9999 !important;
}
.select2-container--default .select2-results__option {
    color: var(--text-primary) !important;
    padding: 10px 16px;
}
.select2-container--default .select2-results__option--selected {
    background-color: rgba(14, 165, 233, 0.15) !important;
    color: var(--primary-light) !important;
}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
    background-color: var(--primary) !important;
    color: #fff !important;
}

/* Search Box inside Dropdown */
.select2-search--dropdown {
    padding: 12px 16px !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
    border: 1px solid var(--border) !important;
    border-radius: 6px !important;
    padding: 10px 14px !important;
    background-color: var(--bg-input) !important;
    color: var(--text-primary) !important;
    height: 40px !important;
    font-size: 14px;
    outline: none !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15) !important;
}
</style>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
enhancedGroupSearch('searchResep');

$(document).ready(function() {
    $('.select2').select2({
        width: '100%',
        dropdownParent: $('#modalAdd') // Will be updated dynamically or set default
    });
    
    // Fix select2 search focus in modal
    $.fn.modal.Constructor && $.fn.modal.Constructor.prototype.enforceFocus && ($.fn.modal.Constructor.prototype.enforceFocus = function() {});
});

function openAddModal() {
    let rmSelect = $('#add_id_rm');
    rmSelect.val('').trigger('change');
    rmSelect.prop('disabled', false);
    
    $('#add_id_obat').select2({ dropdownParent: $('#modalAdd'), width: '100%' });
    rmSelect.select2({ dropdownParent: $('#modalAdd'), width: '100%' });
    
    // Make sure we submit id_rekam_medis even if disabled (by removing hidden input and ensuring real name is there)
    $('#hidden_add_id_rm').remove();
    document.getElementById('add_id_rm').setAttribute('name', 'id_rekam_medis');
    
    $('#addStokInfo').text('');
    document.getElementById('modalAdd').classList.add('active');
}

function openAddModalWithRm(rmId) {
    let rmSelect = $('#add_id_rm');
    rmSelect.val(rmId).trigger('change');
    rmSelect.prop('disabled', true);
    
    $('#add_id_obat').select2({ dropdownParent: $('#modalAdd'), width: '100%' });
    rmSelect.select2({ dropdownParent: $('#modalAdd'), width: '100%' });
    
    // Add hidden input because disabled select doesn't submit
    if ($('#hidden_add_id_rm').length === 0) {
        $('<input>').attr({
            type: 'hidden',
            id: 'hidden_add_id_rm',
            name: 'id_rekam_medis',
            value: rmId
        }).insertAfter(rmSelect);
    } else {
        $('#hidden_add_id_rm').val(rmId);
    }
    document.getElementById('add_id_rm').removeAttribute('name');

    $('#addStokInfo').text('');
    document.getElementById('modalAdd').classList.add('active');
}

function editResep(data) {
    let rmSelect = $('#edit_id_rm');
    let obatSelect = $('#edit_id_obat');
    
    rmSelect.select2({ dropdownParent: $('#modalEdit'), width: '100%' });
    obatSelect.select2({ dropdownParent: $('#modalEdit'), width: '100%' });
    
    document.getElementById('edit_id').value = data.id;
    rmSelect.val(data.id_rekam_medis).trigger('change');
    obatSelect.val(data.id_obat || '').trigger('change');
    document.getElementById('edit_dosis').value = data.dosis;
    document.getElementById('edit_jumlah').value = data.jumlah || 1;
    document.getElementById('edit_aturan').value = data.aturan_pakai;
    document.getElementById('edit_keterangan').value = data.keterangan || '';
    
    $('#editStokInfo').text('');
    if (data.id_obat) {
        let obatDom = document.getElementById('edit_id_obat');
        if (obatDom.options[obatDom.selectedIndex]) {
            updateStokInfo(obatDom, 'edit');
        }
    }
    
    document.getElementById('modalEdit').classList.add('active');
}

function extractDosis(namaObat) {
    const match = namaObat.match(/(\d+(?:,\d+)?(?:\.\d+)?\s*(?:mg|g|ml|mcg|iu|%))/i);
    return match ? match[1] : '';
}

function updateStokInfo(select, mode) {
    const opt = select.options[select.selectedIndex];
    const info = document.getElementById(mode + 'StokInfo');
    if (opt && opt.dataset.stok !== undefined) {
        const stok = parseInt(opt.dataset.stok);
        info.textContent = stok > 0 ? 'Stok tersedia: ' + stok : 'STOK HABIS!';
        info.style.color = stok > 0 ? 'var(--success)' : 'var(--danger)';
        
        // Extract dosage
        const nama = opt.dataset.nama || '';
        const dosis = extractDosis(nama);
        if (dosis) {
            const dosisInput = mode === 'add' ? document.querySelector('#modalAdd input[name="dosis"]') : document.getElementById('edit_dosis');
            if (dosisInput) {
                dosisInput.value = dosis;
            }
        }
    } else {
        if (info) info.textContent = '';
    }
}

// Bind Select2 change event to trigger updateStokInfo
$('#add_id_obat').on('select2:select', function (e) {
    updateStokInfo(this, 'add');
});
$('#edit_id_obat').on('select2:select', function (e) {
    // optional
});
</script>

<?php require_once '../includes/footer.php'; ?>
