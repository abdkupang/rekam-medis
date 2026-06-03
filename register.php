<?php
require_once 'config/auth.php';
require_once 'config/database.php';
require_once 'config/mailer.php';

if (isLoggedIn()) {
    redirect(getUserRole() . '/dashboard');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nik = sanitize($conn, $_POST['nik'] ?? '');
    $nama = sanitize($conn, $_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $jenis_kelamin = sanitize($conn, $_POST['jenis_kelamin'] ?? '');
    $tanggal_lahir = sanitize($conn, $_POST['tanggal_lahir'] ?? '');
    $alamat = sanitize($conn, $_POST['alamat'] ?? '');
    $no_telepon = sanitize($conn, $_POST['no_telepon'] ?? '');
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi
    if (empty($nik) || empty($nama) || empty($email) || empty($jenis_kelamin) || empty($tanggal_lahir) || empty($alamat) || empty($username) || empty($password)) {
        $error = 'Semua field wajib diisi.';
    } elseif (strlen($nik) !== 16) {
        $error = 'NIK harus 16 digit.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek NIK unik
        $check = $conn->prepare("SELECT id FROM pasien WHERE nik = ?");
        $check->bind_param("s", $nik);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'NIK sudah terdaftar dalam sistem.';
        } else {
            // Cek username unik
            $check2 = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check2->bind_param("s", $username);
            $check2->execute();
            if ($check2->get_result()->num_rows > 0) {
                $error = 'Username sudah digunakan.';
            } else {
                // Cek email unik
                $check3 = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $check3->bind_param("s", $email);
                $check3->execute();
                if ($check3->get_result()->num_rows > 0) {
                    $error = 'Email sudah terdaftar. Gunakan email lain atau login dengan akun yang ada.';
                } else {
                    // Simpan pasien
                    $stmt = $conn->prepare("INSERT INTO pasien (nik, nama, jenis_kelamin, tanggal_lahir, alamat, no_telepon) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssss", $nik, $nama, $jenis_kelamin, $tanggal_lahir, $alamat, $no_telepon);

                    if ($stmt->execute()) {
                        $pasienId = $conn->insert_id;

                        // Generate verification token
                        $verificationToken = generateToken();
                        $now = date('Y-m-d H:i:s');

                        // Simpan user dengan status = 0 (belum verifikasi)
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $role = 'pasien';
                        $status = 0;
                        $stmt2 = $conn->prepare("INSERT INTO users (username, email, password, role, id_referensi, status, verification_token, verification_sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt2->bind_param("ssssiiss", $username, $email, $hashedPassword, $role, $pasienId, $status, $verificationToken, $now);

                        if ($stmt2->execute()) {
                            $stmt3 = $conn->prepare("INSERT INTO pasien_detail (id_pasien) VALUES (?)");
                            $stmt3->bind_param("i", $pasienId);
                            $stmt3->execute();

                            // Kirim email verifikasi
                            if (sendVerificationEmail($email, $nama, $verificationToken)) {
                                $success = 'Registrasi berhasil! Kami telah mengirim email verifikasi ke <strong>' . htmlspecialchars($email) . '</strong>. Silakan cek inbox (atau folder spam) dan klik link aktivasi untuk mengaktifkan akun Anda.';
                            } else {
                                $smtpError = $GLOBALS['mailer_last_error'] ?? 'Unknown error';
                                $success = 'Registrasi berhasil! Namun email verifikasi gagal terkirim. Silakan minta kirim ulang dari halaman login.'
                                         . '<br><small style="color:#f59e0b;margin-top:8px;display:block;"><i class="fas fa-exclamation-triangle"></i> <strong>Debug SMTP:</strong> ' . htmlspecialchars($smtpError) . '</small>';
                            }
                        } else {
                            $error = 'Gagal membuat akun. Silakan coba lagi.';
                        }
                    } else {
                        $error = 'Gagal menyimpan data. Silakan coba lagi.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Registrasi Pasien - Sistem Informasi Rekam Medis RS Sinar Kasih">
    <title>Registrasi Pasien — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="auth-page">
        <div class="auth-container" style="max-width: 520px;">
            <div class="auth-card">
                <div class="text-center" style="margin-bottom: 30px;">
                    <img src="assets/image/logo.png"
                        style="height: 100px; max-width: 100%; object-fit: contain; margin-bottom: 20px;"
                        alt="Logo RS Sinar Kasih">
                    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">
                        Registrasi Pasien</h2>
                    <p style="color: var(--text-muted); margin-bottom: 0;">Daftar untuk melihat rekam medis Anda</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success" style="text-align:center;">
                        <div style="margin-bottom:12px;">
                            <i class="fas fa-envelope-circle-check" style="font-size:32px;color:var(--success);"></i>
                        </div>
                        <p style="margin:0;line-height:1.6;"><?= $success ?></p>
                    </div>
                    <a href="login" class="btn btn-primary btn-block btn-lg" style="margin-top:16px;">
                        <i class="fas fa-sign-in-alt"></i> Ke Halaman Login
                    </a>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="nik"><i class="fas fa-id-card"></i> NIK (16 digit)</label>
                            <input type="text" id="nik" name="nik" class="form-control" placeholder="Masukkan NIK"
                                maxlength="16" value="<?= htmlspecialchars($nik ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="nama"><i class="fas fa-user"></i> Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" class="form-control"
                                placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($nama ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                placeholder="contoh@email.com" value="<?= htmlspecialchars($email ?? '') ?>" required>
                            <small style="color:var(--text-muted);font-size:0.75rem;margin-top:4px;display:block;">
                                <i class="fas fa-info-circle"></i> Email digunakan untuk verifikasi akun &amp; reset password
                            </small>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="jenis_kelamin"><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                                <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                    <option value="">Pilih</option>
                                    <option value="Laki-laki" <?= ($jenis_kelamin ?? '') === 'Laki-laki' ? 'selected' : '' ?>>
                                        Laki-laki</option>
                                    <option value="Perempuan" <?= ($jenis_kelamin ?? '') === 'Perempuan' ? 'selected' : '' ?>>
                                        Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_lahir"><i class="fas fa-calendar"></i> Tanggal Lahir</label>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control"
                                    value="<?= htmlspecialchars($tanggal_lahir ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat</label>
                            <textarea id="alamat" name="alamat" class="form-control" placeholder="Masukkan alamat lengkap"
                                required><?= htmlspecialchars($alamat ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="no_telepon"><i class="fas fa-phone"></i> No. Telepon</label>
                            <input type="text" id="no_telepon" name="no_telepon" class="form-control"
                                placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($no_telepon ?? '') ?>">
                        </div>

                        <hr style="border-color: var(--border); margin: 20px 0;">

                        <div class="form-group">
                            <label for="username"><i class="fas fa-at"></i> Username</label>
                            <input type="text" id="username" name="username" class="form-control"
                                placeholder="Buat username" value="<?= htmlspecialchars($username ?? '') ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password"><i class="fas fa-lock"></i> Password</label>
                                <input type="password" id="password" name="password" class="form-control"
                                    placeholder="Min. 6 karakter" required>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password"><i class="fas fa-lock"></i> Konfirmasi</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                    placeholder="Ulangi password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-block btn-lg">
                            <i class="fas fa-user-plus"></i> Daftar Sekarang
                        </button>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-3">
                    <p style="color: var(--text-muted); font-size: 0.85rem;">
                        Sudah punya akun?
                        <a href="login" style="color: var(--primary-light); font-weight: 600;">Masuk di sini</a>
                    </p>
                    <div style="margin-top:20px;">
                        <a href="./" style="color: var(--text-muted); text-decoration: none; font-size: 0.85rem;"><i
                                class="fas fa-arrow-left"></i> Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>