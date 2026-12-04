<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Tolak akses selain POST atau jika delete_id kosong
    if($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['delete_id'])) {
        header('Location: index.php');
        exit;
    }

    // Muat koneksi dan class User
    require_once("../../config/connection.php");
    require_once("../../class/User.php");

    $user_model = new User($db_mahjong->getConnection());
    $delete_id  = trim($_POST['delete_id']);

    // Proses hapus user lewat method delete()
    try {
        $result = $user_model->delete($delete_id, $_SESSION['user_id'] ?? '');
        if($result['success']) {
            $_SESSION['notif'] = 'User berhasil dihapus.';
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