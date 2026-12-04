<?php
    // Ambil pesan sukses dan error dari flash session, lalu hapus agar tampil sekali saja
    $notif_message = $_SESSION['notif'] ?? '';
    if($notif_message !== '') {
        unset($_SESSION['notif']);
    }

    $notif_error = $_SESSION['notif_error'] ?? '';
    if($notif_error !== '') {
        unset($_SESSION['notif_error']);
    }

    $admin_nama = $_SESSION['nama'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8'); ?> - Admin Mahjong House</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <?php include($prefix . 'includes/tailwind.php'); ?>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="font-body bg-ivory text-gray-800">

    <!-- Notifikasi toast sukses -->
    <?php if(!empty($notif_message)) { ?>
        <div class="toast-container">
            <div id="toastNotification" class="toast">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-check toast-icon"></i>
                    <span><?php echo htmlspecialchars($notif_message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <button type="button" id="toastCloseBtn" class="toast-close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    <?php } ?>

    <!-- Navbar admin -->
    <header class="navbar-wrapper">
        <div class="container">
            <nav class="navbar">
                <!-- Logo brand -->
                <a href="<?php echo $prefix; ?>admin/dashboard.php" class="brand">
                    <img src="<?php echo $prefix; ?>assets/img/logo.svg" alt="Logo Mahjong House" class="brand-icon">
                    <span>Mahjong <span class="gold">House</span></span>
                    <span class="adm-nav-tag">Admin</span>
                </a>

                <!-- Tombol hamburger mobile -->
                <button class="hamburger" id="navHamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <!-- Menu navigasi admin -->
                <div class="nav-menu-container" id="navMenuContainer">
                    <ul class="nav-menu">
                        <li><a href="<?php echo $prefix; ?>admin/dashboard.php" class="nav-link<?php echo $halaman_aktif === 'dashboard' ? ' active' : ''; ?>">Dashboard</a></li>
                        <li><a href="<?php echo $prefix; ?>admin/user/index.php" class="nav-link<?php echo $halaman_aktif === 'user' ? ' active' : ''; ?>">Manajemen User</a></li>
                        <!-- Halaman Manajemen Meja dikerjakan anggota lain dan belum tersedia -->
                        <li><a href="<?php echo $prefix; ?>admin/meja/index.php" class="nav-link<?php echo $halaman_aktif === 'meja' ? ' active' : ''; ?>">Manajemen Meja</a></li>
                        <!-- Tambahkan menu admin baru di bawah baris ini jika diperlukan -->
                    </ul>

                    <!-- Dropdown akun admin -->
                    <div class="nav-actions">
                        <div class="user-dropdown">
                            <button type="button" class="user-toggle" id="userDropdownToggle">
                                <span class="user-avatar">
                                    <i class="fa-solid fa-user-shield"></i>
                                </span>
                                <span>Hi, <?php echo htmlspecialchars($admin_nama, ENT_QUOTES, 'UTF-8'); ?></span>
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </button>
                            <div class="dropdown-menu" id="userDropdownMenu">
                                <div class="dropdown-header">Akun Admin</div>
                                <a href="<?php echo $prefix; ?>index.php" class="dropdown-item">
                                    <i class="fa-solid fa-globe"></i> Lihat Website
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="<?php echo $prefix; ?>logout.php" class="dropdown-item">
                                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Content body -->
    <main class="adm-main">
        <div class="container">
            <!-- Kotak pesan error flash -->
            <?php if(!empty($notif_error)) { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($notif_error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>
