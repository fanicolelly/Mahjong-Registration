<?php
    // Pelindung halaman: wajib_login() untuk halaman user, wajib_admin() khusus admin.
    // Parameter $prefix: '' untuk halaman di root, '../' untuk halaman di dalam satu subfolder (admin/, booking/, riwayat/).
    // Pakai require_once dan panggil di baris paling atas sebelum ada output HTML.
    // Halaman di root:      require_once("includes/auth_check.php"); wajib_login();
    // Halaman di subfolder: require_once("../includes/auth_check.php"); wajib_admin('../');

    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Cek sudah login atau belum
    function wajib_login($prefix = '') {
        if(empty($_SESSION['user_id'])) {
            header('Location: ' . $prefix . 'login.php?pesan=harus_login');
            exit;
        }
    }

    // Cek login dan pastikan role admin
    function wajib_admin($prefix = '') {
        wajib_login($prefix);
        if(($_SESSION['role'] ?? '') !== 'admin') {
            header('Location: ' . $prefix . 'index.php');
            exit;
        }
    }
?>