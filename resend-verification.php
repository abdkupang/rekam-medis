<?php
// ============================================
// Kirim Ulang Email Verifikasi
// Rate limit: 1x per 5 menit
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
        $stmt = $conn->prepare("SELECT u.id, u.email, u.status, u.verification_sent_at,
                                COALESCE(p.nama, d.nama, u.username) as nama
                                FROM users u 
                                LEFT JOIN pasien p ON u.role = 'pasien' AND u.id_referensi = p.id
                                LEFT JOIN dokter d ON u.role = 'dokter' AND u.id_referensi = d.id
                                WHERE u.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $success = 'Jika email terdaftar dan belum diverifikasi, kami telah mengirimkan email verifikasi baru.';
        } else {
            $user = $result->fetch_assoc();
            if ($user['status'] == 1) {
                $error = 'Akun dengan email ini sudah diverifikasi. Silakan langsung login.';
            } else {
                if ($user['verification_sent_at']) {
                    $lastSent = strtotime($user['verification_sent_at']);
                    $diff = time() - $lastSent;
                    $remaining = (VERIFICATION_RESEND_INTERVAL * 60) - $diff;
                    if ($remaining > 0) {
                        $mins = ceil($remaining / 60);
                        $error = "Anda baru saja meminta kirim ulang. Silakan tunggu {$mins} menit lagi sebelum mencoba kembali.";
                    } else {
                        $token = generateToken();
                        $now = date('Y-m-d H:i:s');
                        $update = $conn->prepare("UPDATE users SET verification_token = ?, verification_sent_at = ? WHERE id = ?");
                        $update->bind_param("ssi", $token, $now, $user['id']);
                        $update->execute();
                        if (sendVerificationEmail($user['email'], $user['nama'], $token)) {
                            $success = 'Email verifikasi baru telah dikirim. Silakan cek inbox (atau folder spam).';
                        } else {
                            $error = 'Gagal mengirim email. Silakan coba lagi nanti.';
                        }
                    }
                } else {
                    $token = generateToken();
                    $now = date('Y-m-d H:i:s');
                    $update = $conn->prepare("UPDATE users SET verification_token = ?, verification_sent_at = ? WHERE id = ?");
                    $update->bind_param("ssi", $token, $now, $user['id']);
                    $update->execute();
                    if (sendVerificationEmail($user['email'], $user['nama'], $token)) {
                        $success = 'Email verifikasi telah dikirim. Silakan cek inbox (atau folder spam).';
                    } else {
                        $error = 'Gagal mengirim email. Silakan coba lagi nanti.';
                    }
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
    <meta name="description" content="Kirim Ulang Verifikasi - Sistem Informasi Rekam Medis RS Sinar Kasih">
    <title>Kirim Ulang Verifikasi — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="text-center" style="margin-bottom: 30px;">
                    <img src="assets/image/logo.png" style="height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 20px;" alt="Logo RS Sinar Kasih">
                    <div style="width:64px;height:64px;background:rgba(6,182,212,0.12);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="fas fa-envelope-open-text" style="font-size:28px;color:var(--info);"></i>
                    </div>
                    <h2 style="font-size:1.4rem;font-weight:700;color:var(--text-primary);margin-bottom:8px;">Kirim Ulang Verifikasi</h2>
                    <p style="color:var(--text-muted);margin-bottom:0;font-size:0.88rem;line-height:1.5;">
                        Masukkan email yang Anda gunakan saat registrasi<br>untuk menerima link aktivasi baru.
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Alamat Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                            placeholder="contoh@email.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-paper-plane"></i> Kirim Ulang Email
                    </button>
                </form>

                <div style="margin-top: 14px; padding-top: 16px; border-top: 1px solid var(--border);">
                    <div class="text-center" style="display:flex;flex-direction:column;gap:10px;">
                        <div style="background:var(--bg-input);border-radius:var(--radius);padding:12px;border:1px solid var(--border);">
                            <p style="color:var(--text-muted);font-size:0.8rem;margin:0;">
                                <i class="fas fa-clock" style="color:var(--warning);"></i>
                                Email verifikasi hanya dapat dikirim ulang setiap <strong style="color:var(--text-secondary);">5 menit</strong>.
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
