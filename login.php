<?php
require_once 'config/auth.php';
require_once 'config/database.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    $role = getUserRole();
    redirect($role . '/dashboard');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role, id_referensi, status FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Cek apakah akun sudah diverifikasi
                if (isset($user['status']) && $user['status'] == 0) {
                    $error = 'Akun Anda belum diverifikasi. Silakan cek email Anda atau <a href="resend-verification" style="color:var(--warning);">kirim ulang email verifikasi</a>.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['id_referensi'] = $user['id_referensi'];

                    redirect($user['role'] . '/dashboard');
                }
            } else {
                $error = 'Password yang Anda masukkan salah.';
            }
        } else {
            $error = 'Username tidak ditemukan.';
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
    <meta name="description" content="Login Sistem Informasi Rekam Medis RS Sinar Kasih Tana Toraja">
    <title>Login — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-card">
                <div class="text-center" style="margin-bottom: 30px;">
                    <img src="assets/image/logo.png"
                        style="height: 100px; max-width: 100%; object-fit: contain; margin-bottom: 20px;"
                        alt="Logo RS Sinar Kasih">
                    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">
                        Selamat Datang</h2>
                    <p style="color: var(--text-muted); margin-bottom: 0;">Masuk ke Sistem Informasi Rekam Medis</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm">
                    <div class="form-group">
                        <label for="username"><i class="fas fa-user"></i> Username</label>
                        <input type="text" id="username" name="username" class="form-control"
                            placeholder="Masukkan username" value="<?= htmlspecialchars($username ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="Masukkan password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </button>
                </form>

                <div class="text-center" style="margin-top:12px;">
                    <a href="forgot-password" style="color: var(--text-muted); font-size: 0.85rem;">
                        <i class="fas fa-key"></i> Lupa Password?
                    </a>
                </div>

                <div class="text-center mt-3">
                    <p style="color: var(--text-muted); font-size: 0.85rem;">
                        Belum punya akun?
                        <a href="register" style="color: var(--primary-light); font-weight: 600;">Daftar di sini</a>
                    </p>
                    <p style="color: var(--text-muted); font-size: 0.82rem; margin-top:6px;">
                        Belum terima email verifikasi?
                        <a href="resend-verification" style="color: var(--info); font-weight: 600;">Kirim ulang</a>
                    </p>
                    <div style="margin-top:20px;">
                        <a href="./" style="color: var(--text-muted); text-decoration: none; font-size: 0.85rem;"><i
                                class="fas fa-arrow-left"></i> Kembali ke Beranda</a>
                    </div>
                </div>

                <div class="credential-hint">
                    <h4><i class="fas fa-key"></i> Demo Akun</h4>
                    <div class="cred-item">
                        <span>Admin:</span> <code>admin</code> / <code>password</code>
                    </div>
                    <div class="cred-item">
                        <span>Dokter:</span> <code>dr.andi</code> / <code>password</code>
                    </div>
                    <div class="cred-item">
                        <span>Pasien:</span> <code>markus</code> / <code>password</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>