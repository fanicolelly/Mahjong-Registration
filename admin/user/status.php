<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Tolak akses selain POST atau jika user_id / aksi kosong
    if($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['user_id']) || empty($_POST['aksi'])) {
        header('Location: index.php');
        exit;
    }

    $user_id = trim($_POST['user_id']);
    $aksi    = trim($_POST['aksi']);

    // Tolak jika aksi bukan nonaktifkan atau aktifkan
    if($aksi !== 'nonaktifkan' && $aksi !== 'aktifkan') {
        header('Location: index.php');
        exit;
    }

    // Muat koneksi dan class User
    require_once("../../config/connection.php");
    require_once("../../class/User.php");

    $user_model = new User($db_mahjong->getConnection());

    // Proses ubah status user lewat method class User
    try {
        if($aksi === 'nonaktifkan') {
            $result = $user_model->nonaktifkan($user_id, $_SESSION['user_id'] ?? '');
        } else {
            $result = $user_model->aktifkan($user_id);
        }

        if($result['success']) {
            $_SESSION['notif'] = $result['message'];
        } else {
            $_SESSION['notif_error'] = $result['message'];
        }
    } catch(PDOException $e) {
        $_SESSION['notif_error'] = 'Terjadi kesalahan, silakan coba lagi.';
    }

    // Output: kembali ke halaman daftar user
    header('Location: index.php');
    exit;
?>