<?php
$page_title = $page_title ?? 'BookMyShine - Sistem Janji Temu Pembersihan Kereta';
$active_nav = $active_nav ?? '';
$base_path = $base_path ?? '';
$load_lottie = $load_lottie ?? false;

$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? '';
$user_name = $_SESSION['name'] ?? ($user_role === 'admin' ? 'Admin' : 'Pelanggan');
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>style.css">
    <?php if ($load_lottie): ?>
    <script type="module" src="https://cdn.jsdelivr.net/npm/@dotlottie/player-component@latest/dist/dotlottie-player.mjs"></script>
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a href="<?php echo $base_path . ($user_role === 'admin' ? 'admin/dashboard.php' : ($is_logged_in ? 'dashboard.php' : 'index.php')); ?>" class="brand-logo">
            <img src="<?php echo $base_path; ?>assets/logo-bookmyshine.svg" alt="" aria-hidden="true" class="brand-logo-svg">
            <span class="brand-text">BookMyShine</span>
        </a>

        <nav class="nav-links" aria-label="Navigasi Utama">
            <?php if ($is_logged_in && $user_role === 'admin'): ?>
                <a href="<?php echo $base_path; ?>admin/dashboard.php" class="<?php echo $active_nav === 'home' ? 'active' : ''; ?>">Utama</a>
                <a href="<?php echo $base_path; ?>admin/services.php" class="<?php echo $active_nav === 'services' ? 'active' : ''; ?>">Perkhidmatan</a>
                <a href="<?php echo $base_path; ?>admin/appointments.php" class="<?php echo $active_nav === 'appointments' ? 'active' : ''; ?>">Senarai Janji Temu</a>
                <a href="<?php echo $base_path; ?>admin/customers.php" class="<?php echo $active_nav === 'customers' ? 'active' : ''; ?>">Pelanggan</a>
            <?php elseif ($is_logged_in): ?>
                <a href="<?php echo $base_path; ?>dashboard.php" class="<?php echo $active_nav === 'home' ? 'active' : ''; ?>">Utama</a>
                <a href="<?php echo $base_path; ?>index.php#perkhidmatan" class="<?php echo $active_nav === 'services' ? 'active' : ''; ?>">Perkhidmatan</a>
                <a href="<?php echo $base_path; ?>booking.php" class="<?php echo $active_nav === 'booking' ? 'active' : ''; ?>">Borang Janji Temu</a>
                <a href="<?php echo $base_path; ?>appointments.php" class="<?php echo $active_nav === 'appointments' ? 'active' : ''; ?>">Senarai Janji Temu</a>
            <?php else: ?>
                <a href="<?php echo $base_path; ?>index.php" class="<?php echo $active_nav === 'home' ? 'active' : ''; ?>">Utama</a>
                <a href="<?php echo $base_path; ?>index.php#perkhidmatan" class="<?php echo $active_nav === 'services' ? 'active' : ''; ?>">Perkhidmatan</a>
                <a href="<?php echo $base_path; ?>register.php" class="<?php echo $active_nav === 'register' ? 'active' : ''; ?>">Daftar Pelanggan</a>
                <a href="<?php echo $base_path; ?>login.php" class="<?php echo $active_nav === 'login' ? 'active' : ''; ?>">Log Masuk</a>
            <?php endif; ?>
        </nav>

        <?php if ($is_logged_in): ?>
        <div class="header-user">
            <span class="user-pill">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <span><?php echo htmlspecialchars($user_name); ?></span>
                <span class="user-pill-role">&middot; <?php echo htmlspecialchars($user_role === 'admin' ? 'admin' : 'pelanggan'); ?></span>
            </span>
            <a href="<?php echo $base_path; ?>logout.php" class="icon-logout-btn" title="Log Keluar" aria-label="Log Keluar">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </a>
        </div>
        <?php endif; ?>
    </div>
</header>
<main class="main-content">
