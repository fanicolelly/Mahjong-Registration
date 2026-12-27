<?php
    /**
     * Proses Pembayaran & Notifikasi Sukses (booking/bayar.php)
     * ---------------------------------------------------------
     * - POST: Validasi form checkout & keranjang, lalu simpan seluruh booking
     *         beserta detail_booking ke database dalam 1 transaksi atomik
     *         dengan status 'SB002' (confirmed / Lunas).
     *         Setelah berhasil, keranjang dikosongkan dan redirect (PRG) ke
     *         bayar.php?sukses=1 untuk menampilkan bukti & notifikasi sukses.
     * - GET (?sukses=1): Tampilkan notifikasi pembayaran berhasil dan struk digital.
     */
    date_default_timezone_set('Asia/Jakarta');

    require_once("../includes/auth_check.php");
    wajib_login('../');

    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");
    require_once("api_libur.php");

    $prefix    = '../';
    $user_name = $_SESSION['nama'] ?? '';
    $user_role = $_SESSION['role'] ?? 'customer';
    $user_id   = $_SESSION['user_id'] ?? '';

    $label_metode_map = [
        'qris'             => 'QRIS',
        'transfer_bca'     => 'Transfer Bank / VA BCA',
        'transfer_mandiri' => 'Transfer Bank / VA Mandiri',
        'ewallet'          => 'E-Wallet (GoPay / OVO / DANA)',
    ];

    // =========================================================================
    // A. PROSES SIMPAN BOOKING & PEMBAYARAN (POST)
    // =========================================================================
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $csrf_post    = (string) ($_POST['csrf_token'] ?? '');
        $csrf_session = (string) ($_SESSION['booking_csrf'] ?? '');

        if ($csrf_session === '' || !hash_equals($csrf_session, $csrf_post)) {
            $_SESSION['notif_error'] = 'Sesi checkout tidak valid atau sudah kadaluarsa. Silakan coba lagi.';
            header('Location: checkout.php');
            exit;
        }

        $nama_penyewa  = trim((string) ($_POST['nama_penyewa'] ?? ''));
        $email_penyewa = trim((string) ($_POST['email_penyewa'] ?? ''));
        $no_telp       = preg_replace('/\D/', '', (string) ($_POST['no_telp'] ?? ''));
        $catatan       = trim((string) ($_POST['catatan'] ?? ''));
        $metode_bayar  = trim((string) ($_POST['metode_bayar'] ?? ''));
        $setuju_aturan = !empty($_POST['setuju_aturan']);

        // Simpan input lama agar tidak hilang jika validasi gagal
        $_SESSION['checkout_old'] = [
            'nama_penyewa'  => $nama_penyewa,
            'email_penyewa' => $email_penyewa,
            'no_telp'       => (string) ($_POST['no_telp'] ?? ''),
            'catatan'       => $catatan,
            'metode_bayar'  => $metode_bayar,
        ];

        $cart = $_SESSION['booking_cart'] ?? [];
        if (empty($cart)) {
            $_SESSION['notif_error'] = 'Keranjang booking kosong. Silakan pilih jadwal terlebih dahulu.';
            header('Location: form.php');
            exit;
        }

        if ($nama_penyewa === '' || $no_telp === '') {
            $_SESSION['notif_error'] = 'Nama lengkap dan nomor WhatsApp/HP penyewa wajib diisi.';
            header('Location: checkout.php');
            exit;
        }

        if (strlen($no_telp) < 8 || strlen($no_telp) > 16) {
            $_SESSION['notif_error'] = 'Format nomor WhatsApp/HP tidak valid.';
            header('Location: checkout.php');
            exit;
        }

        if ($email_penyewa !== '' && !filter_var($email_penyewa, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['notif_error'] = 'Format email konfirmasi tidak valid.';
            header('Location: checkout.php');
            exit;
        }

        if (!isset($label_metode_map[$metode_bayar])) {
            $_SESSION['notif_error'] = 'Silakan pilih metode pembayaran yang valid.';
            header('Location: checkout.php');
            exit;
        }

        if (!$setuju_aturan) {
            $_SESSION['notif_error'] = 'Anda wajib menyetujui aturan & ketentuan booking sebelum membayar.';
            header('Location: checkout.php');
            exit;
        }

        $today    = date('Y-m-d');
        $max_date = (new DateTime($today))->modify('+13 days')->format('Y-m-d');

        try {
            $conn = $db_mahjong->getConnection();
            $conn->beginTransaction();

            // Ambil semua master waktu untuk validasi
            $all_waktu = $conn->query("SELECT * FROM waktu ORDER BY waktu_mulai ASC")->fetchAll();
            $map_waktu = [];
            foreach ($all_waktu as $wRow) {
                $map_waktu[$wRow['id_waktu']] = $wRow;
            }

            // Ambil nomor urut terakhir untuk id_booking & id_detail di dalam transaksi
            $lastBookingId = $conn->query("SELECT id_booking FROM booking ORDER BY LENGTH(id_booking) DESC, id_booking DESC LIMIT 1")->fetchColumn();
            $nextBookingNo = $lastBookingId ? ((int) substr($lastBookingId, 1)) + 1 : 1;

            $lastDetailId = $conn->query("SELECT id_detail FROM detail_booking ORDER BY LENGTH(id_detail) DESC, id_detail DESC LIMIT 1")->fetchColumn();
            $nextDetailNo = $lastDetailId ? ((int) substr($lastDetailId, 1)) + 1 : 1;

            $stmtMeja = $conn->prepare("SELECT id_meja, nama_meja, harga, id_status_meja FROM meja WHERE id_meja = ? LIMIT 1");
            $stmtInsertBooking = $conn->prepare("INSERT INTO booking (id_booking, id_user, id_meja, tanggal_booking, id_status_book) VALUES (?, ?, ?, ?, ?)");
            $stmtInsertDetail  = $conn->prepare("INSERT INTO detail_booking (id_detail, id_booking, id_waktu, harga_per_jam) VALUES (?, ?, ?, ?)");

            $saved_bookings = [];
            $grand_total    = 0.0;
            $total_slots    = 0;

            foreach ($cart as $item) {
                $id_meja = trim((string) ($item['id_meja'] ?? ''));
                $tanggal = trim((string) ($item['tanggal'] ?? ''));
                $slots   = $item['slots'] ?? [];

                if ($id_meja === '' || $tanggal === '' || empty($slots)) {
                    continue;
                }

                // Validasi rentang tanggal
                if ($tanggal < $today || $tanggal > $max_date) {
                    $conn->rollBack();
                    $_SESSION['notif_error'] = 'Terdapat tanggal booking di luar batas 2 minggu.';
                    header('Location: keranjang.php');
                    exit;
                }

                // Validasi meja masih Active
                $stmtMeja->execute([$id_meja]);
                $meja = $stmtMeja->fetch();
                if (!$meja || $meja['id_status_meja'] !== 'SM001') {
                    $conn->rollBack();
                    $_SESSION['notif_error'] = 'Meja ' . ($item['nama_meja'] ?? $id_meja) . ' sedang tidak tersedia untuk dibooking.';
                    header('Location: keranjang.php');
                    exit;
                }

                // Validasi semua id_waktu ada di master waktu & unik
                $slot_ids = [];
                foreach ($slots as $s) {
                    $wid = $s['id_waktu'] ?? '';
                    if ($wid !== '' && isset($map_waktu[$wid])) {
                        $slot_ids[] = $wid;
                    }
                }
                $slot_ids = array_values(array_unique($slot_ids));
                if (empty($slot_ids)) {
                    $conn->rollBack();
                    $_SESSION['notif_error'] = 'Slot waktu tidak valid.';
                    header('Location: keranjang.php');
                    exit;
                }

                // Cek ulang bentrok (mencegah race condition saat 2 user checkout bersamaan)
                $placeholders = implode(',', array_fill(0, count($slot_ids), '?'));
                $sqlCek = "SELECT db.id_waktu
                           FROM detail_booking db
                           JOIN booking b ON db.id_booking = b.id_booking
                           WHERE b.id_meja = ? AND b.tanggal_booking = ? AND db.id_waktu IN ({$placeholders})
                           FOR UPDATE";
                $stmtCek = $conn->prepare($sqlCek);
                $stmtCek->execute(array_merge([$id_meja, $tanggal], $slot_ids));
                if ($stmtCek->fetch()) {
                    $conn->rollBack();
                    $_SESSION['notif_error'] = 'Maaf, salah satu slot pada ' . $meja['nama_meja'] . ' baru saja dibooking pengguna lain. Silakan pilih slot lain.';
                    header('Location: keranjang.php');
                    exit;
                }

                // Insert ke `booking` dengan status SB002 = confirmed (Lunas)
                $id_booking = 'B' . str_pad($nextBookingNo, 3, '0', STR_PAD_LEFT);
                $nextBookingNo++;
                $stmtInsertBooking->execute([$id_booking, $user_id, $id_meja, $tanggal, 'SB002']);

                // Insert setiap slot ke `detail_booking` dengan harga resmi dari DB
                $harga_per_jam = (float) $meja['harga'];
                $slot_labels   = [];
                foreach ($slot_ids as $wid) {
                    $id_detail = 'D' . str_pad($nextDetailNo, 3, '0', STR_PAD_LEFT);
                    $nextDetailNo++;
                    $stmtInsertDetail->execute([$id_detail, $id_booking, $wid, $harga_per_jam]);

                    $jm = substr($map_waktu[$wid]['waktu_mulai'], 0, 5);
                    $js = substr($map_waktu[$wid]['waktu_selesai'], 0, 5);
                    $slot_labels[] = $jm . ' - ' . $js;
                }
                sort($slot_labels);

                $durasi       = count($slot_ids);
                $subtotal     = $durasi * $harga_per_jam;
                $total_slots += $durasi;
                $grand_total += $subtotal;
                $info_libur   = cek_info_tanggal_libur($tanggal);

                $saved_bookings[] = [
                    'id_booking'    => $id_booking,
                    'id_meja'       => $id_meja,
                    'nama_meja'     => $meja['nama_meja'],
                    'tanggal'       => $tanggal,
                    'tanggal_label' => $item['tanggal_label'] ?? $tanggal,
                    'is_holiday'    => $info_libur['is_holiday'],
                    'holiday_name'  => $info_libur['holiday_name'],
                    'harga_per_jam' => $harga_per_jam,
                    'durasi'        => $durasi,
                    'subtotal'      => $subtotal,
                    'slots'         => $slot_labels,
                ];
            }

            if (empty($saved_bookings)) {
                $conn->rollBack();
                $_SESSION['notif_error'] = 'Tidak ada jadwal yang dapat disimpan.';
                header('Location: keranjang.php');
                exit;
            }

            $conn->commit();

            // Simpan bukti pembayaran di session untuk halaman notifikasi sukses
            $kode_bayar = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $_SESSION['last_booking_receipt'] = [
                'kode_pembayaran'   => $kode_bayar,
                'waktu_pembayaran'  => date('d M Y, H:i') . ' WIB',
                'status_pembayaran' => 'Lunas',
                'status_booking'    => 'Confirmed (SB002)',
                'metode_kode'       => $metode_bayar,
                'metode_label'      => $label_metode_map[$metode_bayar],
                'nama_penyewa'      => $nama_penyewa,
                'email_penyewa'     => $email_penyewa,
                'no_telp'           => $no_telp,
                'catatan'           => $catatan,
                'bookings'          => $saved_bookings,
                'total_slots'       => $total_slots,
                'grand_total'       => $grand_total,
            ];

            // Kosongkan keranjang, input lama, dan putar token CSRF
            unset($_SESSION['booking_cart'], $_SESSION['checkout_old']);
            $_SESSION['booking_csrf'] = bin2hex(random_bytes(16));
            $_SESSION['notif']        = 'Pembayaran berhasil! Booking Anda telah Lunas dan terkonfirmasi.';

            header('Location: bayar.php?sukses=1');
            exit;
        } catch (PDOException $e) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            $_SESSION['notif_error'] = 'Gagal menyimpan booking dan pembayaran. Silakan coba lagi.';
            header('Location: checkout.php');
            exit;
        }
    }

    // =========================================================================
    // B. HALAMAN NOTIFIKASI PEMBAYARAN BERHASIL & BUKTI BOOKING (GET)
    // =========================================================================
    $receipt = $_SESSION['last_booking_receipt'] ?? null;
    if (!$receipt || empty($_GET['sukses'])) {
        header('Location: form.php');
        exit;
    }

    $notif_message = $_SESSION['notif'] ?? '';
    if ($notif_message !== '') {
        unset($_SESSION['notif']);
    }

    $judul_halaman = 'Pembayaran Berhasil - Mahjong House';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <?php include($prefix . 'includes/tailwind.php'); ?>
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="font-body bg-ivory text-burgundy">

    <!-- Toast Notifikasi Pembayaran Berhasil -->
    <?php if ($notif_message !== '') { ?>
        <div class="toast-container print:hidden">
            <div id="toastNotification" class="toast">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-check toast-icon"></i>
                    <span><?php echo htmlspecialchars($notif_message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <button type="button" id="toastCloseBtn" class="toast-close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    <?php } ?>

    <!-- NAVBAR -->
    <header class="navbar-wrapper print:hidden">
        <div class="container">
            <nav class="navbar">
                <a href="<?php echo $prefix; ?>index.php" class="brand">
                    <img src="<?php echo $prefix; ?>assets/img/logo.svg" alt="Logo Mahjong House" class="brand-icon">
                    <span>Mahjong <span class="gold">House</span></span>
                </a>

                <div class="nav-menu-container" id="navMenuContainer">
                    <ul class="nav-menu">
                        <li><a href="<?php echo $prefix; ?>index.php" class="nav-link">Home</a></li>
                        <li><a href="<?php echo $prefix; ?>tutorial.php" class="nav-link">Tutorial</a></li>
                        <li><a href="form.php" class="nav-link active">Booking</a></li>
                        <li><a href="<?php echo $prefix; ?>riwayat/index.php" class="nav-link">My Bookings</a></li>
                    </ul>

                    <div class="nav-actions">
                        <div class="user-dropdown">
                            <button type="button" class="user-toggle" id="userDropdownToggle">
                                <span class="user-avatar"><i class="fa-solid fa-user"></i></span>
                                <span>Hi, <?php echo htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </button>
                            <div class="dropdown-menu" id="userDropdownMenu">
                                <div class="dropdown-header">Akun Saya</div>
                                <?php if ($user_role === 'admin') { ?>
                                    <a href="<?php echo $prefix; ?>admin/dashboard.php" class="dropdown-item">
                                        <i class="fa-solid fa-gauge-high"></i> Dashboard Admin
                                    </a>
                                <?php } ?>
                                <a href="<?php echo $prefix; ?>profil.php" class="dropdown-item">
                                    <i class="fa-solid fa-id-card"></i> Profil
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="<?php echo $prefix; ?>logout.php" class="dropdown-item">
                                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="booking-nav-controls">
                    <a href="keranjang.php" class="booking-cart-btn" aria-label="Keranjang Booking">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="booking-cart-badge">0</span>
                    </a>
                    <button class="hamburger" id="navHamburger" aria-label="Menu navigasi">
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <main class="booking-main !pb-16">
        <div class="container max-w-3xl">

            <!-- Kartu Notifikasi Sukses & Struk Pembayaran -->
            <div class="bg-white border-2 border-gold rounded-2xl shadow-lg overflow-hidden">

                <!-- Header Sukses -->
                <div class="bg-burgundy text-ivory px-6 py-8 text-center border-b-2 border-gold">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-green-600/20 border-2 border-green-400 text-green-400 flex items-center justify-center text-3xl">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <h1 class="font-heading text-2xl md:text-3xl font-bold text-white mb-2">Pembayaran Berhasil!</h1>
                    <p class="text-sm text-beige max-w-md mx-auto">
                        Terima kasih, <strong class="text-gold"><?php echo htmlspecialchars(ucwords(strtolower($receipt['nama_penyewa'])), ENT_QUOTES, 'UTF-8'); ?></strong>.
                        Booking meja mahjong Anda telah tersimpan dan dikonfirmasi <strong>Lunas</strong>.
                    </p>
                    <div class="mt-4 inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-green-700/30 border border-green-400 text-green-300 text-xs font-bold uppercase tracking-wider">
                        <i class="fa-solid fa-circle-check"></i> Status: <?php echo htmlspecialchars($receipt['status_pembayaran'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>

                <!-- Detail Pembayaran -->
                <div class="p-6 md:p-8 space-y-6">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-ivory border border-gold/50 rounded-xl p-4 text-sm">
                        <div>
                            <div class="text-xs text-gray-500">Nomor Referensi Pembayaran</div>
                            <div class="font-bold text-burgundy mt-0.5"><?php echo htmlspecialchars($receipt['kode_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Waktu Pembayaran</div>
                            <div class="font-semibold text-burgundy mt-0.5"><?php echo htmlspecialchars($receipt['waktu_pembayaran'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Metode Pembayaran</div>
                            <div class="font-semibold text-burgundy mt-0.5"><?php echo htmlspecialchars($receipt['metode_label'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Kontak Penyewa</div>
                            <div class="font-semibold text-burgundy mt-0.5">
                                <?php echo htmlspecialchars($receipt['no_telp'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php if (!empty($receipt['email_penyewa'])) { ?>
                                    <span class="block text-xs font-normal text-gray-600"><?php echo htmlspecialchars($receipt['email_penyewa'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php } ?>
                            </div>
                        </div>
                        <?php if (!empty($receipt['catatan'])) { ?>
                            <div class="sm:col-span-2 pt-2 border-t border-gold/30">
                                <div class="text-xs text-gray-500">Catatan</div>
                                <div class="text-sm text-burgundy mt-0.5"><?php echo htmlspecialchars($receipt['catatan'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        <?php } ?>
                    </div>

                    <!-- Rincian Jadwal Booking -->
                    <div>
                        <h2 class="font-heading text-lg font-bold text-burgundy mb-3">Rincian Jadwal Meja</h2>
                        <div class="space-y-3">
                            <?php foreach ($receipt['bookings'] as $bk) { ?>
                                <div class="border border-gold/60 rounded-xl p-4 bg-white">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-gray-200">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded bg-burgundy text-gold text-xs font-bold">
                                                <?php echo htmlspecialchars($bk['id_booking'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <span class="font-heading text-base font-bold text-burgundy">
                                                <?php echo htmlspecialchars($bk['nama_meja'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </div>
                                        <div class="text-sm font-bold text-mahjong-red">
                                            Rp <?php echo number_format($bk['subtotal'], 0, ',', '.'); ?>
                                        </div>
                                    </div>

                                    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                                        <span><i class="fa-regular fa-calendar mr-1 text-mahjong-red"></i><?php echo htmlspecialchars($bk['tanggal_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span>&bull; <?php echo $bk['durasi']; ?> jam (&times; Rp <?php echo number_format($bk['harga_per_jam'], 0, ',', '.'); ?>)</span>
                                        <?php if (!empty($bk['is_holiday'])) { ?>
                                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-700 font-semibold">
                                                Libur: <?php echo htmlspecialchars($bk['holiday_name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php } ?>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5 mt-2.5">
                                        <?php foreach ($bk['slots'] as $labelSlot) { ?>
                                            <span class="px-2.5 py-1 rounded bg-ivory border border-gold/60 text-xs font-semibold text-burgundy">
                                                <i class="fa-regular fa-clock text-mahjong-red mr-1"></i><?php echo htmlspecialchars($labelSlot, ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php } ?>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="bg-beige/50 border border-gold rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="text-xs text-gray-600">Total Durasi: <?php echo $receipt['total_slots']; ?> jam</div>
                            <div class="text-sm font-bold text-burgundy">Total Pembayaran (Lunas)</div>
                        </div>
                        <div class="font-heading text-2xl md:text-3xl font-bold text-mahjong-red">
                            Rp <?php echo number_format($receipt['grand_total'], 0, ',', '.'); ?>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2 print:hidden">
                        <button type="button" onclick="window.print();" class="inline-flex items-center justify-center gap-2 px-5 h-11 rounded-md border border-gold bg-ivory hover:bg-beige text-burgundy text-sm font-semibold cursor-pointer transition">
                            <i class="fa-solid fa-print"></i> Cetak Bukti Booking
                        </button>
                        <a href="form.php" class="booking-btn-cart">
                            <i class="fa-solid fa-calendar-plus"></i> Booking Meja Lagi
                        </a>
                        <a href="<?php echo $prefix; ?>index.php" class="inline-flex items-center justify-center gap-2 px-5 h-11 rounded-md border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 text-sm font-semibold transition">
                            <i class="fa-solid fa-house"></i> Beranda
                        </a>
                    </div>

                    <p class="text-[11px] text-gray-500 text-center">
                        Tunjukkan ID Booking atau bukti ini kepada petugas di lokasi saat check-in (Jl. Boulevard No. 88, Pakuwon City, Surabaya).
                    </p>
                </div>
            </div>

        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer print:hidden">
        <div class="container">
            <h3 class="footer-heading">Hubungi Kami</h3>
            <div class="footer-contacts-wrap">
                <div class="footer-contact-row">
                    <i class="fa-solid fa-location-dot"></i>
                    <span>Jl. Boulevard No. 88, Pakuwon City, Surabaya, Jawa Timur 60112</span>
                </div>
                <div class="footer-contact-row">
                    <i class="fa-solid fa-phone"></i>
                    <span>WhatsApp: +62 812-3456-7890 | Telepon: (031) 5928888</span>
                </div>
                <div class="footer-contact-row">
                    <i class="fa-solid fa-envelope"></i>
                    <span>info@mahjonghouse.id</span>
                </div>
            </div>
        </div>
    </footer>

    <script src="<?php echo $prefix; ?>assets/js/home.js?v=<?php echo time(); ?>"></script>
</body>
</html>
