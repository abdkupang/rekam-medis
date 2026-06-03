<?php
// ============================================
// Halaman Verifikasi/Aktivasi Akun
// ============================================
require_once 'config/auth.php';
require_once 'config/database.php';

$status = '';  // 'success', 'error', 'expired'
$message = '';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    $status = 'error';
    $message = 'Token verifikasi tidak ditemukan. Pastikan Anda mengklik link yang benar dari email.';
} else {
    // Cari user dengan token ini
    $stmt = $conn->prepare("SELECT id, username, status FROM users WHERE verification_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $status = 'expired';
        $message = 'Link aktivasi tidak valid atau sudah pernah digunakan. Silakan minta kirim ulang dari halaman login.';
    } else {
        $user = $result->fetch_assoc();
        
        if ($user['status'] == 1) {
            $status = 'success';
            $message = 'Akun Anda sudah aktif sebelumnya. Silakan langsung login.';
        } else {
            // Aktivasi akun
            $update = $conn->prepare("UPDATE users SET status = 1, verification_token = NULL WHERE id = ?");
            $update->bind_param("i", $user['id']);
            
            if ($update->execute()) {
                $status = 'success';
                $message = 'Selamat! Akun Anda berhasil diaktifkan. Anda sekarang bisa login.';
            } else {
                $status = 'error';
                $message = 'Terjadi kesalahan saat aktivasi. Silakan coba lagi.';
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
    <meta name="description" content="Verifikasi Akun - Sistem Informasi Rekam Medis RS Sinar Kasih">
    <title>Verifikasi Akun — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card" style="text-align: center;">
                <img src="assets/image/logo.png"
                    style="height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 24px;"
                    alt="Logo RS Sinar Kasih">

                <?php if ($status === 'success'): ?>
                    <div style="margin-bottom: 24px;">
                        <div style="width:80px;height:80px;background:var(--success-bg);border-radius:50%;
                                    display:flex;align-items:center;justify-content:center;margin:0 auto 20px;
                                    animation:fadeInUp 0.6s ease;">
                            <i class="fas fa-check-circle" style="font-size:40px;color:var(--success);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--success);margin-bottom:10px;">
                            Akun Aktif!</h2>
                        <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;">
                            <?= $message ?>
                        </p>
                    </div>
                    <a href="login" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Masuk Sekarang
                    </a>

                <?php elseif ($status === 'expired'): ?>
                    <div style="margin-bottom: 24px;">
                        <div style="width:80px;height:80px;background:var(--warning-bg);border-radius:50%;
                                    display:flex;align-items:center;justify-content:center;margin:0 auto 20px;
                                    animation:fadeInUp 0.6s ease;">
                            <i class="fas fa-clock" style="font-size:40px;color:var(--warning);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--warning);margin-bottom:10px;">
                            Link Tidak Valid</h2>
                        <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;">
                            <?= $message ?>
                        </p>
                    </div>
                    <a href="login" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Ke Halaman Login
                    </a>

                <?php else: ?>
                    <div style="margin-bottom: 24px;">
                        <div style="width:80px;height:80px;background:var(--danger-bg);border-radius:50%;
                                    display:flex;align-items:center;justify-content:center;margin:0 auto 20px;
                                    animation:fadeInUp 0.6s ease;">
                            <i class="fas fa-times-circle" style="font-size:40px;color:var(--danger);"></i>
                        </div>
                        <h2 style="font-size:1.4rem;font-weight:700;color:var(--danger);margin-bottom:10px;">
                            Gagal Verifikasi</h2>
                        <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;">
                            <?= $message ?>
                        </p>
                    </div>
                    <a href="login" class="btn btn-secondary btn-block btn-lg">
                        <i class="fas fa-arrow-left"></i> Kembali ke Login
                    </a>
                <?php endif; ?>

                <div style="margin-top:24px;">
                    <a href="./" style="color:var(--text-muted);text-decoration:none;font-size:0.85rem;">
                        <i class="fas fa-home"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
