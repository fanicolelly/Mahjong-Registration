<?php
    /**
     * Proses Hapus Item Keranjang (booking/keranjang_hapus.php)
     * ---------------------------------------------------------
     * Mendukung:
     * 1. Hapus 1 slot jam tertentu  : key = 'M001|2026-12-27' & id_waktu = 'W001'
     * 2. Hapus 1 grup meja+tanggal  : key = 'M001|2026-12-27'
     * 3. Kosongkan seluruh keranjang: clear = 1 (atau aksi = 'kosongkan')
     *
     * Mendukung request AJAX (JSON) maupun POST/GET biasa (redirect ke keranjang.php).
     */
    date_default_timezone_set('Asia/Jakarta');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $acceptHdr   = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xRequested  = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $isAjax = (
        stripos($contentType, 'application/json') !== false ||
        stripos($acceptHdr, 'application/json') !== false ||
        strcasecmp($xRequested, 'XMLHttpRequest') === 0 ||
        isset($_POST['ajax']) ||
        isset($_GET['ajax'])
    );

    if (!function_exists('kirim_respon_hapus')) {
        function kirim_respon_hapus($isAjax, $success, $message, $extra = [], $httpCode = 200)
        {
            if ($isAjax) {
                http_response_code($httpCode);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array_merge([
                    'success' => $success,
                    'message' => $message,
                ], $extra));
                exit;
            }

            if ($success) {
                $_SESSION['notif'] = $message;
            } else {
                $_SESSION['notif_error'] = $message;
            }

            $redirect = trim((string) ($_POST['redirect'] ?? $_GET['redirect'] ?? 'keranjang.php'));
            // Batasi redirect hanya ke file lokal di folder booking agar aman
            $allowedRedirects = ['keranjang.php', 'form.php', 'checkout.php'];
            if (!in_array($redirect, $allowedRedirects, true)) {
                $redirect = 'keranjang.php';
            }

            header('Location: ' . $redirect);
            exit;
        }
    }

    if (empty($_SESSION['user_id'])) {
        if ($isAjax) {
            kirim_respon_hapus(true, false, 'Silakan login terlebih dahulu.', [], 401);
        }
        header('Location: ../login.php?pesan=harus_login');
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $jsonIn  = [];
    if ($rawBody !== '' && stripos($contentType, 'application/json') !== false) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $jsonIn = $decoded;
        }
    }
    $input = array_merge($_GET, $_POST, $jsonIn);

    if (!isset($_SESSION['booking_cart']) || !is_array($_SESSION['booking_cart'])) {
        $_SESSION['booking_cart'] = [];
    }

    $clear    = !empty($input['clear']) || (($input['aksi'] ?? '') === 'kosongkan');
    $key      = trim((string) ($input['key'] ?? ''));
    $id_waktu = trim((string) ($input['id_waktu'] ?? ''));
    $message  = 'Item tidak ditemukan di keranjang.';
    $success  = false;

    if ($clear) {
        $_SESSION['booking_cart'] = [];
        $success = true;
        $message = 'Keranjang booking berhasil dikosongkan.';
    } elseif ($key !== '' && isset($_SESSION['booking_cart'][$key])) {
        if ($id_waktu !== '') {
            // Hapus 1 slot jam dari grup tersebut
            $sisaSlots = [];
            $found     = false;
            foreach ($_SESSION['booking_cart'][$key]['slots'] as $slot) {
                if (($slot['id_waktu'] ?? '') === $id_waktu) {
                    $found = true;
                    continue;
                }
                $sisaSlots[] = $slot;
            }

            if ($found) {
                if (empty($sisaSlots)) {
                    unset($_SESSION['booking_cart'][$key]);
                } else {
                    $_SESSION['booking_cart'][$key]['slots'] = $sisaSlots;
                }
                $success = true;
                $message = 'Slot waktu berhasil dihapus dari keranjang.';
            } else {
                $message = 'Slot waktu tidak ditemukan di keranjang.';
            }
        } else {
            // Hapus seluruh grup meja + tanggal
            unset($_SESSION['booking_cart'][$key]);
            $success = true;
            $message = 'Jadwal meja berhasil dihapus dari keranjang.';
        }
    }

    // Hitung ulang ringkasan keranjang
    $total_slots = 0;
    $grand_total = 0.0;
    $cart_list   = [];
    foreach ($_SESSION['booking_cart'] as $item) {
        $count = count($item['slots']);
        $sub   = $count * (float) $item['harga_per_jam'];
        $total_slots += $count;
        $grand_total += $sub;
        $item['durasi_jam']      = $count;
        $item['subtotal']        = $sub;
        $item['subtotal_format'] = 'Rp ' . number_format($sub, 0, ',', '.');
        $cart_list[]             = $item;
    }

    kirim_respon_hapus($isAjax, $success, $message, [
        'total_slots'        => $total_slots,
        'grand_total'        => $grand_total,
        'grand_total_format' => 'Rp ' . number_format($grand_total, 0, ',', '.'),
        'cart'               => $cart_list,
    ], $success ? 200 : 404);
?>
