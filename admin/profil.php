<?php
$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola informasi akun Anda';
require_once '../includes/header.php';
checkRole(['admin']);

$userId = $_SESSION['user_id'];

// Handle update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        // Verify current password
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
            } else {
                setFlash('danger', 'Gagal memperbarui password.');
            }
        }
        redirect('profil');
    }
    
    if ($action === 'update_profile') {
        $username = sanitize($conn, $_POST['username']);
        
        // Check username unique (excluding self)
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $userId);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            setFlash('danger', 'Username sudah digunakan.');
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $username, $userId);
            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                setFlash('success', 'Profil berhasil diperbarui.');
            } else {
                setFlash('danger', 'Gagal memperbarui profil.');
            }
        }
        redirect('profil');
    }
}

// Get user data
$userData = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="profile-header">
        <div class="profile-avatar"><?= strtoupper(substr($userData['username'], 0, 2)) ?></div>
        <div class="profile-info">
            <h2><?= htmlspecialchars($userData['username']) ?></h2>
            <p><span class="badge badge-primary"><?= ucfirst($userData['role']) ?></span> &bull; Bergabung sejak <?= date('d M Y', strtotime($userData['created_at'])) ?></p>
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
            
            <div class="form-group">
                <label><i class="fas fa-at"></i> Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($userData['username']) ?>" required>
            </div>
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-shield-alt"></i> Role</label>
                <input type="text" class="form-control" value="<?= ucfirst($userData['role']) ?>" readonly>
            </div>
            
            <div class="form-group form-group-readonly">
                <label><i class="fas fa-calendar"></i> Tanggal Bergabung</label>
                <input type="text" class="form-control" value="<?= date('d F Y, H:i', strtotime($userData['created_at'])) ?>" readonly>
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
