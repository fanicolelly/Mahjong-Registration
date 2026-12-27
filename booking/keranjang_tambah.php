<?php
    /**
     * Proses Tambah Jadwal ke Keranjang (booking/keranjang_tambah.php)
     * ---------------------------------------------------------------
     * Mendukung:
     * 1. Request AJAX (JSON body atau header Accept: application/json / X-Requested-With) -> balas JSON
     * 2. Request POST form biasa -> simpan ke $_SESSION['booking_cart'] lalu redirect ke keranjang.php
     *
     * Format input yang didukung:
     * - Banyak meja/grup: items = [ { id_meja, tanggal, id_waktu: ['W001','W002'] }, ... ]
     * - Satu meja/grup  : id_meja, tanggal, id_waktu (array/koma) atau waktu_mulai + durasi
     */
    date_default_timezone_set('Asia/Jakarta');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Deteksi apakah request menginginkan respon JSON (AJAX)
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

    if (!function_exists('kirim_respon_tambah')) {
        function kirim_respon_tambah($isAjax, $success, $message, $extra = [], $httpCode = 200)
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
                header('Location: keranjang.php');
            } else {
                $_SESSION['notif_error'] = $message;
                header('Location: form.php');
            }
            exit;
        }
    }

    if (empty($_SESSION['user_id'])) {
        if ($isAjax) {
            kirim_respon_tambah(true, false, 'Silakan login terlebih dahulu.', [], 401);
        }
        header('Location: ../login.php?pesan=harus_login');
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        kirim_respon_tambah($isAjax, false, 'Metode request tidak valid.', [], 405);
    }

    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");
    require_once("api_libur.php");

    // Baca input JSON atau form POST
    $rawBody = file_get_contents('php://input');
    $input   = $_POST;
    if ($rawBody !== '' && stripos($contentType, 'application/json') !== false) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }

    // Normalisasi ke daftar item: [ ['id_meja' => ..., 'tanggal' => ..., 'id_waktu' => [...]], ... ]
    $requestedItems = [];
    if (!empty($input['items']) && is_array($input['items'])) {
        $requestedItems = $input['items'];
    } elseif (!empty($input['id_meja']) && !empty($input['tanggal'])) {
        $requestedItems[] = [
            'id_meja'     => $input['id_meja'],
            'tanggal'     => $input['tanggal'],
            'id_waktu'    => $input['id_waktu'] ?? [],
            'waktu_mulai' => $input['waktu_mulai'] ?? '',
            'durasi'      => $input['durasi'] ?? 0,
        ];
    }

    if (empty($requestedItems)) {
        kirim_respon_tambah($isAjax, false, 'Pilih meja, tanggal, dan minimal 1 slot jam terlebih dahulu.', [], 400);
    }

    if (!isset($_SESSION['booking_cart']) || !is_array($_SESSION['booking_cart'])) {
        $_SESSION['booking_cart'] = [];
    }

    $today         = date('Y-m-d');
    $max_date      = (new DateTime($today))->modify('+13 days')->format('Y-m-d');
    $hari_singkat  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $bulan_singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    try {
        $conn          = $db_mahjong->getConnection();
        $meja_model    = new Meja($conn);
        $booking_model = new Booking($conn);

        $semua_waktu = $booking_model->getAllWaktu();
        $map_waktu   = [];
        $map_mulai   = [];
        foreach ($semua_waktu as $slot) {
            $map_waktu[$slot['id_waktu']]                  = $slot;
            $map_mulai[substr($slot['waktu_mulai'], 0, 5)] = $slot;
        }

        $jumlah_slot_ditambah = 0;
        $pending_updates      = [];

        foreach ($requestedItems as $req) {
            if (!is_array($req)) {
                continue;
            }

            $id_meja = trim((string) ($req['id_meja'] ?? ''));
            $tanggal = trim((string) ($req['tanggal'] ?? ''));

            if ($id_meja === '' || $tanggal === '') {
                kirim_respon_tambah($isAjax, false, 'Data meja atau tanggal tidak lengkap.', [], 400);
            }

            // Validasi tanggal (hari ini s/d 2 minggu ke depan)
            $parsed = DateTime::createFromFormat('Y-m-d', $tanggal);
            if (!$parsed || $parsed->format('Y-m-d') !== $tanggal || $tanggal < $today || $tanggal > $max_date) {
                kirim_respon_tambah($isAjax, false, 'Tanggal booking tidak valid atau melewati batas 2 minggu.', [], 400);
            }

            // Cek meja & status Active
            $meja = $meja_model->getById($id_meja);
            if (!$meja || empty($meja['bisa_dibooking'])) {
                kirim_respon_tambah($isAjax, false, 'Meja tidak ditemukan atau sedang tidak tersedia untuk dibooking.', [], 400);
            }

            // Susun daftar id_waktu
            $raw_ids = $req['id_waktu'] ?? [];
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
            } elseif (!empty($req['waktu_mulai']) && !empty($req['durasi'])) {
                $mulai_awal = substr(trim((string) $req['waktu_mulai']), 0, 5);
                $durasi     = (int) $req['durasi'];
                if ($durasi < 1 || $durasi > 12 || !isset($map_mulai[$mulai_awal])) {
                    kirim_respon_tambah($isAjax, false, 'Jam mulai atau durasi tidak valid.', [], 400);
                }
                $jam_dt = DateTime::createFromFormat('H:i', $mulai_awal);
                for ($i = 0; $i < $durasi; $i++) {
                    $key_jam = $jam_dt->format('H:i');
                    if (!isset($map_mulai[$key_jam])) {
                        kirim_respon_tambah($isAjax, false, 'Durasi melebihi jam operasional (10:00 - 22:00).', [], 400);
                    }
                    $chosen_ids[] = $map_mulai[$key_jam]['id_waktu'];
                    $jam_dt->modify('+1 hour');
                }
            }

            $chosen_ids = array_values(array_unique($chosen_ids));
            if (empty($chosen_ids)) {
                kirim_respon_tambah($isAjax, false, 'Pilih minimal 1 slot jam yang valid.', [], 400);
            }

            // Cek bentrok dengan booking yang sudah tersimpan di database
            $placeholders = implode(',', array_fill(0, count($chosen_ids), '?'));
            $sqlCek = "SELECT db.id_waktu
                       FROM detail_booking db
                       JOIN booking b ON db.id_booking = b.id_booking
                       WHERE b.id_meja = ? AND b.tanggal_booking = ? AND db.id_waktu IN ({$placeholders})";
            $stmtCek = $conn->prepare($sqlCek);
            $stmtCek->execute(array_merge([$id_meja, $tanggal], $chosen_ids));
            $bentrok_ids = $stmtCek->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($bentrok_ids)) {
                $jam_bentrok = [];
                foreach ($bentrok_ids as $bid) {
                    if (isset($map_waktu[$bid])) {
                        $jam_bentrok[] = substr($map_waktu[$bid]['waktu_mulai'], 0, 5) . ' - ' . substr($map_waktu[$bid]['waktu_selesai'], 0, 5);
                    }
                }
                kirim_respon_tambah(
                    $isAjax,
                    false,
                    'Jadwal pada ' . $meja['nama_meja'] . ' sudah dibooking orang lain (' . implode(', ', $jam_bentrok) . ').',
                    ['bentrok' => true, 'slot_bentrok' => $bentrok_ids],
                    409
                );
            }

            // Format label tanggal & info hari libur
            $w             = (int) $parsed->format('w');
            $d             = (int) $parsed->format('j');
            $m             = (int) $parsed->format('n');
            $y             = $parsed->format('Y');
            $tanggal_label = $hari_singkat[$w] . ', ' . $d . ' ' . $bulan_singkat[$m] . ' ' . $y;
            $info_libur    = cek_info_tanggal_libur($tanggal);

            $slots_prepared = [];
            foreach ($chosen_ids as $wid) {
                $s  = $map_waktu[$wid];
                $jm = substr($s['waktu_mulai'], 0, 5);
                $js = substr($s['waktu_selesai'], 0, 5);
                $slots_prepared[$wid] = [
                    'id_waktu'      => $s['id_waktu'],
                    'waktu_mulai'   => $jm,
                    'waktu_selesai' => $js,
                    'label'         => $jm . ' - ' . $js,
                ];
            }

            $key = $id_meja . '|' . $tanggal;
            $pending_updates[$key] = [
                'key'           => $key,
                'id_meja'       => $meja['id_meja'],
                'nama_meja'     => $meja['nama_meja'],
                'tanggal'       => $tanggal,
                'tanggal_label' => $tanggal_label,
                'harga_per_jam' => (float) $meja['harga'],
                'is_weekend'    => $info_libur['is_weekend'],
                'is_holiday'    => $info_libur['is_holiday'],
                'holiday_name'  => $info_libur['holiday_name'],
                'slots'         => $slots_prepared,
            ];
        }

        // Gabungkan ke $_SESSION['booking_cart'] setelah semua item lolos validasi
        foreach ($pending_updates as $key => $newGroup) {
            if (!isset($_SESSION['booking_cart'][$key])) {
                $slots = array_values($newGroup['slots']);
                usort($slots, function ($a, $b) {
                    return strcmp($a['waktu_mulai'], $b['waktu_mulai']);
                });
                $newGroup['slots'] = $slots;
                $_SESSION['booking_cart'][$key] = $newGroup;
                $jumlah_slot_ditambah += count($slots);
            } else {
                // Perbarui harga terbaru dari DB & gabungkan slot tanpa duplikasi
                $_SESSION['booking_cart'][$key]['nama_meja']     = $newGroup['nama_meja'];
                $_SESSION['booking_cart'][$key]['harga_per_jam'] = $newGroup['harga_per_jam'];
                $_SESSION['booking_cart'][$key]['tanggal_label'] = $newGroup['tanggal_label'];
                $_SESSION['booking_cart'][$key]['is_weekend']    = $newGroup['is_weekend'];
                $_SESSION['booking_cart'][$key]['is_holiday']    = $newGroup['is_holiday'];
                $_SESSION['booking_cart'][$key]['holiday_name']  = $newGroup['holiday_name'];

                $existing_ids = array_column($_SESSION['booking_cart'][$key]['slots'], 'id_waktu');
                foreach ($newGroup['slots'] as $slot) {
                    if (!in_array($slot['id_waktu'], $existing_ids, true)) {
                        $_SESSION['booking_cart'][$key]['slots'][] = $slot;
                        $existing_ids[] = $slot['id_waktu'];
                        $jumlah_slot_ditambah++;
                    }
                }
                usort($_SESSION['booking_cart'][$key]['slots'], function ($a, $b) {
                    return strcmp($a['waktu_mulai'], $b['waktu_mulai']);
                });
            }
        }

        // Hitung ringkasan keranjang terbaru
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

        $pesan = $jumlah_slot_ditambah > 0
            ? $jumlah_slot_ditambah . ' slot jam berhasil ditambahkan ke keranjang.'
            : 'Slot yang dipilih sudah ada di dalam keranjang.';

        kirim_respon_tambah($isAjax, true, $pesan, [
            'added_slots'        => $jumlah_slot_ditambah,
            'total_slots'        => $total_slots,
            'grand_total'        => $grand_total,
            'grand_total_format' => 'Rp ' . number_format($grand_total, 0, ',', '.'),
            'cart'               => $cart_list,
        ]);
    } catch (PDOException $e) {
        kirim_respon_tambah($isAjax, false, 'Terjadi kesalahan saat memproses keranjang.', [], 500);
    }
?>
