<?php
    /**
     * AJAX Cek Jadwal & Hitung Harga (booking/cek_jadwal.php)
     * -------------------------------------------------------
     * Menerima request GET/POST (form-data atau JSON body):
     *   - id_meja     : ID meja (contoh: M001)
     *   - tanggal     : Tanggal booking format YYYY-MM-DD
     *   - id_waktu    : Array ID waktu (['W001','W002']) atau string dipisah koma ('W001,W002')
     *   - (opsional) waktu_mulai (HH:MM) + durasi (jam) sebagai alternatif pemilihan slot
     *
     * Mengembalikan JSON status ketersediaan (bentrok / tersedia), info hari libur,
     * daftar slot tervalidasi, dan total harga sesuai tarif meja di database.
     */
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
    require_once("api_libur.php");

    // Baca payload dari JSON body, POST, atau GET
    $rawBody = file_get_contents('php://input');
    $jsonIn  = [];
    if ($rawBody !== '' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $jsonIn = $decoded;
        }
    }
    $input = array_merge($_GET, $_POST, $jsonIn);

    $id_meja = trim((string) ($input['id_meja'] ?? ''));
    $tanggal = trim((string) ($input['tanggal'] ?? ''));

    // Validasi parameter wajib dasar
    if ($id_meja === '' || $tanggal === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Parameter meja dan tanggal wajib diisi.',
        ]);
        exit;
    }

    // Validasi format tanggal dan batas maksimal 2 minggu (14 hari) dari hari ini
    $today    = date('Y-m-d');
    $max_date = (new DateTime($today))->modify('+13 days')->format('Y-m-d');
    $parsed   = DateTime::createFromFormat('Y-m-d', $tanggal);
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
            'message' => 'Booking hanya tersedia mulai hari ini hingga 2 minggu ke depan.',
        ]);
        exit;
    }

    $hari_singkat  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $hari_panjang  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan_singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $bulan_panjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $w               = (int) $parsed->format('w');
    $d               = (int) $parsed->format('j');
    $m               = (int) $parsed->format('n');
    $y               = $parsed->format('Y');
    $tanggal_label   = $hari_singkat[$w] . ', ' . $d . ' ' . $bulan_singkat[$m] . ' ' . $y;
    $tanggal_lengkap = $hari_panjang[$w] . ', ' . $d . ' ' . $bulan_panjang[$m] . ' ' . $y;

    try {
        $conn          = $db_mahjong->getConnection();
        $meja_model    = new Meja($conn);
        $booking_model = new Booking($conn);

        // 1. Cek data meja & status aktif
        $meja = $meja_model->getById($id_meja);
        if (!$meja) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Meja tidak ditemukan.',
            ]);
            exit;
        }

        if (empty($meja['bisa_dibooking'])) {
            echo json_encode([
                'success'  => true,
                'tersedia' => false,
                'bentrok'  => true,
                'message'  => 'Meja berstatus ' . $meja['status_meja'] . ' sehingga tidak dapat dibooking.',
            ]);
            exit;
        }

        // 2. Ambil semua master slot waktu dari database
        $semua_waktu = $booking_model->getAllWaktu();
        $map_waktu   = [];
        $map_mulai   = [];
        foreach ($semua_waktu as $slot) {
            $map_waktu[$slot['id_waktu']]                 = $slot;
            $map_mulai[substr($slot['waktu_mulai'], 0, 5)] = $slot;
        }

        // 3. Kumpulkan list id_waktu dari input (array, string koma, atau waktu_mulai + durasi)
        $raw_ids = $input['id_waktu'] ?? [];
        if (is_string($raw_ids)) {
            $raw_ids = array_filter(array_map('trim', explode(',', $raw_ids)));
        } elseif (!is_array($raw_ids)) {
            $raw_ids = [];
        }

        $chosen_ids = [];
        if (!empty($raw_ids)) {
            foreach ($raw_ids as $wid) {
                $wid = trim((string) $wid);
                if ($wid !== '' && isset($map_waktu[$wid])) {
                    $chosen_ids[] = $wid;
                }
            }
        } elseif (!empty($input['waktu_mulai']) && !empty($input['durasi'])) {
            $mulai_awal = substr(trim((string) $input['waktu_mulai']), 0, 5);
            $durasi     = (int) $input['durasi'];
            if ($durasi < 1 || $durasi > 12 || !isset($map_mulai[$mulai_awal])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Jam mulai atau durasi bermain tidak valid.',
                ]);
                exit;
            }

            // Susun slot berurutan sesuai durasi jam
            $jam_dt = DateTime::createFromFormat('H:i', $mulai_awal);
            for ($i = 0; $i < $durasi; $i++) {
                $key_jam = $jam_dt->format('H:i');
                if (!isset($map_mulai[$key_jam])) {
                    echo json_encode([
                        'success'  => true,
                        'tersedia' => false,
                        'bentrok'  => true,
                        'message'  => 'Durasi melebihi jam operasional (10:00 - 22:00).',
                    ]);
                    exit;
                }
                $chosen_ids[] = $map_mulai[$key_jam]['id_waktu'];
                $jam_dt->modify('+1 hour');
            }
        }

        $chosen_ids = array_values(array_unique($chosen_ids));
        if (empty($chosen_ids)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Pilih minimal 1 slot jam waktu bermain.',
            ]);
            exit;
        }

        // 4. Urutkan slot berdasarkan waktu_mulai ASC
        $selected_slots = [];
        foreach ($chosen_ids as $wid) {
            $s  = $map_waktu[$wid];
            $jm = substr($s['waktu_mulai'], 0, 5);
            $js = substr($s['waktu_selesai'], 0, 5);
            $selected_slots[] = [
                'id_waktu'      => $s['id_waktu'],
                'waktu_mulai'   => $jm,
                'waktu_selesai' => $js,
                'label'         => $jm . ' - ' . $js,
            ];
        }
        usort($selected_slots, function ($a, $b) {
            return strcmp($a['waktu_mulai'], $b['waktu_mulai']);
        });

        // 5. Cek bentrok di database (`detail_booking` + `booking`)
        $placeholders = implode(',', array_fill(0, count($chosen_ids), '?'));
        $sqlCek = "SELECT db.id_waktu
                   FROM detail_booking db
                   JOIN booking b ON db.id_booking = b.id_booking
                   WHERE b.id_meja = ? AND b.tanggal_booking = ? AND db.id_waktu IN ({$placeholders})";
        $stmtCek = $conn->prepare($sqlCek);
        $stmtCek->execute(array_merge([$id_meja, $tanggal], $chosen_ids));
        $bentrok_ids = $stmtCek->fetchAll(PDO::FETCH_COLUMN);

        $slot_bentrok = [];
        foreach ($selected_slots as $s) {
            if (in_array($s['id_waktu'], $bentrok_ids, true)) {
                $slot_bentrok[] = $s;
            }
        }

        // 6. Cek apakah ada slot yang sudah berada di keranjang session user
        $cart_key           = $id_meja . '|' . $tanggal;
        $sudah_di_keranjang = [];
        if (!empty($_SESSION['booking_cart'][$cart_key]['slots'])) {
            $existing_ids = array_column($_SESSION['booking_cart'][$cart_key]['slots'], 'id_waktu');
            foreach ($selected_slots as $s) {
                if (in_array($s['id_waktu'], $existing_ids, true)) {
                    $sudah_di_keranjang[] = $s['label'];
                }
            }
        }

        // 7. Info hari libur dari API helper
        $info_libur = cek_info_tanggal_libur($tanggal);

        // 8. Hitung harga resmi dari database `meja.harga`
        $harga_per_jam = (float) $meja['harga'];
        $durasi_jam    = count($selected_slots);
        $total_harga   = $harga_per_jam * $durasi_jam;
        $bentrok       = !empty($slot_bentrok);

        if ($bentrok) {
            $label_bentrok = implode(', ', array_column($slot_bentrok, 'label'));
            $pesan = 'Jadwal bentrok! Slot berikut sudah dibooking: ' . $label_bentrok . '.';
        } elseif (!empty($sudah_di_keranjang)) {
            $pesan = 'Jadwal tersedia. Sebagian slot sudah ada di keranjang: ' . implode(', ', $sudah_di_keranjang) . '.';
        } else {
            $pesan = 'Jadwal tersedia dan siap ditambahkan ke keranjang.';
        }

        echo json_encode([
            'success'            => true,
            'tersedia'           => !$bentrok,
            'bentrok'            => $bentrok,
            'message'            => $pesan,
            'meja'               => [
                'id_meja'       => $meja['id_meja'],
                'nama_meja'     => $meja['nama_meja'],
                'harga_per_jam' => $harga_per_jam,
                'harga_format'  => 'Rp ' . number_format($harga_per_jam, 0, ',', '.'),
                'status_meja'   => $meja['status_meja'],
            ],
            'tanggal'            => $tanggal,
            'tanggal_label'      => $tanggal_label,
            'tanggal_lengkap'    => $tanggal_lengkap,
            'is_weekend'         => $info_libur['is_weekend'],
            'is_holiday'         => $info_libur['is_holiday'],
            'holiday_name'       => $info_libur['holiday_name'],
            'slots'              => $selected_slots,
            'slot_bentrok'       => $slot_bentrok,
            'sudah_di_keranjang' => $sudah_di_keranjang,
            'durasi_jam'         => $durasi_jam,
            'harga_per_jam'      => $harga_per_jam,
            'total_harga'        => $total_harga,
            'total_harga_format' => 'Rp ' . number_format($total_harga, 0, ',', '.'),
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memeriksa jadwal. Silakan coba lagi.',
        ]);
    }
?>
