<?php
require_once 'config/auth.php';
// If already logged in, they can stay here or we'll provide a button to Dashboard instead of Login.
$is_logged_in = isLoggedIn();
$role = $is_logged_in ? getUserRole() : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SIMRS Sinar Kasih - Sistem Informasi Rekam Medis Rumah Sakit">
    <title>SIMRS Sinar Kasih Tana Toraja</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary: #0284c7; /* Hospital Blue */
            --primary-light: #0ea5e9;
            --primary-dark: #0369a1;
            --secondary: #e0f2fe; /* Light Blue background */
            --accent: #38bdf8;
            --text-dark: #0f172a;
            --text-gray: #475569;
            --white: #ffffff;
            --glass-bg: rgba(255, 255, 255, 0.85);
            --glass-border: rgba(255, 255, 255, 0.4);
            --shadow-sm: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--glass-border);
            z-index: 1000;
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--primary-dark);
            font-weight: 700;
            font-size: 1.25rem;
        }

        .nav-brand i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .btn {
            padding: 0.5rem 1.25rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-outline {
            color: var(--primary);
            border: 1.5px solid var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
            border: 1.5px solid var(--primary);
            box-shadow: 0 4px 14px 0 rgba(2, 132, 199, 0.39);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(2, 132, 199, 0.4);
        }

        /* Hero Section */
        .hero {
            position: relative;
            padding: 180px 5% 120px;
            background: linear-gradient(135deg, var(--secondary) 0%, #ffffff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        /* Background Decorative Shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
            opacity: 0.6;
        }

        .shape-1 {
            width: 400px;
            height: 400px;
            background: #bae6fd; /* Soft Blue */
            top: -100px;
            right: -100px;
        }

        .shape-2 {
            width: 300px;
            height: 300px;
            background: #e0e7ff; /* Soft Indigo */
            bottom: -50px;
            left: -100px;
        }

        .hero-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            max-width: 1240px;
            margin: 0 auto;
            width: 100%;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .hero-content {
            max-width: 600px;
            animation: fadeUp 1s ease-out forwards;
        }

        .hero-image {
            position: relative;
            animation: fadeUp 1s ease-out forwards;
            animation-delay: 0.2s;
            opacity: 0;
            display: flex;
            justify-content: center;
        }

        .hero-img-wrapper {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: 6px solid var(--white);
            transform: perspective(1000px) rotateY(-8deg) translateX(10px);
            transition: all 0.5s ease;
            width: 100%;
            max-width: 550px;
        }

        .hero-img-wrapper:hover {
            transform: perspective(1000px) rotateY(0deg) translateX(0);
            box-shadow: 0 30px 60px -15px rgba(2, 132, 199, 0.3);
        }

        .hero-img-wrapper img {
            width: 100%;
            height: auto;
            display: block;
            object-fit: cover;
            aspect-ratio: 4/3;
        }

        .hero-tag {
            display: inline-block;
            padding: 6px 12px;
            background: var(--white);
            color: var(--primary);
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--secondary);
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.2;
            margin-bottom: 24px;
        }

        .hero h1 span {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            font-size: 1.15rem;
            color: var(--text-gray);
            margin-bottom: 40px;
            max-width: 550px;
            line-height: 1.7;
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
        }

        /* Features Section */
        .features {
            padding: 80px 5%;
            background: var(--white);
            position: relative;
            z-index: 1;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-header h2 {
            font-size: 2.25rem;
            color: var(--text-dark);
            margin-bottom: 16px;
        }

        .section-header p {
            color: var(--text-gray);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            background: var(--white);
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 40px 30px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
            border-color: transparent;
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: var(--secondary);
            color: var(--primary);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 24px;
            transition: all 0.3s ease;
        }

        .feature-card:hover .feature-icon {
            background: var(--primary);
            color: var(--white);
        }

        .feature-card h3 {
            font-size: 1.25rem;
            color: var(--text-dark);
            margin-bottom: 16px;
        }

        .feature-card p {
            color: var(--text-gray);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Footer */
        .footer {
            background: #0f172a;
            color: #cbd5e1;
            padding: 60px 5% 30px;
            border-top: 1px solid #1e293b;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto 40px;
        }

        .footer-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-desc {
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
            color: #94a3b8;
        }

        .footer-title {
            color: var(--white);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 2px;
            background: var(--primary);
        }

        .contact-list {
            list-style: none;
        }

        .contact-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 0.95rem;
            color: #94a3b8;
        }

        .contact-list i {
            color: var(--primary-light);
            margin-top: 4px;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #1e293b;
            font-size: 0.9rem;
            color: #64748b;
        }

        /* Animations */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsiveness */
        @media (max-width: 768px) {
            .d-none-mobile { display: none !important; }
            .d-none-desktop { display: block !important; }
            
            .navbar {
                padding: 1rem 5%;
                align-items: center; /* Kembali center agar seimbang dengan logo besar */
            }
            .nav-brand {
                align-items: center;
            }
            .nav-brand span {
                display: none; /* Hilang saat mobile */
            }
            .nav-brand i {
                font-size: 3rem; /* Membesarkan icon karena span hilang agar seimbang dengan tombol 2 baris */
            }
            .nav-links {
                flex-direction: column;
                gap: 8px;
                width: 100%;
                align-items: flex-end;
            }
            .nav-links .btn {
                width: 120px;
                justify-content: center;
                padding: 0.4rem 0.5rem;
                font-size: 0.8rem;
            }

            /* Hero on mobile */
            .hero {
                padding: 140px 5% 60px;
                min-height: auto;
            }
            .hero-container {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 50px;
            }
            .hero-content {
                margin: 0 auto;
            }
            .hero-img-wrapper {
                transform: none;
            }
            .hero-img-wrapper:hover {
                transform: none;
            }
            .hero h1 {
                font-size: 2.2rem;
                margin-bottom: 16px;
            }
            .hero p {
                font-size: 1rem;
                margin-bottom: 30px;
            }
            .hero-buttons {
                flex-direction: column; /* Menyusun ke bawah */
                gap: 12px;
            }
            .hero-buttons .btn {
                width: 100%;
                justify-content: center;
                padding: 0.8rem !important;
                font-size: 1rem !important;
            }

            /* Features & Footer */
            .features {
                padding: 50px 5%;
            }
            .section-header h2 {
                font-size: 1.8rem;
            }
            .section-header p {
                font-size: 0.95rem;
            }
            .feature-card {
                padding: 30px 20px;
            }
            .footer {
                padding: 40px 5% 20px;
            }
            .footer-grid {
                gap: 30px;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <a href="/" class="nav-brand">
            <img src="assets/image/logo+text.png" alt="Logo RS Sinar Kasih" style="height: 45px; width: auto; object-fit: contain;">
        </a>
        <div class="nav-links">
            <?php if ($is_logged_in): ?>
                <a href="<?= $role ?>/dashboard" class="btn btn-primary">
                    <i class="fas fa-columns"></i> Dashboard
                </a>
            <?php else: ?>
                <a href="login" class="btn btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </a>
                <a href="register" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Daftar
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="hero">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        
        <div class="hero-container">
            <div class="hero-content">
                <div class="hero-tag"><i class="fas fa-heartbeat"></i> Pelayanan Medis Terintegrasi</div>
                <h1>Sistem Informasi <span>Rekam Medis</span> Digital</h1>
                <p>Kelola data pasien, rekam medis, dan resep obat dengan cepat, aman, dan efisien untuk pelayanan kesehatan yang lebih maksimal di RS Sinar Kasih Tana Toraja.</p>
                <div class="hero-buttons">
                    <?php if ($is_logged_in): ?>
                        <a href="<?= $role ?>/dashboard" class="btn btn-primary btn-lg" style="padding: 0.75rem 2rem; font-size: 1rem;">
                            Akses Dashboard <i class="fas fa-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <a href="login" class="btn btn-primary btn-lg" style="padding: 0.75rem 2rem; font-size: 1rem;">
                            Masuk Sistem <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="#features" class="btn btn-outline btn-lg" style="padding: 0.75rem 2rem; font-size: 1rem;">
                            Pelajari Fitur
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="hero-image">
                <div class="hero-img-wrapper">
                    <img src="assets/image/rs.jpg" alt="RS Sinar Kasih Tana Toraja">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="section-header">
            <h2>Layanan & Fitur Unggulan</h2>
            <p>Berbagai kemudahan yang dihadirkan dalam satu platform terpadu untuk pasien, dokter, dan staf administrasi.</p>
        </div>
        
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-notes-medical"></i>
                </div>
                <h3>Rekam Medis Terekam</h3>
                <p>Seluruh riwayat pemeriksaan, diagnosa, dan tindakan medis tercatat secara sistematis dan mudah dicari berdasarkan nomor rekam medis maupun nama pasien.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-pills"></i>
                </div>
                <h3>Manajemen Resep Obat</h3>
                <p>Kemudahan bagi dokter untuk memberikan resep elektronik dan dapat langsung diakses oleh apotek maupun riwayat pasien bersangkutan dengan instan.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Keamanan Data Terjamin</h3>
                <p>Data medis dilindungi dengan sistem keamanan akses berbasis role. Hanya staf yang berwenang (Dokter, Admin, Pasien) yang dapat mengakses informasi.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-grid">
            <div class="footer-info">
                <div class="footer-logo">
                    <img src="assets/image/logo+text.png" alt="Logo RS" style="height: 55px; width: auto; max-width:100%; filter: brightness(0) invert(1);">
                </div>
                <p class="footer-desc">
                    Aplikasi Sistem Informasi Rumah Sakit Sinar Kasih Tana Toraja. Membantu digitalisasi data rekam medis untuk layanan yang lebih unggul.
                </p>
                <div style="display: flex; gap: 15px;">
                    <a href="#" style="color: #cbd5e1; font-size: 1.2rem;"><i class="fab fa-facebook"></i></a>
                    <a href="#" style="color: #cbd5e1; font-size: 1.2rem;"><i class="fab fa-instagram"></i></a>
                    <a href="#" style="color: #cbd5e1; font-size: 1.2rem;"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="footer-links">
                <h4 class="footer-title">Informasi Kontak</h4>
                <ul class="contact-list">
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span>
                            <strong>Alamat:</strong><br>
                            Jl. Placeholder No. 123,<br>
                            Tana Toraja, Sulawesi Selatan
                        </span>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        <span>
                            <strong>Telepon (IGD/CS):</strong><br>
                            (0423) 123456
                        </span>
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>
                        <span>
                            <strong>Email:</strong><br>
                            info@rssinarkasih.com
                        </span>
                    </li>
                </ul>
            </div>

            <div class="footer-links">
                <h4 class="footer-title">Akses Portal</h4>
                <ul class="contact-list">
                    <li><i class="fas fa-chevron-right" style="font-size:0.8rem; margin-top:6px;"></i> <a href="login" style="color:#94a3b8; text-decoration:none;">Portal Pasien</a></li>
                    <li><i class="fas fa-chevron-right" style="font-size:0.8rem; margin-top:6px;"></i> <a href="login" style="color:#94a3b8; text-decoration:none;">Portal Dokter</a></li>
                    <li><i class="fas fa-chevron-right" style="font-size:0.8rem; margin-top:6px;"></i> <a href="login" style="color:#94a3b8; text-decoration:none;">Portal Administrator</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; 2026 SIMRS RS Sinar Kasih Tana Toraja. All rights reserved.
        </div>
    </footer>

    <!-- Smooth Scrolling for anchor links -->
    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>
