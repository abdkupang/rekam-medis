<?php
// ============================================
// Halaman Reset Password
// ============================================
require_once 'config/auth.php';
require_once 'config/database.php';

if (isLoggedIn()) {
    redirect(getUserRole() . '/dashboard');
}

$error = '';
$success = '';
$tokenValid = false;
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if (empty($token)) {
    $error = 'Token reset tidak ditemukan. Pastikan Anda mengklik link yang benar dari email.';
} else {
    $stmt = $conn->prepare("SELECT id, username, reset_token_expiry FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $error = 'Link reset tidak valid atau sudah pernah digunakan. Silakan minta link baru dari halaman Lupa Password.';
    } else {
        $user = $result->fetch_assoc();
        if (strtotime($user['reset_token_expiry']) < time()) {
            $error = 'Link reset sudah kedaluwarsa (berlaku 1 jam). Silakan minta link baru dari halaman Lupa Password.';
            $cleanup = $conn->prepare("UPDATE users SET reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
            $cleanup->bind_param("i", $user['id']);
            $cleanup->execute();
        } else {
            $tokenValid = true;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                if (empty($password)) {
                    $error = 'Password baru wajib diisi.';
                    $tokenValid = true;
                } elseif (strlen($password) < 6) {
                    $error = 'Password minimal 6 karakter.';
                    $tokenValid = true;
                } elseif ($password !== $confirmPassword) {
                    $error = 'Konfirmasi password tidak cocok.';
                    $tokenValid = true;
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                    $update->bind_param("si", $hashedPassword, $user['id']);
                    if ($update->execute()) {
                        $success = 'Password berhasil diubah! Silakan login dengan password baru Anda.';
                        $tokenValid = false;
                    } else {
                        $error = 'Gagal mengubah password. Silakan coba lagi.';
                        $tokenValid = true;
                    }
                }
            }
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Reset Password - Sistem Informasi Rekam Medis RS Sinar Kasih">
    <title>Reset Password — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="text-center" style="margin-bottom: 30px;">
                    <img src="assets/image/logo.png" style="height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 20px;" alt="Logo RS Sinar Kasih">

                    <?php if ($success): ?>
                        <div style="width:80px;height:80px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                            <i class="fas fa-check-circle" style="font-size:40px;color:var(--success);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--success);margin-bottom:10px;">Password Diubah!</h2>
                        <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;"><?= $success ?></p>
                    <?php elseif (!$tokenValid && $error): ?>
                        <div style="width:80px;height:80px;background:var(--danger-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                            <i class="fas fa-times-circle" style="font-size:40px;color:var(--danger);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--danger);margin-bottom:10px;">Link Tidak Valid</h2>
                        <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;"><?= $error ?></p>
                    <?php else: ?>
                        <div style="width:64px;height:64px;background:var(--primary-glow);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                            <i class="fas fa-lock-open" style="font-size:28px;color:var(--primary-light);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--text-primary);margin-bottom:8px;">Buat Password Baru</h2>
                        <p style="color:var(--text-muted);margin-bottom:0;font-size:0.88rem;">Masukkan password baru Anda di bawah ini.</p>
                    <?php endif; ?>
                </div>

                <?php if ($tokenValid && $error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <?php if ($tokenValid): ?>
                    <form method="POST" action="" id="resetPasswordForm">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <div class="form-group">
                            <label for="password"><i class="fas fa-lock"></i> Password Baru</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 karakter" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-lock"></i> Konfirmasi Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-block btn-lg">
                            <i class="fas fa-save"></i> Simpan Password Baru
                        </button>
                    </form>
                <?php elseif ($success): ?>
                    <a href="login" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Masuk Sekarang
                    </a>
                <?php else: ?>
                    <div style="display:flex;gap:10px;flex-direction:column;">
                        <a href="forgot-password" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-redo"></i> Minta Link Baru
                        </a>
                        <a href="login" class="btn btn-secondary btn-block btn-lg">
                            <i class="fas fa-arrow-left"></i> Kembali ke Login
                        </a>
                    </div>
                <?php endif; ?>

                <div class="text-center" style="margin-top: 24px;">
                    <a href="./" style="color: var(--text-muted); text-decoration: none; font-size: 0.85rem;">
                        <i class="fas fa-home"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
