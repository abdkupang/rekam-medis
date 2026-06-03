<?php
$pageTitle = 'Data Obat';
$pageSubtitle = 'Kelola data dan stok obat rumah sakit';
require_once '../includes/header.php';
checkRole(['admin']);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $nama_obat = sanitize($conn, $_POST['nama_obat']);
        $jenis = sanitize($conn, $_POST['jenis']);
        $satuan = sanitize($conn, $_POST['satuan']);
        $stok = intval($_POST['stok']);
        $harga = floatval($_POST['harga']);
        
        $stmt = $conn->prepare("INSERT INTO obat (nama_obat, jenis, satuan, stok, harga) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssid", $nama_obat, $jenis, $satuan, $stok, $harga);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data obat berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah data obat.');
        }
        redirect('obat');
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $nama_obat = sanitize($conn, $_POST['nama_obat']);
        $jenis = sanitize($conn, $_POST['jenis']);
        $satuan = sanitize($conn, $_POST['satuan']);
        $stok = intval($_POST['stok']);
        $harga = floatval($_POST['harga']);
        
        $stmt = $conn->prepare("UPDATE obat SET nama_obat=?, jenis=?, satuan=?, stok=?, harga=? WHERE id=?");
        $stmt->bind_param("sssidi", $nama_obat, $jenis, $satuan, $stok, $harga, $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data obat berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui data obat.');
        }
        redirect('obat');
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        
        // Cek apakah obat dipakai di resep
        $cekResep = $conn->prepare("SELECT COUNT(*) as total FROM resep WHERE id_obat = ?");
        $cekResep->bind_param("i", $id);
        $cekResep->execute();
        $resepCount = $cekResep->get_result()->fetch_assoc()['total'];
        
        if ($resepCount > 0) {
            setFlash('danger', 'Obat tidak dapat dihapus karena tercatat dalam ' . $resepCount . ' data resep.');
            redirect('obat');
        }
        
        $stmt = $conn->prepare("DELETE FROM obat WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data obat berhasil dihapus.');
        } else {
            setFlash('danger', 'Gagal menghapus data obat.');
        }
        redirect('obat');
    }
}

$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'nama_asc';

$whereClause = "";
if ($q) {
    $whereClause = " WHERE nama_obat LIKE '%$q%' OR jenis LIKE '%$q%' ";
}

$orderClause = "ORDER BY nama_obat ASC";
if ($sort === 'nama_desc') $orderClause = "ORDER BY nama_obat DESC";
elseif ($sort === 'stok_asc') $orderClause = "ORDER BY stok ASC";
elseif ($sort === 'stok_desc') $orderClause = "ORDER BY stok DESC";
elseif ($sort === 'tgl_desc') $orderClause = "ORDER BY created_at DESC";

$obatResult = $conn->query("SELECT * FROM obat $whereClause $orderClause");
$obatList = [];
while ($r = $obatResult->fetch_assoc()) $obatList[] = $r;

// Pre-count resep per obat for delete button
$resepCounts = [];
$resepCountResult = $conn->query("SELECT id_obat, COUNT(*) as total FROM resep WHERE id_obat IS NOT NULL GROUP BY id_obat");
while ($r = $resepCountResult->fetch_assoc()) $resepCounts[$r['id_obat']] = $r['total'];

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-pills" style="color: var(--primary)"></i> Daftar Obat & Stok</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari obat..." value="<?= htmlspecialchars($q) ?>">
                </div>
                <select name="sort" class="form-control" onchange="this.form.submit()" style="width: auto;">
                    <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                    <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                    <option value="stok_asc" <?= $sort === 'stok_asc' ? 'selected' : '' ?>>Stok (Sedikit - Banyak)</option>
                    <option value="stok_desc" <?= $sort === 'stok_desc' ? 'selected' : '' ?>>Stok (Banyak - Sedikit)</option>
                    <option value="tgl_desc" <?= $sort === 'tgl_desc' ? 'selected' : '' ?>>Baru Ditambahkan</option>
                </select>
                <noscript><button type="submit" class="btn btn-secondary btn-sm">Filter</button></noscript>
            </form>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('modalAdd').classList.add('active')">
                <i class="fas fa-plus"></i> Tambah Obat
            </button>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($obatList) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="obatTable">
                <thead>
                    <tr>
                        <th>No</th><th>Nama Obat</th><th>Jenis</th><th>Stok</th><th>Satuan</th><th>Harga</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($obatList as $row): ?>
                    <?php 
                    $hasResep = isset($resepCounts[$row['id']]) && $resepCounts[$row['id']] > 0; 
                    $stokClass = $row['stok'] < 10 ? 'badge-danger' : ($row['stok'] < 50 ? 'badge-warning' : 'badge-success');
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($row['nama_obat']) ?></strong></td>
                        <td><?= htmlspecialchars($row['jenis']) ?></td>
                        <td><span class="badge <?= $stokClass ?>"><?= $row['stok'] ?></span></td>
                        <td><?= htmlspecialchars($row['satuan']) ?></td>
                        <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-warning btn-sm" onclick='editObat(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i></button>
                                <?php if (!$hasResep): ?>
                                <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama_obat']) ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm btn-disabled" disabled title="Berelasi dengan data resep"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php foreach($obatList as $row): ?>
            <?php 
            $hasResep = isset($resepCounts[$row['id']]) && $resepCounts[$row['id']] > 0; 
            $stokClass = $row['stok'] < 10 ? 'badge-danger' : ($row['stok'] < 50 ? 'badge-warning' : 'badge-success');
            ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(14,165,233,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <strong style="font-size: 1rem;"><?= htmlspecialchars($row['nama_obat']) ?></strong>
                        <div style="font-size: 0.8rem; margin-top: 4px;" class="text-muted"><?= htmlspecialchars($row['jenis']) ?> &bull; Harga: Rp <?= number_format($row['harga'], 0, ',', '.') ?></div>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span class="badge <?= $stokClass ?>"><?= $row['stok'] ?> <?= htmlspecialchars($row['satuan']) ?></span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-actions" style="margin-top: 12px; display:flex; gap:8px;">
                        <button class="btn btn-warning btn-sm" onclick='editObat(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i> Edit</button>
                        <?php if (!$hasResep): ?>
                        <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama_obat']) ?>')">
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
            <i class="fas fa-pills"></i>
            <h3>Belum ada data obat</h3>
            <p>Klik tombol "Tambah Obat" untuk menambah data inventaris baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Obat</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Obat</label>
                    <input type="text" name="nama_obat" class="form-control" placeholder="Contoh: Paracetamol 500mg" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jenis Obat</label>
                        <select name="jenis" class="form-control" required>
                            <option value="">Pilih Jenis</option>
                            <option value="Tablet">Tablet</option>
                            <option value="Kapsul">Kapsul</option>
                            <option value="Sirup">Sirup</option>
                            <option value="Salep">Salep</option>
                            <option value="Injeksi">Injeksi</option>
                            <option value="Cairan">Cairan</option>
                            <option value="Inhaler">Inhaler</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <select name="satuan" class="form-control" required>
                            <option value="">Pilih Satuan</option>
                            <option value="Strip">Strip</option>
                            <option value="Botol">Botol</option>
                            <option value="Ampul">Ampul</option>
                            <option value="Tube">Tube</option>
                            <option value="Bungkus">Bungkus</option>
                            <option value="Pcs">Pcs</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok Awal</label>
                        <input type="number" name="stok" class="form-control" value="0" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control" value="0" min="0" required>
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
            <h3><i class="fas fa-edit" style="color: var(--warning)"></i> Edit Obat</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Obat</label>
                    <input type="text" name="nama_obat" id="edit_nama_obat" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jenis Obat</label>
                        <select name="jenis" id="edit_jenis" class="form-control" required>
                            <option value="Tablet">Tablet</option>
                            <option value="Kapsul">Kapsul</option>
                            <option value="Sirup">Sirup</option>
                            <option value="Salep">Salep</option>
                            <option value="Injeksi">Injeksi</option>
                            <option value="Cairan">Cairan</option>
                            <option value="Inhaler">Inhaler</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <select name="satuan" id="edit_satuan" class="form-control" required>
                            <option value="Strip">Strip</option>
                            <option value="Botol">Botol</option>
                            <option value="Ampul">Ampul</option>
                            <option value="Tube">Tube</option>
                            <option value="Bungkus">Bungkus</option>
                            <option value="Pcs">Pcs</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" id="edit_stok" class="form-control" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" name="harga" id="edit_harga" class="form-control" min="0" required>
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
enhancedTableSearch('searchObat', 'obatTable');

function editObat(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama_obat').value = data.nama_obat;
    document.getElementById('edit_jenis').value = data.jenis;
    document.getElementById('edit_satuan').value = data.satuan;
    document.getElementById('edit_stok').value = data.stok;
    document.getElementById('edit_harga').value = data.harga;
    
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
