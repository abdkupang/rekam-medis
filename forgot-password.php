<?php
// ============================================
// Halaman Lupa Password
// Rate limit: 1x per hari per akun
// ============================================
require_once 'config/auth.php';
require_once 'config/database.php';
require_once 'config/mailer.php';

if (isLoggedIn()) {
    redirect(getUserRole() . '/dashboard');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Silakan masukkan alamat email Anda.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Cari user berdasarkan email
        $stmt = $conn->prepare("SELECT u.id, u.username, u.email, u.reset_requested_at, 
                                COALESCE(p.nama, d.nama, 'User') as nama
                                FROM users u 
                                LEFT JOIN pasien p ON u.role = 'pasien' AND u.id_referensi = p.id
                                LEFT JOIN dokter d ON u.role = 'dokter' AND u.id_referensi = d.id
                                WHERE u.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Tetap tampilkan sukses agar tidak bocor info apakah email terdaftar
            $success = 'Jika email terdaftar dalam sistem, kami telah mengirimkan link reset password ke email tersebut.';
        } else {
            $user = $result->fetch_assoc();
            
            // Cek rate limit: hanya 1x per hari
            $today = date('Y-m-d');
            if ($user['reset_requested_at'] === $today) {
                $error = 'Anda sudah meminta reset password hari ini. Silakan coba lagi besok, atau cek email Anda untuk link yang sudah dikirim sebelumnya.';
            } else {
                // Generate token & simpan
                $token = generateToken();
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ?, reset_requested_at = ? WHERE id = ?");
                $update->bind_param("sssi", $token, $expiry, $today, $user['id']);
                $update->execute();
                
                // Kirim email
                if (sendResetPasswordEmail($user['email'], $user['nama'], $token)) {
                    $success = 'Link reset password telah dikirim ke email Anda. Silakan cek inbox (atau folder spam). Link berlaku selama 1 jam.';
                } else {
                    $error = 'Gagal mengirim email. Silakan coba lagi nanti.';
                }
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lupa Password - Sistem Informasi Rekam Medis RS Sinar Kasih">
    <title>Lupa Password — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="text-center" style="margin-bottom: 30px;">
                    <img src="assets/image/logo.png"
                        style="height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 20px;"
                        alt="Logo RS Sinar Kasih">
                    
                    <div style="width:64px;height:64px;background:var(--primary-glow);border-radius:50%;
                                display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="fas fa-key" style="font-size:28px;color:var(--primary-light);"></i>
                    </div>
                    
                    <h2 style="font-size: 1.4rem; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                        Lupa Password?</h2>
                    <p style="color: var(--text-muted); margin-bottom: 0; font-size: 0.88rem; line-height: 1.5;">
                        Masukkan email yang terdaftar di akun Anda.<br>
                        Kami akan mengirimkan link untuk reset password.
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" id="forgotPasswordForm">
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Alamat Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                placeholder="contoh@email.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnSubmit">
                            <i class="fas fa-paper-plane"></i> Kirim Link Reset
                        </button>
                    </form>
                <?php endif; ?>

                <div style="margin-top: 14px; padding-top: 16px; border-top: 1px solid var(--border);">
                    <div class="text-center" style="display:flex;flex-direction:column;gap:10px;">
                        <div style="background:var(--bg-input);border-radius:var(--radius);padding:12px;border:1px solid var(--border);">
                            <p style="color:var(--text-muted);font-size:0.8rem;margin:0;">
                                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                                Permintaan reset password hanya dapat dilakukan <strong style="color:var(--text-secondary);">1 kali per hari</strong>.
                            </p>
                        </div>
                        <a href="login" style="color: var(--primary-light); font-weight: 600; font-size: 0.88rem;">
                            <i class="fas fa-arrow-left"></i> Kembali ke Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
