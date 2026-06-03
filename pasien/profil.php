<?php
$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola informasi akun Anda';
require_once '../includes/header.php';
checkRole(['pasien']);

$userId = $_SESSION['user_id'];
$pasienId = getUserRefId();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!password_verify($current, $user['password'])) {
            setFlash('danger', 'Password lama tidak cocok.');
        } elseif (strlen($new) < 6) {
            setFlash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($new !== $confirm) {
            setFlash('danger', 'Konfirmasi password baru tidak cocok.');
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt2->bind_param("si", $hashed, $userId);
            if ($stmt2->execute()) {
                setFlash('success', 'Password berhasil diperbarui.');
            }
        }
        redirect('profil');
    }
    
    if ($action === 'update_profile') {
        $alamat = sanitize($conn, $_POST['alamat']);
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        
        $stmt = $conn->prepare("UPDATE pasien SET alamat=?, no_telepon=? WHERE id=?");
        $stmt->bind_param("ssi", $alamat, $no_telepon, $pasienId);
        
        $golongan_darah = sanitize($conn, $_POST['golongan_darah'] ?? 'Tidak Diketahui');
        $tinggi_badan = intval($_POST['tinggi_badan'] ?? 0);
        $berat_badan = intval($_POST['berat_badan'] ?? 0);
        $riwayat_alergi = sanitize($conn, $_POST['riwayat_alergi'] ?? '');
        
        if ($stmt->execute()) {
            $cekDtl = $conn->query("SELECT id_pasien FROM pasien_detail WHERE id_pasien = $pasienId");
            if ($cekDtl->num_rows > 0) {
                $stmtDtl = $conn->prepare("UPDATE pasien_detail SET golongan_darah=?, tinggi_badan=?, berat_badan=?, riwayat_alergi=? WHERE id_pasien=?");
                $stmtDtl->bind_param("siisi", $golongan_darah, $tinggi_badan, $berat_badan, $riwayat_alergi, $pasienId);
                $stmtDtl->execute();
            } else {
                $stmtDtl = $conn->prepare("INSERT INTO pasien_detail (id_pasien, golongan_darah, tinggi_badan, berat_badan, riwayat_alergi) VALUES (?, ?, ?, ?, ?)");
                $stmtDtl->bind_param("isiis", $pasienId, $golongan_darah, $tinggi_badan, $berat_badan, $riwayat_alergi);
                $stmtDtl->execute();
            }
            setFlash('success', 'Profil berhasil diperbarui.');
        }
        redirect('profil');
    }
}

// Get data
$userData = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
$pasienData = $conn->query("SELECT p.*, pd.golongan_darah, pd.tinggi_badan, pd.berat_badan, pd.riwayat_alergi FROM pasien p LEFT JOIN pasien_detail pd ON p.id = pd.id_pasien WHERE p.id = $pasienId")->fetch_assoc();

$birthDate = new DateTime($pasienData['tanggal_lahir']);
$age = (new DateTime())->diff($birthDate)->y;

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(substr($pasienData['nama'], 0, 2)) ?></div>
        <div class="profile-info">
            <h2><?= htmlspecialchars($pasienData['nama']) ?></h2>
            <p><span class="badge badge-primary"><?= $pasienData['jenis_kelamin'] ?></span> &bull; <?= $age ?> tahun &bull; NIK: <?= $pasienData['nik'] ?></p>
        </div>
    </div>
    
    <div class="profile-tabs">
        <button class="profile-tab active" onclick="switchTab('detail')">
            <i class="fas fa-user"></i> Detail Profil
        </button>
        <button class="profile-tab" onclick="switchTab('password')">
            <i class="fas fa-lock"></i> Ubah Password
        </button>
    </div>

    <!-- Tab: Detail Profil -->
    <div class="profile-section active" id="tab-detail">
        <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-id-card"></i> NIK</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($pasienData['nik']) ?>" readonly>
                <small class="text-muted">NIK tidak dapat diubah</small>
            </div>
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-user"></i> Nama Lengkap</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($pasienData['nama']) ?>" readonly>
                <small class="text-muted">Hubungi admin untuk mengubah nama</small>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-readonly">
                    <label><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                    <input type="text" class="form-control" value="<?= $pasienData['jenis_kelamin'] ?>" readonly>
                </div>
                <div class="form-group form-group-readonly">
                    <label><i class="fas fa-birthday-cake"></i> Tanggal Lahir</label>
                    <input type="text" class="form-control" value="<?= date('d F Y', strtotime($pasienData['tanggal_lahir'])) ?>" readonly>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Alamat</label>
                <textarea name="alamat" class="form-control" placeholder="Alamat lengkap"><?= htmlspecialchars($pasienData['alamat']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-phone"></i> No. Telepon</label>
                <input type="text" name="no_telepon" class="form-control" value="<?= htmlspecialchars($pasienData['no_telepon'] ?? '') ?>" placeholder="No. telepon">
            </div>
            
            <hr style="border-color: var(--border); margin: 20px 0;">
            <h4 style="margin-bottom: 15px; color: var(--text-dark);"><i class="fas fa-notes-medical" style="color: var(--primary);"></i> Data Medis Tambahan</h4>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Golongan Darah</label>
                    <select name="golongan_darah" class="form-control">
                        <?php $gd = $pasienData['golongan_darah'] ?? 'Tidak Diketahui'; ?>
                        <option value="Tidak Diketahui" <?= $gd === 'Tidak Diketahui' ? 'selected' : '' ?>>Pilih/Tidak Tahu</option>
                        <option value="A" <?= $gd === 'A' ? 'selected' : '' ?>>A</option>
                        <option value="B" <?= $gd === 'B' ? 'selected' : '' ?>>B</option>
                        <option value="AB" <?= $gd === 'AB' ? 'selected' : '' ?>>AB</option>
                        <option value="O" <?= $gd === 'O' ? 'selected' : '' ?>>O</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Riwayat Alergi</label>
                    <input type="text" name="riwayat_alergi" class="form-control" value="<?= htmlspecialchars($pasienData['riwayat_alergi'] ?? '') ?>" placeholder="Cth: Alergi Dingin, Amoxicillin">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tinggi Badan (cm)</label>
                    <input type="number" name="tinggi_badan" class="form-control" value="<?= $pasienData['tinggi_badan'] ?? '' ?>" placeholder="Cth: 170">
                </div>
                <div class="form-group">
                    <label>Berat Badan (kg)</label>
                    <input type="number" name="berat_badan" class="form-control" value="<?= $pasienData['berat_badan'] ?? '' ?>" placeholder="Cth: 65">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Simpan Perubahan
            </button>
        </form>
    </div>

    <!-- Tab: Ubah Password -->
    <div class="profile-section" id="tab-password">
        <form method="POST">
            <input type="hidden" name="action" value="update_password">
            
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password Lama</label>
                <input type="password" name="current_password" class="form-control" placeholder="Masukkan password lama" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Password Baru</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Min. 6 karakter" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Konfirmasi</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-warning">
                <i class="fas fa-save"></i> Perbarui Password
            </button>
        </form>
    </div>
</div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.profile-section').forEach(s => s.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    event.target.closest('.profile-tab').classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>
