<?php
$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola informasi akun Anda';
require_once '../includes/header.php';
checkRole(['dokter']);

$userId = $_SESSION['user_id'];
$dokterId = getUserRefId();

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
        $no_telepon = sanitize($conn, $_POST['no_telepon']);
        $jadwal = sanitize($conn, $_POST['jadwal_praktek']);
        
        $stmt = $conn->prepare("UPDATE dokter SET no_telepon=?, jadwal_praktek=? WHERE id=?");
        $stmt->bind_param("ssi", $no_telepon, $jadwal, $dokterId);
        if ($stmt->execute()) {
            setFlash('success', 'Profil berhasil diperbarui.');
        }
        redirect('profil');
    }
}

// Get data
$userData = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
$dokterData = $conn->query("SELECT * FROM dokter WHERE id = $dokterId")->fetch_assoc();

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(substr($dokterData['nama'], 0, 2)) ?></div>
        <div class="profile-info">
            <h2><?= htmlspecialchars($dokterData['nama']) ?></h2>
            <p><span class="badge badge-success"><?= htmlspecialchars($dokterData['spesialisasi']) ?></span> &bull; NIP: <?= $dokterData['nip'] ?></p>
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
                <label><i class="fas fa-id-card"></i> NIP</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($dokterData['nip']) ?>" readonly>
                <small class="text-muted">NIP tidak dapat diubah</small>
            </div>
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-user-md"></i> Nama</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($dokterData['nama']) ?>" readonly>
                <small class="text-muted">Hubungi admin untuk mengubah nama</small>
            </div>
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-stethoscope"></i> Spesialisasi</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($dokterData['spesialisasi']) ?>" readonly>
                <small class="text-muted">Hubungi admin untuk mengubah spesialisasi</small>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-phone"></i> No. Telepon</label>
                <input type="text" name="no_telepon" class="form-control" value="<?= htmlspecialchars($dokterData['no_telepon'] ?? '') ?>" placeholder="No. telepon">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-calendar-alt"></i> Jadwal Praktek</label>
                <input type="text" name="jadwal_praktek" class="form-control" value="<?= htmlspecialchars($dokterData['jadwal_praktek'] ?? '') ?>" placeholder="Contoh: Senin-Jumat 08:00-14:00">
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
