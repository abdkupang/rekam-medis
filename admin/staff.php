<?php
$pageTitle = 'Data Staff';
$pageSubtitle = 'Kelola data staff rumah sakit';
require_once '../includes/header.php';
checkRole(['admin']);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $nip = sanitize($conn, $_POST['nip']);
        $nama = sanitize($conn, $_POST['nama']);
        $jabatan = sanitize($conn, $_POST['jabatan']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        $status = sanitize($conn, $_POST['status'] ?? 'aktif');
        
        // Validasi duplikat NIP
        $cek = $conn->prepare("SELECT id FROM staff WHERE nip = ?");
        $cek->bind_param("s", $nip);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIP sudah terdaftar di sistem. Silakan gunakan NIP lain.');
            redirect('staff');
        }
        
        // Validasi duplikat nama
        $cek2 = $conn->prepare("SELECT id FROM staff WHERE LOWER(nama) = LOWER(?)");
        $cek2->bind_param("s", $nama);
        $cek2->execute();
        if ($cek2->get_result()->num_rows > 0) {
            setFlash('danger', 'Nama staff sudah terdaftar di sistem.');
            redirect('staff');
        }
        
        $stmt = $conn->prepare("INSERT INTO staff (nip, nama, jabatan, no_telepon, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nip, $nama, $jabatan, $no_telepon, $status);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data staff berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah data staff.');
        }
        redirect('staff');
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $nip = sanitize($conn, $_POST['nip']);
        $nama = sanitize($conn, $_POST['nama']);
        $jabatan = sanitize($conn, $_POST['jabatan']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        $status = sanitize($conn, $_POST['status'] ?? 'aktif');
        
        // Validasi duplikat NIP (exclude self)
        $cek = $conn->prepare("SELECT id FROM staff WHERE nip = ? AND id != ?");
        $cek->bind_param("si", $nip, $id);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIP sudah digunakan oleh staff lain.');
            redirect('staff');
        }
        
        // Validasi duplikat nama (exclude self)
        $cek2 = $conn->prepare("SELECT id FROM staff WHERE LOWER(nama) = LOWER(?) AND id != ?");
        $cek2->bind_param("si", $nama, $id);
        $cek2->execute();
        if ($cek2->get_result()->num_rows > 0) {
            setFlash('danger', 'Nama staff sudah digunakan oleh staff lain.');
            redirect('staff');
        }
        
        $stmt = $conn->prepare("UPDATE staff SET nip=?, nama=?, jabatan=?, no_telepon=?, status=? WHERE id=?");
        $stmt->bind_param("sssssi", $nip, $nama, $jabatan, $no_telepon, $status, $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data staff berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui data.');
        }
        redirect('staff');
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        
        // Cek apakah staff aktif
        $cekStatus = $conn->prepare("SELECT status FROM staff WHERE id = ?");
        $cekStatus->bind_param("i", $id);
        $cekStatus->execute();
        $staffData = $cekStatus->get_result()->fetch_assoc();
        
        if ($staffData && $staffData['status'] === 'aktif') {
            setFlash('danger', 'Staff yang masih aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.');
            redirect('staff');
        }
        
        $stmt = $conn->prepare("DELETE FROM staff WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data staff berhasil dihapus.');
        } else {
            setFlash('danger', 'Gagal menghapus data.');
        }
        redirect('staff');
    }
    
    if ($action === 'toggle_status') {
        $id = intval($_POST['id']);
        $status = sanitize($conn, $_POST['status']);
        $stmt = $conn->prepare("UPDATE staff SET status=? WHERE id=?");
        $stmt->bind_param("si", $status, $id);
        if ($stmt->execute()) {
            setFlash('success', 'Status staff berhasil diubah menjadi ' . $status . '.');
        } else {
            setFlash('danger', 'Gagal mengubah status.');
        }
        redirect('staff');
    }
}

// Get all staff
$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'nama_asc';

$whereClause = "";
if ($q) {
    $whereClause = " WHERE nama LIKE '%$q%' OR nip LIKE '%$q%' OR jabatan LIKE '%$q%' ";
}

$orderClause = "ORDER BY nama ASC";
if ($sort === 'nama_desc') $orderClause = "ORDER BY nama DESC";
elseif ($sort === 'tgl_desc') $orderClause = "ORDER BY created_at DESC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY created_at ASC";

$staffResult = $conn->query("SELECT * FROM staff $whereClause $orderClause");
$staffList = [];
while ($r = $staffResult->fetch_assoc()) $staffList[] = $r;

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-id-badge" style="color: var(--accent)"></i> Daftar Staff</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari staff..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <select name="sort" class="form-control" onchange="this.form.submit()" style="width: auto;">
                    <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                    <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                    <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="tgl_asc" <?= $sort === 'tgl_asc' ? 'selected' : '' ?>>Terlama</option>
                </select>
                <noscript><button type="submit" class="btn btn-secondary btn-sm">Filter</button></noscript>
            </form>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalAdd').classList.add('active')">
                <i class="fas fa-plus"></i> Tambah Staff
            </button>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($staffList) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="staffTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIP</th>
                        <th>Nama</th>
                        <th>Jabatan</th>
                        <th>No. Telepon</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($staffList as $row): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-info"><?= $row['nip'] ?></span></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['jabatan']) ?></td>
                        <td><?= htmlspecialchars($row['no_telepon']) ?></td>
                        <td>
                            <label class="status-toggle" title="Klik untuk ubah status">
                                <input type="checkbox" <?= $row['status'] === 'aktif' ? 'checked' : '' ?> 
                                    onchange="toggleStatus('staff', <?= $row['id'] ?>, '<?= $row['status'] ?>')">
                                <span class="toggle-slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-warning btn-sm" onclick='editStaff(<?= json_encode($row) ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($row['status'] === 'nonaktif'): ?>
                                <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama']) ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm btn-disabled" disabled title="Staff aktif tidak dapat dihapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php foreach($staffList as $row): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(139,92,246,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $row['nip'] ?></span>
                        <strong style="margin-left: 8px; font-size: 1rem;"><?= htmlspecialchars($row['nama']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span class="badge badge-<?= $row['status'] === 'aktif' ? 'aktif' : 'nonaktif' ?>"><?= ucfirst($row['status']) ?></span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">Jabatan</span><span class="m-card-value"><?= htmlspecialchars($row['jabatan']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">No. Telp</span><span class="m-card-value"><?= htmlspecialchars($row['no_telepon']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Status</span><span class="m-card-value">
                        <label class="status-toggle">
                            <input type="checkbox" <?= $row['status'] === 'aktif' ? 'checked' : '' ?> 
                                onchange="toggleStatus('staff', <?= $row['id'] ?>, '<?= $row['status'] ?>')">
                            <span class="toggle-slider"></span>
                        </label>
                    </span></div>
                    <div class="m-card-actions" style="margin-top: 12px; display:flex; gap:8px;">
                        <button class="btn btn-warning btn-sm" onclick='editStaff(<?= json_encode($row) ?>)'>
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php if ($row['status'] === 'nonaktif'): ?>
                        <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama']) ?>')">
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
            <i class="fas fa-id-badge"></i>
            <h3>Belum ada data staff</h3>
            <p>Klik tombol "Tambah Staff" untuk menambah data baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Staff</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label>NIP</label>
                    <input type="text" name="nip" class="form-control" placeholder="Masukkan NIP" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Masukkan nama" required>
                </div>
                <div class="form-group">
                    <label>Jabatan</label>
                    <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Perawat, Administrasi" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telepon" class="form-control" placeholder="Masukkan no. telepon">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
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
            <h3><i class="fas fa-edit" style="color: var(--warning)"></i> Edit Staff</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>NIP</label>
                    <input type="text" name="nip" id="edit_nip" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Jabatan</label>
                    <input type="text" name="jabatan" id="edit_jabatan" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telepon" id="edit_no_telepon" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="this.closest('.modal-overlay').classList.remove('active')">Batal</button>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
enhancedTableSearch('searchStaff', 'staffTable');

function editStaff(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nip').value = data.nip;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_jabatan').value = data.jabatan;
    document.getElementById('edit_no_telepon').value = data.no_telepon || '';
    document.getElementById('edit_status').value = data.status || 'aktif';
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
