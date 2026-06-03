<?php
$pageTitle = 'Rekam Medis';
$pageSubtitle = 'Kelola data rekam medis pasien';
require_once '../includes/header.php';
checkRole(['admin']);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $no_rm = generateNoRM($conn);
        $id_pasien = intval($_POST['id_pasien']);
        $id_dokter = intval($_POST['id_dokter']);
        $tanggal = sanitize($conn, $_POST['tanggal_pemeriksaan']);
        $keluhan = sanitize($conn, $_POST['keluhan']);
        $diagnosa = sanitize($conn, $_POST['diagnosa']);
        $tindakan = sanitize($conn, $_POST['tindakan']);
        $keterangan = sanitize($conn, $_POST['keterangan']);
        
        // Validasi diagnosa wajib isi
        if (empty(trim($diagnosa))) {
            setFlash('danger', 'Diagnosa wajib diisi dan tidak boleh kosong.');
            redirect('rekam_medis');
        }
        
        $stmt = $conn->prepare("INSERT INTO rekam_medis (no_rm, id_pasien, id_dokter, tanggal_pemeriksaan, keluhan, diagnosa, tindakan, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siisssss", $no_rm, $id_pasien, $id_dokter, $tanggal, $keluhan, $diagnosa, $tindakan, $keterangan);
        
        if ($stmt->execute()) {
            setFlash('success', 'Rekam medis berhasil ditambahkan dengan No. ' . $no_rm);
        } else {
            setFlash('danger', 'Gagal menambah rekam medis.');
        }
        redirect('rekam_medis');
    }
    
    // Edit action removed - rekam medis tidak dapat diedit
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        
        // Cek apakah RM terkait resep
        $cekResep = $conn->prepare("SELECT COUNT(*) as total FROM resep WHERE id_rekam_medis = ?");
        $cekResep->bind_param("i", $id);
        $cekResep->execute();
        $resepCount = $cekResep->get_result()->fetch_assoc()['total'];
        
        if ($resepCount > 0) {
            setFlash('danger', 'Rekam medis tidak dapat dihapus karena memiliki ' . $resepCount . ' data resep obat terkait.');
            redirect('rekam_medis');
        }
        
        $stmt = $conn->prepare("DELETE FROM rekam_medis WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Rekam medis berhasil dihapus.');
        } else {
            setFlash('danger', 'Gagal menghapus data.');
        }
        redirect('rekam_medis');
    }
}

// Get data
$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'tgl_desc';

$whereClause = "WHERE 1=1";
if ($q) {
    $whereClause .= " AND (rm.no_rm LIKE '%$q%' OR p.nama LIKE '%$q%' OR d.nama LIKE '%$q%' OR rm.diagnosa LIKE '%$q%')";
}

$orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
if ($sort === 'tgl_desc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan DESC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY rm.tanggal_pemeriksaan ASC";
elseif ($sort === 'nama_asc') $orderClause = "ORDER BY p.nama ASC";
elseif ($sort === 'nama_desc') $orderClause = "ORDER BY p.nama DESC";

$rmResult = $conn->query("SELECT rm.*, p.nama as nama_pasien, p.nik, d.nama as nama_dokter 
    FROM rekam_medis rm 
    JOIN pasien p ON rm.id_pasien = p.id 
    JOIN dokter d ON rm.id_dokter = d.id 
    $whereClause $orderClause");
$rmList = [];
while ($r = $rmResult->fetch_assoc()) $rmList[] = $r;

// Pre-count resep per RM for delete button
$resepCounts = [];
$rcResult = $conn->query("SELECT id_rekam_medis, COUNT(*) as total FROM resep GROUP BY id_rekam_medis");
while ($r = $rcResult->fetch_assoc()) $resepCounts[$r['id_rekam_medis']] = $r['total'];

$pasienOptions = $conn->query("SELECT id, nama, nik FROM pasien ORDER BY nama");
$dokterOptions = $conn->query("SELECT id, nama, spesialisasi FROM dokter WHERE status='aktif' ORDER BY nama");

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-notes-medical" style="color: var(--primary)"></i> Daftar Rekam Medis</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari rekam medis..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <select name="sort" class="form-control" onchange="this.form.submit()" style="width: auto;">
                    <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="tgl_asc" <?= $sort === 'tgl_asc' ? 'selected' : '' ?>>Terlama</option>
                    <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                    <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                </select>
                <noscript><button type="submit" class="btn btn-secondary btn-sm">Filter</button></noscript>
            </form>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalAdd').classList.add('active')"><i class="fas fa-plus"></i> Tambah RM</button>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($rmList) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="rmTable">
                <thead><tr><th>No. RM</th><th>Pasien</th><th>Dokter</th><th>Tanggal</th><th>Diagnosa</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($rmList as $row): ?>
                    <?php $hasResep = isset($resepCounts[$row['id']]) && $resepCounts[$row['id']] > 0; ?>
                    <tr>
                        <td><span class="badge badge-info"><?= $row['no_rm'] ?></span></td>
                        <td><strong><?= htmlspecialchars($row['nama_pasien']) ?></strong><br><small class="text-muted"><?= $row['nik'] ?></small></td>
                        <td><?= htmlspecialchars($row['nama_dokter']) ?></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?></td>
                        <td><?= htmlspecialchars(substr($row['diagnosa'], 0, 40)) ?>...</td>
                        <td>
                            <div class="btn-group">
                                <a href="<?= $row['no_rm'] ?>" class="btn btn-sm btn-secondary" target="_blank"><i class="fas fa-print"></i></a>
                                <?php if (!$hasResep): ?>
                                <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= $row['no_rm'] ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm btn-disabled" disabled title="Memiliki data resep"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php foreach($rmList as $row): ?>
            <?php $hasResep = isset($resepCounts[$row['id']]) && $resepCounts[$row['id']] > 0; ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $row['no_rm'] ?></span>
                        <strong style="margin-left: 8px; font-size: 1rem;"><?= htmlspecialchars($row['nama_pasien']) ?></strong>
                        <div style="font-size:0.8rem; margin-top:4px;" class="text-muted">NIK: <?= $row['nik'] ?></div>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span style="font-size:0.85rem; color: var(--text-secondary);">
                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($row['tanggal_pemeriksaan'])) ?>
                        </span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">Dokter</span><span class="m-card-value"><?= htmlspecialchars($row['nama_dokter']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Diagnosa</span><span class="m-card-value"><?= htmlspecialchars($row['diagnosa']) ?></span></div>
                    <div class="m-card-actions" style="margin-top: 12px; display:flex; gap:8px;">
                        <a href="<?= $row['no_rm'] ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="fas fa-print"></i> Cetak</a>
                        <?php if (!$hasResep): ?>
                        <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= $row['no_rm'] ?>')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Hapus</button>
                        </form>
                        <?php else: ?>
                        <button class="btn btn-danger btn-sm btn-disabled" disabled><i class="fas fa-trash"></i> Hapus</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-notes-medical"></i>
            <h3>Belum ada data rekam medis</h3>
            <p>Klik tombol "Tambah RM" untuk menambah rekam medis baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal" style="max-width: 640px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Rekam Medis</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Pasien</label>
                        <select name="id_pasien" id="add_id_pasien" class="form-control select2" style="width: 100%;" required>
                            <option value="">Pilih Pasien</option>
                            <?php $pasienOptions->data_seek(0); while ($p = $pasienOptions->fetch_assoc()): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?> (<?= $p['nik'] ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Dokter</label>
                        <select name="id_dokter" class="form-control" required>
                            <option value="">Pilih Dokter</option>
                            <?php $dokterOptions->data_seek(0); while ($d = $dokterOptions->fetch_assoc()): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nama']) ?> - <?= $d['spesialisasi'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tanggal Pemeriksaan</label>
                    <input type="date" name="tanggal_pemeriksaan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Keluhan</label>
                    <textarea name="keluhan" class="form-control" placeholder="Keluhan pasien" required></textarea>
                </div>
                <div class="form-group">
                    <label>Diagnosa <span style="color:var(--danger)">* (wajib diisi)</span></label>
                    <textarea name="diagnosa" class="form-control" placeholder="Hasil diagnosa - WAJIB DIISI" required></textarea>
                </div>
                <div class="form-group">
                    <label>Tindakan</label>
                    <textarea name="tindakan" class="form-control" placeholder="Tindakan yang dilakukan" required></textarea>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" class="form-control" placeholder="Keterangan tambahan (opsional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="this.closest('.modal-overlay').classList.remove('active')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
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
enhancedTableSearch('searchRM', 'rmTable');

$(document).ready(function() {
    $('#add_id_pasien').select2({
        dropdownParent: $('#modalAdd'),
        width: '100%'
    });
    
    // Fix select2 search focus in modal
    $.fn.modal.Constructor && $.fn.modal.Constructor.prototype.enforceFocus && ($.fn.modal.Constructor.prototype.enforceFocus = function() {});
});
</script>

<?php require_once '../includes/footer.php'; ?>
