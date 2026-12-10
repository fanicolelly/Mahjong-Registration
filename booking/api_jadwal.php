<?php
    // API JSON untuk mengambil daftar tanggal (maksimal 2 minggu dari hari ini) & ketersediaan jadwal tiap meja
    date_default_timezone_set('Asia/Jakarta');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Silakan login terlebih dahulu.',
        ]);
        exit;
    }

    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");

    $hari_singkat  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $hari_panjang  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan_singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $bulan_panjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $today    = date('Y-m-d');
    $max_date = (new DateTime($today))->modify('+13 days')->format('Y-m-d');
    $tanggal  = trim($_GET['tanggal'] ?? $today);

    // Validasi format tanggal YYYY-MM-DD dan batas maksimal 2 minggu (14 hari) dari hari ini
    $parsed = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$parsed || $parsed->format('Y-m-d') !== $tanggal) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Format tanggal tidak valid.',
        ]);
        exit;
    }

    if ($tanggal < $today || $tanggal > $max_date) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Booking hanya tersedia untuk 2 minggu ke depan dari hari ini.',
        ]);
        exit;
    }

    $w = (int) $parsed->format('w');
    $d = (int) $parsed->format('j');
    $m = (int) $parsed->format('n');
    $y = $parsed->format('Y');

    $tanggal_label   = $hari_singkat[$w] . ', ' . $d . ' ' . $bulan_singkat[$m] . ' ' . $y;
    $tanggal_lengkap = $hari_panjang[$w] . ', ' . $d . ' ' . $bulan_panjang[$m] . ' ' . $y;

    // Susun seluruh 14 hari (Minggu 1 = indeks 0..6, Minggu 2 = indeks 7..13)
    $today_dt    = new DateTime($today);
    $quick_dates = [];
    for ($i = 0; $i < 14; $i++) {
        $cur = clone $today_dt;
        $cur->modify('+' . $i . ' days');
        $iso = $cur->format('Y-m-d');
        $cw  = (int) $cur->format('w');
        $cd  = (int) $cur->format('j');
        $cm  = (int) $cur->format('n');
        $cy  = $cur->format('Y');

        $quick_dates[] = [
            'iso'    => $iso,
            'hari'   => ($iso === $today) ? 'Hari Ini' : $hari_singkat[$cw],
            'tgl'    => $cd . ' ' . $bulan_singkat[$cm],
            'label'  => $hari_singkat[$cw] . ', ' . $cd . ' ' . $bulan_singkat[$cm] . ' ' . $cy,
            'week'   => ($i < 7) ? 0 : 1,
            'active' => ($iso === $tanggal),
        ];
    }

    try {
        $conn          = $db_mahjong->getConnection();
        $meja_model    = new Meja($conn);
        $booking_model = new Booking($conn);

        $daftar_meja  = $meja_model->getVisibleForCustomer();
        $ketersediaan = [];

        foreach ($daftar_meja as $meja) {
            if (empty($meja['bisa_dibooking'])) {
                continue;
            }
            $slots    = $booking_model->getAvailableWaktu($meja['id_meja'], $tanggal);
            $slot_map = [];
            foreach ($slots as $slot) {
                $slot_map[$slot['id_waktu']] = (bool) $slot['tersedia'];
            }
            $ketersediaan[$meja['id_meja']] = $slot_map;
        }

        echo json_encode([
            'success'         => true,
            'today'           => $today,
            'max_date'        => $max_date,
            'tanggal'         => $tanggal,
            'tanggal_label'   => $tanggal_label,
            'tanggal_lengkap' => $tanggal_lengkap,
            'quick_dates'     => $quick_dates,
            'ketersediaan'    => $ketersediaan,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memuat jadwal untuk tanggal tersebut.',
        ]);
    }
