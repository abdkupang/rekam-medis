<?php
$pageTitle = 'Data Pasien';
$pageSubtitle = 'Kelola data pasien rumah sakit';
require_once '../includes/header.php';
checkRole(['admin']);

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $nik = sanitize($conn, $_POST['nik']);
        $nama = sanitize($conn, $_POST['nama']);
        $jenis_kelamin = sanitize($conn, $_POST['jenis_kelamin']);
        $tanggal_lahir = sanitize($conn, $_POST['tanggal_lahir']);
        $alamat = sanitize($conn, $_POST['alamat']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        
        // Validasi duplikat NIK
        $cek = $conn->prepare("SELECT id FROM pasien WHERE nik = ?");
        $cek->bind_param("s", $nik);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIK sudah terdaftar di sistem. Silakan gunakan NIK lain.');
            redirect('pasien');
        }
        
        // Validasi tanggal lahir
        $tgl = strtotime($tanggal_lahir);
        if (!$tgl || $tgl > time()) {
            setFlash('danger', 'Tanggal lahir tidak valid atau berada di masa depan.');
            redirect('pasien');
        }
        $umur = (time() - $tgl) / (365.25 * 24 * 3600);
        if ($umur > 150) {
            setFlash('danger', 'Tanggal lahir tidak valid (umur melebihi 150 tahun).');
            redirect('pasien');
        }
        
        $stmt = $conn->prepare("INSERT INTO pasien (nik, nama, jenis_kelamin, tanggal_lahir, alamat, no_telepon) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $nik, $nama, $jenis_kelamin, $tanggal_lahir, $alamat, $no_telepon);
        
        if ($stmt->execute()) {
            $pasienId = $conn->insert_id;
            $golongan_darah = sanitize($conn, $_POST['golongan_darah'] ?? 'Tidak Diketahui');
            $tinggi_badan = intval($_POST['tinggi_badan'] ?? 0);
            $berat_badan = intval($_POST['berat_badan'] ?? 0);
            $riwayat_alergi = sanitize($conn, $_POST['riwayat_alergi'] ?? '');
            
            $stmtDtl = $conn->prepare("INSERT INTO pasien_detail (id_pasien, golongan_darah, tinggi_badan, berat_badan, riwayat_alergi) VALUES (?, ?, ?, ?, ?)");
            $stmtDtl->bind_param("isiis", $pasienId, $golongan_darah, $tinggi_badan, $berat_badan, $riwayat_alergi);
            $stmtDtl->execute();
            
            setFlash('success', 'Data pasien berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah data pasien.');
        }
        redirect('pasien');
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $nik = sanitize($conn, $_POST['nik']);
        $nama = sanitize($conn, $_POST['nama']);
        $jenis_kelamin = sanitize($conn, $_POST['jenis_kelamin']);
        $tanggal_lahir = sanitize($conn, $_POST['tanggal_lahir']);
        $alamat = sanitize($conn, $_POST['alamat']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        
        // Validasi duplikat NIK (exclude self)
        $cek = $conn->prepare("SELECT id FROM pasien WHERE nik = ? AND id != ?");
        $cek->bind_param("si", $nik, $id);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            setFlash('danger', 'NIK sudah digunakan oleh pasien lain.');
            redirect('pasien');
        }
        
        // Validasi tanggal lahir
        $tgl = strtotime($tanggal_lahir);
        if (!$tgl || $tgl > time()) {
            setFlash('danger', 'Tanggal lahir tidak valid atau berada di masa depan.');
            redirect('pasien');
        }
        
        $stmt = $conn->prepare("UPDATE pasien SET nik=?, nama=?, jenis_kelamin=?, tanggal_lahir=?, alamat=?, no_telepon=? WHERE id=?");
        $stmt->bind_param("ssssssi", $nik, $nama, $jenis_kelamin, $tanggal_lahir, $alamat, $no_telepon, $id);
        
        if ($stmt->execute()) {
            $golongan_darah = sanitize($conn, $_POST['golongan_darah'] ?? 'Tidak Diketahui');
            $tinggi_badan = intval($_POST['tinggi_badan'] ?? 0);
            $berat_badan = intval($_POST['berat_badan'] ?? 0);
            $riwayat_alergi = sanitize($conn, $_POST['riwayat_alergi'] ?? '');
            
            // Cek apakah sudah punya detail atau belum (jika data lama belum ada)
            $cekDtl = $conn->query("SELECT id_pasien FROM pasien_detail WHERE id_pasien = $id");
            if ($cekDtl->num_rows > 0) {
                $stmtDtl = $conn->prepare("UPDATE pasien_detail SET golongan_darah=?, tinggi_badan=?, berat_badan=?, riwayat_alergi=? WHERE id_pasien=?");
                $stmtDtl->bind_param("siisi", $golongan_darah, $tinggi_badan, $berat_badan, $riwayat_alergi, $id);
                $stmtDtl->execute();
            } else {
                $stmtDtl = $conn->prepare("INSERT INTO pasien_detail (id_pasien, golongan_darah, tinggi_badan, berat_badan, riwayat_alergi) VALUES (?, ?, ?, ?, ?)");
                $stmtDtl->bind_param("isiis", $id, $golongan_darah, $tinggi_badan, $berat_badan, $riwayat_alergi);
                $stmtDtl->execute();
            }

            setFlash('success', 'Data pasien berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui data.');
        }
        redirect('pasien');
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        
        // Cek apakah pasien punya rekam medis
        $cekRM = $conn->prepare("SELECT COUNT(*) as total FROM rekam_medis WHERE id_pasien = ?");
        $cekRM->bind_param("i", $id);
        $cekRM->execute();
        $rmCount = $cekRM->get_result()->fetch_assoc()['total'];
        
        if ($rmCount > 0) {
            setFlash('danger', 'Pasien tidak dapat dihapus karena memiliki ' . $rmCount . ' data rekam medis.');
            redirect('pasien');
        }
        
        $stmt = $conn->prepare("DELETE FROM pasien WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            setFlash('success', 'Data pasien berhasil dihapus.');
        } else {
            setFlash('danger', 'Gagal menghapus data.');
        }
        redirect('pasien');
    }
}

$q = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'nama_asc';

$whereClause = "";
if ($q) {
    $whereClause = " WHERE p.nama LIKE '%$q%' OR p.nik LIKE '%$q%' ";
}

$orderClause = "ORDER BY p.nama ASC";
if ($sort === 'nama_desc') $orderClause = "ORDER BY p.nama DESC";
elseif ($sort === 'tgl_desc') $orderClause = "ORDER BY p.created_at DESC";
elseif ($sort === 'tgl_asc') $orderClause = "ORDER BY p.created_at ASC";

$pasienResult = $conn->query("SELECT p.*, pd.golongan_darah, pd.tinggi_badan, pd.berat_badan, pd.riwayat_alergi FROM pasien p LEFT JOIN pasien_detail pd ON p.id = pd.id_pasien $whereClause $orderClause");
$pasienList = [];
while ($r = $pasienResult->fetch_assoc()) $pasienList[] = $r;

// Pre-count rekam medis per pasien for delete button
$rmCounts = [];
$rmCountResult = $conn->query("SELECT id_pasien, COUNT(*) as total FROM rekam_medis GROUP BY id_pasien");
while ($r = $rmCountResult->fetch_assoc()) $rmCounts[$r['id_pasien']] = $r['total'];

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users" style="color: var(--primary)"></i> Daftar Pasien</h2>
        <div class="d-flex align-center gap-2 flex-wrap">
            <form method="GET" class="d-flex align-center gap-2" style="margin-bottom:0;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Cari pasien..." value="<?= htmlspecialchars($q) ?>">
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
                <i class="fas fa-plus"></i> Tambah Pasien
            </button>
        </div>
    </div>
    <div class="card-body-np">
        <?php if (count($pasienList) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="pasienTable">
                <thead>
                    <tr>
                        <th>No</th><th>NIK</th><th>Nama</th><th>Jenis Kelamin</th><th>Tgl Lahir</th><th>No. Telepon</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($pasienList as $row): ?>
                    <?php $hasRM = isset($rmCounts[$row['id']]) && $rmCounts[$row['id']] > 0; ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-info"><?= $row['nik'] ?></span></td>
                        <td><a href="javascript:void(0)" onclick='viewPasien(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)' style="font-weight: 600; color: var(--primary-light); text-decoration: none; border-bottom: 1px dashed var(--primary-light);"><?= htmlspecialchars($row['nama']) ?></a></td>
                        <td><span class="badge <?= $row['jenis_kelamin'] === 'Laki-laki' ? 'badge-primary' : 'badge-warning' ?>"><?= $row['jenis_kelamin'] ?></span></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal_lahir'])) ?></td>
                        <td><?= htmlspecialchars($row['no_telepon']) ?></td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-warning btn-sm" onclick='editPasien(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i></button>
                                <?php if (!$hasRM): ?>
                                <form method="POST" style="display:inline" onsubmit="return showDeleteConfirm(this, '<?= htmlspecialchars($row['nama']) ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm btn-disabled" disabled title="Memiliki data rekam medis"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mobile-card-list">
            <?php foreach($pasienList as $row): ?>
            <?php $hasRM = isset($rmCounts[$row['id']]) && $rmCounts[$row['id']] > 0; ?>
            <div class="card rekam-medis-group" style="margin-bottom: 8px; border-radius: var(--radius); border: 1px solid var(--border);">
                <div class="card-header" style="background: rgba(16,185,129,0.05); padding: 12px 16px; cursor: pointer; display: flex; flex-wrap:wrap; gap: 10px; align-items: center; justify-content: space-between;" onclick="toggleAccordion(this)">
                    <div>
                        <span class="badge badge-info" style="font-size:0.85rem;"><?= $row['nik'] ?></span>
                        <strong style="margin-left: 8px; font-size: 1rem; color: var(--primary-light);" onclick='viewPasien(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>); event.stopPropagation();'><?= htmlspecialchars($row['nama']) ?></strong>
                    </div>
                    <div style="display:flex; gap: 10px; align-items:center;">
                        <span class="badge <?= $row['jenis_kelamin'] === 'Laki-laki' ? 'badge-primary' : 'badge-warning' ?>"><?= $row['jenis_kelamin'] ?></span>
                        <i class="fas fa-chevron-down accordion-icon" style="color: var(--text-muted); transition: 0.3s; margin-left:8px;"></i>
                    </div>
                </div>
                <div class="accordion-body" style="display: none; padding: 12px;">
                    <div class="m-card-row"><span class="m-card-label">Tgl Lahir</span><span class="m-card-value"><?= date('d/m/Y', strtotime($row['tanggal_lahir'])) ?></span></div>
                    <div class="m-card-row"><span class="m-card-label">No. Telp</span><span class="m-card-value"><?= htmlspecialchars($row['no_telepon']) ?></span></div>
                    <div class="m-card-actions" style="margin-top: 12px; display:flex; gap:8px;">
                        <button class="btn btn-warning btn-sm" onclick='editPasien(<?= json_encode($row) ?>)'><i class="fas fa-edit"></i> Edit</button>
                        <?php if (!$hasRM): ?>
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
            <i class="fas fa-users"></i>
            <h3>Belum ada data pasien</h3>
            <p>Klik tombol "Tambah Pasien" untuk menambah data baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary)"></i> Tambah Pasien</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label>NIK</label>
                    <input type="text" name="nik" class="form-control" maxlength="16" placeholder="16 digit NIK" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama lengkap pasien" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-control" required>
                            <option value="">Pilih</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" placeholder="Alamat lengkap" required></textarea>
                </div>
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" name="no_telepon" class="form-control" placeholder="No. telepon">
                </div>
                <hr style="border-color: var(--border); margin: 15px 0;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Golongan Darah</label>
                        <select name="golongan_darah" class="form-control">
                            <option value="Tidak Diketahui">Pilih/Tidak Tahu</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Alergi</label>
                        <input type="text" name="riwayat_alergi" class="form-control" placeholder="Cth: Amoxicillin (Opsional)">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tinggi B. (cm)</label>
                        <input type="number" name="tinggi_badan" class="form-control" placeholder="Cth: 170">
                    </div>
                    <div class="form-group">
                        <label>Berat B. (kg)</label>
                        <input type="number" name="berat_badan" class="form-control" placeholder="Cth: 65">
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

<!-- Modal View -->
<div class="modal-overlay" id="modalView">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-id-card" style="color: var(--info)"></i> Detail Pasien</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <div class="modal-body" style="line-height: 1.6;">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <div style="background: rgba(59,130,246,0.05); padding: 15px; border-radius: var(--radius); border: 1px solid var(--border);">
                    <h4 style="margin-bottom: 10px; color: var(--text-dark); border-bottom: 1px solid var(--border); padding-bottom: 5px;">Informasi Dasar</h4>
                    <div class="form-row" style="margin-bottom:5px;"><strong>NIK:</strong> <span id="v_nik" style="margin-left:auto;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Nama Lengkap:</strong> <span id="v_nama" style="margin-left:auto; font-weight:600;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Jenis Kelamin:</strong> <span id="v_jk" style="margin-left:auto;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Tanggal Lahir:</strong> <span id="v_tgl_lahir" style="margin-left:auto;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>No. Telepon:</strong> <span id="v_telp" style="margin-left:auto;"></span></div>
                    <div style="margin-top:5px;"><strong>Alamat:</strong> <div id="v_alamat" style="color: var(--text-muted); font-size: 0.9em;"></div></div>
                </div>
                
                <div style="background: rgba(16,185,129,0.05); padding: 15px; border-radius: var(--radius); border: 1px solid var(--border);">
                    <h4 style="margin-bottom: 10px; color: var(--text-dark); border-bottom: 1px solid var(--border); padding-bottom: 5px;">Data KlinisTambahan</h4>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Golongan Darah:</strong> <span id="v_goldar" style="margin-left:auto;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Tinggi Badan:</strong> <span id="v_tinggi" style="margin-left:auto;"></span></div>
                    <div class="form-row" style="margin-bottom:5px;"><strong>Berat Badan:</strong> <span id="v_berat" style="margin-left:auto;"></span></div>
                    <div style="margin-top:5px;"><strong>Riwayat Alergi:</strong> <div id="v_alergi" style="color: #e53e3e; font-size: 0.9em; font-weight: 600;"></div></div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="this.closest('.modal-overlay').classList.remove('active')">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color: var(--warning)"></i> Edit Pasien</h3>
            <button class="modal-close" onclick="this.closest('.modal-overlay').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>NIK</label>
                    <input type="text" name="nik" id="edit_nik" class="form-control" maxlength="16" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="edit_jenis_kelamin" class="form-control" required>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="edit_tanggal_lahir" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" id="edit_alamat" class="form-control" required></textarea>
                </div>
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" name="no_telepon" id="edit_no_telepon" class="form-control">
                </div>
                <hr style="border-color: var(--border); margin: 15px 0;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Golongan Darah</label>
                        <select name="golongan_darah" id="edit_golongan_darah" class="form-control">
                            <option value="Tidak Diketahui">Pilih/Tidak Tahu</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Alergi</label>
                        <input type="text" name="riwayat_alergi" id="edit_riwayat_alergi" class="form-control" placeholder="Opsional">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tinggi B. (cm)</label>
                        <input type="number" name="tinggi_badan" id="edit_tinggi_badan" class="form-control" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label>Berat B. (kg)</label>
                        <input type="number" name="berat_badan" id="edit_berat_badan" class="form-control" placeholder="0">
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
enhancedTableSearch('searchPasien', 'pasienTable');

function viewPasien(data) {
    document.getElementById('v_nik').textContent = data.nik;
    document.getElementById('v_nama').textContent = data.nama;
    document.getElementById('v_jk').textContent = data.jenis_kelamin;
    document.getElementById('v_tgl_lahir').textContent = data.tanggal_lahir;
    document.getElementById('v_telp').textContent = data.no_telepon || '-';
    document.getElementById('v_alamat').textContent = data.alamat || '-';
    
    document.getElementById('v_goldar').textContent = data.golongan_darah || '-';
    document.getElementById('v_tinggi').textContent = data.tinggi_badan ? data.tinggi_badan + ' cm' : '-';
    document.getElementById('v_berat').textContent = data.berat_badan ? data.berat_badan + ' kg' : '-';
    document.getElementById('v_alergi').textContent = data.riwayat_alergi || 'Tidak ada';
    
    document.getElementById('modalView').classList.add('active');
}

function editPasien(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nik').value = data.nik;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_jenis_kelamin').value = data.jenis_kelamin;
    document.getElementById('edit_tanggal_lahir').value = data.tanggal_lahir;
    document.getElementById('edit_alamat').value = data.alamat;
    document.getElementById('edit_no_telepon').value = data.no_telepon || '';
    document.getElementById('edit_golongan_darah').value = data.golongan_darah || 'Tidak Diketahui';
    document.getElementById('edit_riwayat_alergi').value = data.riwayat_alergi || '';
    document.getElementById('edit_tinggi_badan').value = data.tinggi_badan || '';
    document.getElementById('edit_berat_badan').value = data.berat_badan || '';
    
    // Re-init date picker for edit modal
    const editDateInput = document.getElementById('edit_tanggal_lahir');
    const existingPicker = editDateInput.parentNode.querySelector('.custom-datepicker');
    if (existingPicker) {
        const parts = data.tanggal_lahir.split('-');
        if (parts.length === 3) {
            const selects = existingPicker.querySelectorAll('select');
            selects[0].value = parts[2]; // day
            selects[1].value = parts[1]; // month
            selects[2].value = parts[0]; // year
        }
    }
    
    document.getElementById('modalEdit').classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
