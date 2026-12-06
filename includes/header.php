<?php
    // Mulai session jika belum aktif
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Nilai default variabel halaman
    $prefix        = $prefix        ?? '';
    $judul_halaman = $judul_halaman ?? 'Mahjong House';
    $halaman_aktif = $halaman_aktif ?? '';
    $html_class    = $html_class    ?? '';
    $body_class    = $body_class    ?? 'font-body';

    // Cek status login user dari session
    $is_login  = isset($_SESSION['user_id']);
    $user_name = $is_login && isset($_SESSION['nama']) ? $_SESSION['nama'] : '';
    $user_role = $is_login && isset($_SESSION['role']) ? $_SESSION['role'] : 'customer';

    // Ambil notifikasi session lalu hapus agar tampil satu kali
    $notif_message = isset($_SESSION['notif']) ? $_SESSION['notif'] : null;
    if($notif_message) {
        unset($_SESSION['notif']);
    }

    // Tentukan URL booking dan riwayat berdasarkan status login
    $booking_url     = $is_login ? $prefix . 'booking/form.php' : $prefix . 'login.php?pesan=harus_login';
    $my_bookings_url = $is_login ? $prefix . 'riwayat/index.php' : $prefix . 'login.php?pesan=harus_login';
?>
<!DOCTYPE html>
<html lang="id"<?php echo $html_class !== '' ? ' class="' . htmlspecialchars($html_class, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8'); ?></title>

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
<body class="<?php echo htmlspecialchars($body_class, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Notifikasi toast -->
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

    <!-- Navbar -->
    <header class="navbar-wrapper">
        <div class="container">
            <nav class="navbar">
                <!-- Logo brand -->
                <a href="<?php echo $prefix; ?>index.php" class="brand">
                    <img src="<?php echo $prefix; ?>assets/img/logo.svg" alt="Logo Mahjong House" class="brand-icon">
                    <span>Mahjong <span class="gold">House</span></span>
                </a>

                <!-- Tombol hamburger mobile -->
                <button class="hamburger" id="navHamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <!-- Menu navigasi -->
                <div class="nav-menu-container" id="navMenuContainer">
                    <ul class="nav-menu">
                        <li><a href="<?php echo $prefix; ?>index.php" class="nav-link<?php echo $halaman_aktif === 'home' ? ' active' : ''; ?>">Home</a></li>
                        <li><a href="<?php echo $prefix; ?>tutorial.php" class="nav-link<?php echo $halaman_aktif === 'tutorial' ? ' active' : ''; ?>">Tutorial</a></li>
                        <li><a href="<?php echo $booking_url; ?>" class="nav-link<?php echo $halaman_aktif === 'booking' ? ' active' : ''; ?>">Booking</a></li>
                        <li><a href="<?php echo $my_bookings_url; ?>" class="nav-link<?php echo $halaman_aktif === 'riwayat' ? ' active' : ''; ?>">My Bookings</a></li>
                    </ul>

                    <div class="nav-actions">
                        <?php if(!$is_login) { ?>
                            <!-- Belum login -->
                            <a href="<?php echo $prefix; ?>login.php" class="btn-nav-login">Login</a>
                            <a href="<?php echo $prefix; ?>register.php" class="btn-nav-signup">Sign Up</a>
                        <?php } else { ?>
                            <!-- Sudah login -->
                            <div class="user-dropdown">
                                <button type="button" class="user-toggle" id="userDropdownToggle">
                                    <span class="user-avatar">
                                        <i class="fa-solid fa-user"></i>
                                    </span>
                                    <span>Hi, <?php echo htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <i class="fa-solid fa-chevron-down text-xs"></i>
                                </button>
                                <div class="dropdown-menu" id="userDropdownMenu">
                                    <div class="dropdown-header">Akun Saya</div>
                                    <?php if($user_role === 'admin') { ?>
                                        <a href="<?php echo $prefix; ?>admin/dashboard.php" class="dropdown-item">
                                            <i class="fa-solid fa-gauge-high"></i> Dashboard Admin
                                        </a>
                                    <?php } ?>
                                    <a href="<?php echo $prefix; ?>profil.php" class="dropdown-item">
                                        <i class="fa-solid fa-id-card"></i> Profil
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo $prefix; ?>logout.php" class="dropdown-item">
                                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                                    </a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Content body -->
    <main>
