<?php
$role = getUserRole();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$lowStockCount = 0;
if ($role === 'admin' && isset($conn)) {
    $lsRes = $conn->query("SELECT COUNT(*) as total FROM obat WHERE stok < 10");
    if ($lsRes) {
        $lowStockCount = $lsRes->fetch_assoc()['total'];
    }
}
?>
<!-- Sidebar Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <button class="sidebar-close-mobile" onclick="closeSidebar()">
        <i class="fas fa-times"></i>
    </button>
    <div class="sidebar-header">
        <div class="sidebar-logo" style="width:50px; height:50px; background: transparent; border: none; align-items:center; justify-content:center;">
            <img src="../assets/image/logo.png" style="width: 100%; height: auto; object-fit: contain;" alt="Logo RS">
        </div>
        <div class="sidebar-brand">
            <h2>SIMRS</h2>
            <span>RS Sinar Kasih Tana Toraja</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-label">Menu Utama</div>
        <a href="dashboard" class="sidebar-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" onclick="closeSidebar()">
            <i class="fas fa-th-large"></i> Dashboard
        </a>

        <?php if ($role === 'admin'): ?>
            <div class="sidebar-label">Manajemen Data</div>
            <a href="staff" class="sidebar-link <?= $currentPage === 'staff' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-id-badge"></i> Data Staff
            </a>
            <a href="pasien" class="sidebar-link <?= $currentPage === 'pasien' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-users"></i> Data Pasien
            </a>
            <a href="dokter" class="sidebar-link <?= $currentPage === 'dokter' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-user-md"></i> Data Dokter
            </a>
            <a href="obat" class="sidebar-link <?= $currentPage === 'obat' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-pills"></i> Data Obat
                <?php if ($lowStockCount > 0): ?>
                <span class="badge" style="background: var(--danger); color: white; margin-left: auto; font-size: 0.65rem; padding: 2px 6px; border-radius: 10px;"><?= $lowStockCount ?> Stok Menipis</span>
                <?php endif; ?>
            </a>
            
            <div class="sidebar-label">Layanan Medis</div>
            <a href="rekam_medis" class="sidebar-link <?= $currentPage === 'rekam_medis' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-notes-medical"></i> Rekam Medis
            </a>
            <a href="resep" class="sidebar-link <?= $currentPage === 'resep' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-prescription-bottle-alt"></i> Resep Obat
            </a>

            <div class="sidebar-label">Laporan</div>
            <a href="laporan" class="sidebar-link <?= $currentPage === 'laporan' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-file-alt"></i> Laporan
            </a>

        <?php elseif ($role === 'dokter'): ?>
            <div class="sidebar-label">Layanan Medis</div>
            <a href="rekam_medis" class="sidebar-link <?= $currentPage === 'rekam_medis' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-notes-medical"></i> Rekam Medis
            </a>
            <a href="resep" class="sidebar-link <?= $currentPage === 'resep' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-prescription-bottle-alt"></i> Resep Obat
            </a>

            <div class="sidebar-label">Laporan</div>
            <a href="laporan" class="sidebar-link <?= $currentPage === 'laporan' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-file-alt"></i> Laporan
            </a>

        <?php elseif ($role === 'pasien'): ?>
            <div class="sidebar-label">Data Saya</div>
            <a href="rekam_medis" class="sidebar-link <?= $currentPage === 'rekam_medis' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-notes-medical"></i> Rekam Medis Saya
            </a>
            <a href="resep" class="sidebar-link <?= $currentPage === 'resep' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-prescription-bottle-alt"></i> Resep Obat Saya
            </a>

            <div class="sidebar-label">Laporan</div>
            <a href="laporan" class="sidebar-link <?= $currentPage === 'laporan' ? 'active' : '' ?>" onclick="closeSidebar()">
                <i class="fas fa-file-alt"></i> Laporan Saya
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="profil" style="text-decoration:none;" onclick="closeSidebar()">
            <div class="sidebar-user">
                <div class="sidebar-avatar"><?= $initials ?></div>
                <div class="sidebar-user-info">
                    <h4><?= htmlspecialchars($username) ?></h4>
                    <span><?= $role ?></span>
                </div>
            </div>
        </a>
        <a href="#" class="sidebar-link mt-2" style="color: var(--danger);" onclick="showLogoutModal(); closeSidebar(); return false;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- Logout Confirmation Modal -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal" style="max-width: 400px;">
        <div class="modal-body">
            <div class="confirm-modal-content">
                <div class="confirm-icon warning">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <h3>Konfirmasi Logout</h3>
                <p>Apakah Anda yakin ingin keluar dari sistem?</p>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: center;">
            <button class="btn btn-secondary" onclick="document.getElementById('logoutModal').classList.remove('active')">
                <i class="fas fa-times"></i> Batal
            </button>
            <a href="../logout" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> Ya, Logout
            </a>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left" style="display:flex; align-items:center;">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
                <p><?= $pageSubtitle ?? '' ?></p>
            </div>
        </div>
        <div class="topbar-right">
            <span class="badge badge-primary"><i class="fas fa-circle" style="font-size:6px"></i> <?= ucfirst($role) ?></span>
        </div>
    </div>
    <div class="content-area">
        <?php 
        $flash = getFlash();
        if ($flash): 
        ?>
        <div class="alert flash-toast" data-type="<?= $flash['type'] ?>" data-message="<?= htmlspecialchars($flash['message']) ?>" style="display:none;"></div>
        <?php endif; ?>
