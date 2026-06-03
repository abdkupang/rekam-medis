<?php
// ============================================
// PHPMailer Configuration
// RS Sinar Kasih Tana Toraja
// ============================================

// Menyimpan pesan error terakhir dari mailer
$GLOBALS['mailer_last_error'] = '';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// ============================================
// SMTP Settings
// ============================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tugastes77@gmail.com');
define('SMTP_PASSWORD', 'eets wvuv cexb rtfy');
define('SMTP_FROM_NAME', 'SIMRS Sinar Kasih');

// ============================================
// Rate Limit Settings
// ============================================
define('VERIFICATION_RESEND_INTERVAL', 5);  // menit
define('RESET_PASSWORD_DAILY_LIMIT', 1);    // kali per hari

/**
 * Deteksi base URL secara dinamis
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    // Pastikan tidak ada trailing slash ganda
    $baseUrl = rtrim($protocol . '://' . $host . $scriptDir, '/');
    return $baseUrl;
}

/**
 * Buat instance PHPMailer yang sudah dikonfigurasi
 */
function createMailer() {
    $mail = new PHPMailer(true);
    
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Fix untuk Laragon/localhost: CA bundle tidak dikonfigurasi
    // Nonaktifkan verifikasi SSL certificate (HANYA untuk development lokal)
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true,
        ],
    ];

    $mail->setFrom(SMTP_USERNAME, SMTP_FROM_NAME);

    return $mail;
}

/**
 * Template email HTML
 */
function getEmailTemplate($title, $bodyContent) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    </head>
    <body style="margin:0;padding:0;background:#0f172a;font-family:\'Segoe UI\',Arial,sans-serif;">
        <div style="max-width:560px;margin:30px auto;background:#1e293b;border-radius:16px;border:1px solid #334155;overflow:hidden;">
            <!-- Header -->
            <div style="background:linear-gradient(135deg,#0ea5e9,#8b5cf6);padding:32px 24px;text-align:center;">
                <h1 style="margin:0;color:#fff;font-size:22px;font-weight:700;">' . $title . '</h1>
                <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:13px;">RS Sinar Kasih Tana Toraja</p>
            </div>
            <!-- Body -->
            <div style="padding:32px 28px;">
                ' . $bodyContent . '
            </div>
            <!-- Footer -->
            <div style="padding:20px 28px;border-top:1px solid #334155;text-align:center;">
                <p style="margin:0;color:#64748b;font-size:12px;">
                    &copy; ' . date('Y') . ' SIMRS Sinar Kasih — Email ini dikirim secara otomatis, mohon tidak membalas.
                </p>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Kirim email verifikasi akun
 */
function sendVerificationEmail($toEmail, $nama, $token) {
    try {
        $mail = createMailer();
        $mail->addAddress($toEmail, $nama);
        $mail->isHTML(true);
        $mail->Subject = 'Aktivasi Akun - SIMRS Sinar Kasih';

        $verifyUrl = getBaseUrl() . '/verify?token=' . urlencode($token);
        
        $bodyContent = '
            <p style="color:#f1f5f9;font-size:15px;line-height:1.7;margin:0 0 20px;">
                Halo <strong>' . htmlspecialchars($nama) . '</strong>,
            </p>
            <p style="color:#94a3b8;font-size:14px;line-height:1.7;margin:0 0 24px;">
                Terima kasih telah mendaftar di Sistem Informasi Rekam Medis RS Sinar Kasih. 
                Silakan klik tombol di bawah untuk mengaktifkan akun Anda:
            </p>
            <div style="text-align:center;margin:28px 0;">
                <a href="' . $verifyUrl . '" 
                   style="display:inline-block;background:linear-gradient(135deg,#10b981,#059669);color:#fff;
                          text-decoration:none;padding:14px 36px;border-radius:10px;font-weight:600;
                          font-size:15px;box-shadow:0 4px 14px rgba(16,185,129,0.3);">
                    <span style="margin-right:8px;">✓</span> Aktivasi Akun Saya
                </a>
            </div>
            <p style="color:#64748b;font-size:13px;line-height:1.6;margin:20px 0 0;">
                Atau salin link berikut ke browser Anda:<br>
                <span style="color:#38bdf8;word-break:break-all;">' . $verifyUrl . '</span>
            </p>
            <div style="background:#0f172a;border-radius:10px;padding:16px;margin-top:24px;border:1px solid #334155;">
                <p style="color:#f59e0b;font-size:13px;margin:0;">
                    ⚠️ <strong>Penting:</strong> Link ini hanya berlaku satu kali. 
                    Jika link sudah tidak aktif, Anda dapat meminta kirim ulang dari halaman login.
                </p>
            </div>';

        $mail->Body = getEmailTemplate('Aktivasi Akun Anda', $bodyContent);
        $mail->AltBody = "Halo $nama, aktivasi akun Anda dengan membuka link: $verifyUrl";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        $GLOBALS['mailer_last_error'] = $e->getMessage();
        error_log("Gagal kirim email verifikasi: " . $e->getMessage());
        return false;
    }
}

/**
 * Kirim email reset password
 */
function sendResetPasswordEmail($toEmail, $nama, $token) {
    try {
        $mail = createMailer();
        $mail->addAddress($toEmail, $nama);
        $mail->isHTML(true);
        $mail->Subject = 'Reset Password - SIMRS Sinar Kasih';

        $resetUrl = getBaseUrl() . '/reset-password?token=' . urlencode($token);
        
        $bodyContent = '
            <p style="color:#f1f5f9;font-size:15px;line-height:1.7;margin:0 0 20px;">
                Halo <strong>' . htmlspecialchars($nama) . '</strong>,
            </p>
            <p style="color:#94a3b8;font-size:14px;line-height:1.7;margin:0 0 24px;">
                Kami menerima permintaan untuk mereset password akun Anda. 
                Klik tombol di bawah untuk membuat password baru:
            </p>
            <div style="text-align:center;margin:28px 0;">
                <a href="' . $resetUrl . '" 
                   style="display:inline-block;background:linear-gradient(135deg,#0ea5e9,#0284c7);color:#fff;
                          text-decoration:none;padding:14px 36px;border-radius:10px;font-weight:600;
                          font-size:15px;box-shadow:0 4px 14px rgba(14,165,233,0.3);">
                    <span style="margin-right:8px;">🔑</span> Reset Password Saya
                </a>
            </div>
            <p style="color:#64748b;font-size:13px;line-height:1.6;margin:20px 0 0;">
                Atau salin link berikut ke browser Anda:<br>
                <span style="color:#38bdf8;word-break:break-all;">' . $resetUrl . '</span>
            </p>
            <div style="background:#0f172a;border-radius:10px;padding:16px;margin-top:24px;border:1px solid #334155;">
                <p style="color:#ef4444;font-size:13px;margin:0 0 8px;">
                    ⚠️ <strong>Peringatan:</strong>
                </p>
                <ul style="color:#94a3b8;font-size:13px;margin:0;padding-left:20px;line-height:1.8;">
                    <li>Link ini berlaku selama <strong style="color:#f1f5f9;">1 jam</strong> saja.</li>
                    <li>Permintaan reset password hanya dapat dilakukan <strong style="color:#f1f5f9;">1x per hari</strong>.</li>
                    <li>Jika Anda tidak merasa meminta reset, abaikan email ini.</li>
                </ul>
            </div>';

        $mail->Body = getEmailTemplate('Reset Password', $bodyContent);
        $mail->AltBody = "Halo $nama, reset password Anda dengan membuka link: $resetUrl (berlaku 1 jam)";

        $mail->send();
        return true;
    } catch (Exception $e) {
        $GLOBALS['mailer_last_error'] = $e->getMessage();
        error_log("Gagal kirim email reset: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate token acak
 */
function generateToken() {
    return bin2hex(random_bytes(32));
}
