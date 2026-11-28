<?php
    // Pelindung halaman: wajib_login() untuk halaman user, wajib_admin() khusus admin.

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