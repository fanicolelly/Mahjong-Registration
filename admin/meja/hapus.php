<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Tolak akses selain POST atau jika delete_id kosong
    if($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['delete_id'])) {
        header('Location: index.php');
        exit;
    }

    // Muat koneksi dan class Meja
    require_once("../../config/connection.php");
    require_once("../../class/Meja.php");

    $meja_model = new Meja($db_mahjong->getConnection());
    $delete_id  = trim($_POST['delete_id']);

    // Proses soft delete meja (mengubah status menjadi Inactive / SM002) lewat method delete()
    try {
        $result = $meja_model->delete($delete_id);
        if($result['success']) {
            $_SESSION['notif'] = $result['message'];
        } else {
            $_SESSION['notif_error'] = $result['message'];
        }
    } catch(PDOException $e) {
        $_SESSION['notif_error'] = 'Terjadi kesalahan, silakan coba lagi.';
    }

    // Output: kembali ke halaman daftar meja
    header('Location: index.php');
    exit;
?>
