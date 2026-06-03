<?php
$pageTitle = 'Data Dokter';
$pageSubtitle = 'Kelola data dokter rumah sakit';
require_once '../includes/header.php';
checkRole(['admin']);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $nip = sanitize($conn, $_POST['nip']);
        $nama = sanitize($conn, $_POST['nama']);
        $spesialisasi = sanitize($conn, $_POST['spesialisasi']);
        $email = sanitize($conn, $_POST['email']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        $jadwal_praktek = sanitize($conn, $_POST['jadwal_praktek']);
        $status = sanitize($conn, $_POST['status'] ?? 'aktif');
        
        // Validasi spesialisasi wajib
        if (empty(trim($spesialisasi))) {
            setFlash('danger', 'Spesialisasi wajib diisi.');
            redirect('dokter');
        }
        
        // Validasi duplikat NIP
        $cek = $conn->prepare("SELECT id FROM dokter WHERE nip = ?");
        $cek->bind_param("s", $nip);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIP sudah terdaftar di sistem.');
            redirect('dokter');
        }
        
        // Validasi duplikat nama
        $cek2 = $conn->prepare("SELECT id FROM dokter WHERE LOWER(nama) = LOWER(?)");
        $cek2->bind_param("s", $nama);
        $cek2->execute();
        if ($cek2->get_result()->num_rows > 0) {
            setFlash('danger', 'Nama dokter sudah terdaftar di sistem.');
            redirect('dokter');
        }
        
        $stmt = $conn->prepare("INSERT INTO dokter (nip, nama, spesialisasi, email, no_telepon, jadwal_praktek, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $nip, $nama, $spesialisasi, $email, $no_telepon, $jadwal_praktek, $status);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data dokter berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah data dokter.');
        }
        redirect('dokter');
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $nip = sanitize($conn, $_POST['nip']);
        $nama = sanitize($conn, $_POST['nama']);
        $spesialisasi = sanitize($conn, $_POST['spesialisasi']);
        $email = sanitize($conn, $_POST['email']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        $jadwal_praktek = sanitize($conn, $_POST['jadwal_praktek']);
        $status = sanitize($conn, $_POST['status'] ?? 'aktif');
        
        if (empty(trim($spesialisasi))) {
            setFlash('danger', 'Spesialisasi wajib diisi.');
            redirect('dokter');
        }
        
        $cek = $conn->prepare("SELECT id FROM dokter WHERE nip = ? AND id != ?");
        $cek->bind_param("si", $nip, $id);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIP sudah digunakan oleh dokter lain.');
            redirect('dokter');
        }
        
        $cek2 = $conn->prepare("SELECT id FROM dokter WHERE LOWER(nama) = LOWER(?) AND id != ?");
        $cek2->bind_param("si", $nama, $id);
        $cek2->execute();
        if ($cek2->get_result()->num_rows > 0) {
            setFlash('danger', 'Nama dokter sudah digunakan oleh dokter lain.');
            redirect('dokter');
        }
        
        $stmt = $conn->prepare("UPDATE dokter SET nip=?, nama=?, spesialisasi=?, email=?, no_telepon=?, jadwal_praktek=?, status=? WHERE id=?");
        $stmt->bind_param("sssssssi", $nip, $nama, $spesialisasi, $email, $no_telepon, $jadwal_praktek, $status, $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data dokter berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui data.');
        }
        redirect('dokter');
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        
        $cekStatus = $conn->prepare("SELECT status FROM dokter WHERE id = ?");
        $cekStatus->bind_param("i", $id);
        $cekStatus->execute();
        $dokterData = $cekStatus->get_result()->fetch_assoc();
        
        if ($dokterData && $dokterData['status'] === 'aktif') {
            setFlash('danger', 'Dokter yang masih aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.');
            redirect('dokter');
        }
        
        $stmt = $conn->prepare("DELETE FROM dokter WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data dokter berhasil dihapus.');
        } else {
            setFlash('danger', 'Gagal menghapus data. Dokter mungkin masih terkait dengan data lain.');
        }
        redirect('dokter');
    }
    
    if ($action === 'toggle_status') {
        $id = intval($_POST['id']);
        $status = sanitize($conn, $_POST['status']);
        $stmt = $conn->prepare("UPDATE dokter SET status=? WHERE id=?");
        $stmt->bind_param("si", $status, $id);
        if ($stmt->execute()) {
            setFlash('success', 'Status dokter berhasil diubah menjadi ' . $status . '.');
        } else {
            setFlash('danger', 'Gagal mengubah status.');
        }
        redirect('dokter');
    }
}

$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'nama_asc';

$whereClause = "";
if ($q) {
    $whereClause = " WHERE nama LIKE '%$q%' OR nip LIKE '%$q%' OR spesialisasi LIKE '%$q%' ";
}

$orderClause = "ORDER BY nama ASC";
if ($sort === 'nama_desc') $orderClause = "ORDER BY nama DESC";
elseif ($sort === 'tgl_desc') $orderClause = "ORDER BY created_at DESC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY created_at ASC";

$dokterResult = $conn->query("SELECT * FROM dokter $whereClause $orderClause");
$dokterList = [];
while ($r = $dokterResult->fetch_assoc()) $dokterList[] = $r;

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-user-md" style="color: var(--success)"></i> Daftar Dokter</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari dokter..." value="<?= htmlspecialchars($q) ?>">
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
                <i class="fas fa-plus"></i> Tambah Dokter
            </button>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($dokterList) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="dokterTable">
                <thead>
                    <tr>
                        <th>No</th><th>NIP</th><th>Nama</th><th>Spesialisasi</th><th>Email</th><th>No. Telp</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($dokterList as $row): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-info"><?= $row['nip'] ?></span></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($row['spesialisasi']) ?></span></td>
                        <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['no_telepon']) ?></td>
                        <td>
                            <label class="status-toggle" title="Klik untuk ubah status">
                                <input type="checkbox" <?= $row['status'] === 'aktif' ? 'checked' : '' ?> 
                                    onchange="toggleStatus('dokter', <?= $row['id'] ?>, '<?= $row['status'] ?>')">
                                <span class="toggle-slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-warning btn-sm" onclick='editDokter(<?= json_encode($row) ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($row['status'] === 'nonaktif'): ?>
                                <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama']) ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm btn-disabled" disabled title="Dokter aktif tidak dapat dihapus"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php foreach($dokterList as $row): ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(16,185,129,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <strong style="font-size: 1rem;"><?= htmlspecialchars($row['nama']) ?></strong>
                        <span class="badge badge-primary" style="margin-left: 6px;"><?= htmlspecialchars($row['spesialisasi']) ?></span>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span class="badge badge-<?= $row['status'] === 'aktif' ? 'aktif' : 'nonaktif' ?>"><?= ucfirst($row['status']) ?></span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted);"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">NIP</span><span class="m-card-value"><?= $row['nip'] ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Email</span><span class="m-card-value"><?= htmlspecialchars($row['email'] ?? '-') ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">No. Telp</span><span class="m-card-value"><?= htmlspecialchars($row['no_telepon']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Jadwal</span><span class="m-card-value"><?= htmlspecialchars($row['jadwal_praktek']) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">Status</span><span class="m-card-value">
                        <label class="status-toggle">
                            <input type="checkbox" <?= $row['status'] === 'aktif' ? 'checked' : '' ?> 
                                onchange="toggleStatus('dokter', <?= $row['id'] ?>, '<?= $row['status'] ?>')">
                            <span class="toggle-slider"></span>
                        </label>
                    </span></div>
                    <div class="m-card-actions" style="margin-top: 12px; display:flex; gap:8px;">
                        <button class="btn btn-warning btn-sm" onclick='editDokter(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i> Edit</button>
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
            <i class="fas fa-user-md"></i>
            <h3>Belum ada data dokter</h3>
            <p>Klik tombol "Tambah Dokter" untuk menambah data baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Dokter</h3>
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
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: dr. Andi Pratama" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Spesialisasi <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="spesialisasi" class="form-control" placeholder="Contoh: Umum, Anak, dll" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telepon" class="form-control" placeholder="No. telepon">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Jadwal Praktek</label>
                    <input type="text" name="jadwal_praktek" class="form-control" placeholder="Contoh: Senin-Jumat 08:00-14:00">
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
            <h3><i class="fas fa-edit" style="color: var(--warning)"></i> Edit Dokter</h3>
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
                <div class="form-row">
                    <div class="form-group">
                        <label>Spesialisasi <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="spesialisasi" id="edit_spesialisasi" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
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
                <div class="form-group">
                    <label>Jadwal Praktek</label>
                    <input type="text" name="jadwal_praktek" id="edit_jadwal_praktek" class="form-control">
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
enhancedTableSearch('searchDokter', 'dokterTable');

function editDokter(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nip').value = data.nip;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_spesialisasi').value = data.spesialisasi;
    document.getElementById('edit_email').value = data.email || '';
    document.getElementById('edit_no_telepon').value = data.no_telepon || '';
    document.getElementById('edit_status').value = data.status || 'aktif';
    document.getElementById('edit_jadwal_praktek').value = data.jadwal_praktek || '';
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
