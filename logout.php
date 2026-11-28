<?php
    // Proses logout
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Baca role dulu sebelum session dihapus agar tahu harus redirect ke login admin atau customer
    $role_lama = $_SESSION['role'] ?? '';

    // Hapus semua session
    session_unset();
    session_destroy();

    // Kembali ke halaman login sesuai role
    header('Location: ' . ($role_lama == 'admin' ? 'admin/login.php' : 'login.php'));
    exit;
?>