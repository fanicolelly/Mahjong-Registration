<?php
    /**
     * Halaman Keranjang Booking (booking/keranjang.php)
     * -------------------------------------------------
     * Menampilkan seluruh jadwal meja yang telah dipilih dari form booking,
     * memvalidasi ulang ketersediaan slot & harga terbaru dari database,
     * serta memungkinkan pengguna menghapus slot/item atau lanjut ke checkout.
     */
    date_default_timezone_set('Asia/Jakarta');

    require_once("../includes/auth_check.php");
    wajib_login('../');

    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");
    require_once("api_libur.php");

    $prefix        = '../';
    $judul_halaman = 'Keranjang Booking - Mahjong House';
    $halaman_aktif = 'booking';

    // Ambil flash notification sukses & error
    $notif_message = $_SESSION['notif'] ?? '';
    if ($notif_message !== '') {
        unset($_SESSION['notif']);
    }
    $notif_error = $_SESSION['notif_error'] ?? '';
    if ($notif_error !== '') {
        unset($_SESSION['notif_error']);
    }

    $user_name = $_SESSION['nama'] ?? '';
    $user_role = $_SESSION['role'] ?? 'customer';

    $cart       = $_SESSION['booking_cart'] ?? [];
    $items_view = [];
    $total_slot = 0;
    $grand_total = 0.0;
    $ada_masalah = false;
    $error_db    = '';

    $today    = date('Y-m-d');
    $max_date = (new DateTime($today))->modify('+13 days')->format('Y-m-d');

    try {
        $conn       = $db_mahjong->getConnection();
        $meja_model = new Meja($conn);

        foreach ($cart as $key => $item) {
            $id_meja = $item['id_meja'] ?? '';
            $tanggal = $item['tanggal'] ?? '';
            $slots   = $item['slots'] ?? [];
            if ($id_meja === '' || $tanggal === '' || empty($slots)) {
                unset($_SESSION['booking_cart'][$key]);
                continue;
            }

            $meja = $meja_model->getById($id_meja);
            $meja_aktif = ($meja && !empty($meja['bisa_dibooking']));
            $tanggal_valid = ($tanggal >= $today && $tanggal <= $max_date);

            // Perbarui harga dan nama meja dari DB agar selalu akurat
            $harga_per_jam = $meja ? (float) $meja['harga'] : (float) ($item['harga_per_jam'] ?? 0);
            $nama_meja     = $meja ? $meja['nama_meja'] : ($item['nama_meja'] ?? $id_meja);

            $_SESSION['booking_cart'][$key]['harga_per_jam'] = $harga_per_jam;
            $_SESSION['booking_cart'][$key]['nama_meja']     = $nama_meja;

            // Cek bentrok terbaru di database
            $slot_ids    = array_column($slots, 'id_waktu');
            $bentrok_ids = [];
            if (!empty($slot_ids)) {
                $placeholders = implode(',', array_fill(0, count($slot_ids), '?'));
                $sqlCek = "SELECT db.id_waktu
                           FROM detail_booking db
                           JOIN booking b ON db.id_booking = b.id_booking
                           WHERE b.id_meja = ? AND b.tanggal_booking = ? AND db.id_waktu IN ({$placeholders})";
                $stmtCek = $conn->prepare($sqlCek);
                $stmtCek->execute(array_merge([$id_meja, $tanggal], $slot_ids));
                $bentrok_ids = $stmtCek->fetchAll(PDO::FETCH_COLUMN);
            }

            $masalah_item = [];
            if (!$meja_aktif) {
                $masalah_item[] = 'Meja sedang tidak aktif / dalam perawatan.';
                $ada_masalah    = true;
            }
            if (!$tanggal_valid) {
                $masalah_item[] = 'Tanggal booking sudah lewat atau melewati batas 2 minggu.';
                $ada_masalah    = true;
            }
            if (!empty($bentrok_ids)) {
                $masalah_item[] = 'Sebagian slot sudah dibooking pengguna lain. Hapus slot yang ditandai untuk melanjutkan.';
                $ada_masalah    = true;
            }

            // Cek info hari libur
            $info_libur = cek_info_tanggal_libur($tanggal);

            $slots_view = [];
            foreach ($slots as $slot) {
                $is_bentrok = in_array($slot['id_waktu'], $bentrok_ids, true);
                $slot['bentrok'] = $is_bentrok;
                $slots_view[]    = $slot;
            }

            $durasi   = count($slots_view);
            $subtotal = $durasi * $harga_per_jam;

            $total_slot  += $durasi;
            $grand_total += $subtotal;

            $items_view[] = [
                'key'           => $key,
                'id_meja'       => $id_meja,
                'nama_meja'     => $nama_meja,
                'tanggal'       => $tanggal,
                'tanggal_label' => $item['tanggal_label'] ?? $tanggal,
                'harga_per_jam' => $harga_per_jam,
                'durasi'        => $durasi,
                'subtotal'      => $subtotal,
                'is_weekend'    => $info_libur['is_weekend'],
                'is_holiday'    => $info_libur['is_holiday'],
                'holiday_name'  => $info_libur['holiday_name'],
                'slots'         => $slots_view,
                'masalah'       => $masalah_item,
            ];
        }
    } catch (PDOException $e) {
        $error_db = 'Terjadi kesalahan saat memeriksa ketersediaan jadwal.';
    }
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

    <?php if ($notif_message !== '') { ?>
        <div class="toast-container">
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
    <header class="navbar-wrapper">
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
                        <span class="booking-cart-badge"><?php echo $total_slot; ?></span>
                    </a>
                    <button class="hamburger" id="navHamburger" aria-label="Menu navigasi">
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <main class="booking-main">
        <div class="container">

            <!-- Judul Halaman + Breadcrumb langkah -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div class="booking-page-head !mb-0">
                    <div class="booking-page-icon">
                        <i class="fa-solid fa-cart-shopping"></i>
                    </div>
                    <div>
                        <h1 class="booking-page-title">Keranjang Booking</h1>
                        <p class="booking-page-subtitle">Periksa kembali jadwal meja yang dipilih sebelum lanjut ke pembayaran.</p>
                    </div>
                </div>

                <!-- Indikator Langkah Booking -->
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <a href="form.php" class="px-3 py-1.5 rounded-full bg-beige text-burgundy hover:bg-gold transition">1. Pilih Jadwal</a>
                    <i class="fa-solid fa-chevron-right text-gray-400"></i>
                    <span class="px-3 py-1.5 rounded-full bg-mahjong-red text-white border border-gold">2. Keranjang</span>
                    <i class="fa-solid fa-chevron-right text-gray-400"></i>
                    <span class="px-3 py-1.5 rounded-full bg-gray-200 text-gray-500">3. Checkout</span>
                </div>
            </div>

            <?php if ($notif_error !== '') { ?>
                <div class="auth-error-box">
                    <span><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo htmlspecialchars($notif_error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <?php if ($error_db !== '') { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <?php if ($ada_masalah) { ?>
                <div class="auth-error-box">
                    <span><i class="fa-solid fa-triangle-exclamation mr-2"></i>Beberapa jadwal di keranjang mengalami perubahan atau sudah dibooking orang lain. Silakan hapus jadwal yang bermasalah terlebih dahulu sebelum checkout.</span>
                </div>
            <?php } ?>

            <?php if (empty($items_view)) { ?>
                <div class="bg-white border border-gold/60 rounded-xl p-10 text-center shadow-sm">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-beige text-mahjong-red flex items-center justify-center text-2xl">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>
                    <h2 class="font-heading text-xl font-bold text-burgundy mb-2">Keranjang Booking Masih Kosong</h2>
                    <p class="text-sm text-gray-600 mb-6">Silakan pilih tanggal, meja, dan slot jam bermain terlebih dahulu.</p>
                    <a href="form.php" class="booking-btn-cart">
                        <i class="fa-solid fa-calendar-plus"></i> Pilih Meja &amp; Jadwal
                    </a>
                </div>
            <?php } else { ?>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

                    <!-- Daftar Item Keranjang -->
                    <div class="lg:col-span-2 flex flex-col gap-4">
                        <?php foreach ($items_view as $item) { ?>
                            <section class="bg-white border <?php echo !empty($item['masalah']) ? 'border-red-500' : 'border-gold/70'; ?> rounded-xl p-5 md:p-6 shadow-sm">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 pb-4 border-b border-gold/40">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="font-heading text-xl font-bold text-burgundy">
                                                <?php echo htmlspecialchars($item['nama_meja'], ENT_QUOTES, 'UTF-8'); ?>
                                            </h2>
                                            <span class="booking-table-id"><?php echo htmlspecialchars($item['id_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs text-gray-600">
                                            <span><i class="fa-regular fa-calendar mr-1 text-mahjong-red"></i><?php echo htmlspecialchars($item['tanggal_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php if ($item['is_holiday']) { ?>
                                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">
                                                    Libur Nasional: <?php echo htmlspecialchars($item['holiday_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php } elseif ($item['is_weekend']) { ?>
                                                <span class="px-2 py-0.5 rounded-full bg-beige text-burgundy font-semibold">Akhir Pekan</span>
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="flex items-center sm:flex-col sm:items-end justify-between gap-2">
                                        <div class="font-heading text-lg font-bold text-mahjong-red">
                                            Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                        </div>
                                        <form method="POST" action="keranjang_hapus.php">
                                            <input type="hidden" name="key" value="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="redirect" value="keranjang.php">
                                            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 hover:text-red-800 cursor-pointer" onclick="return confirm('Hapus seluruh jadwal meja ini dari keranjang?');">
                                                <i class="fa-solid fa-trash-can"></i> Hapus Meja
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <?php if (!empty($item['masalah'])) { ?>
                                    <div class="mt-3 p-3 rounded-lg bg-red-50 border border-red-300 text-xs text-red-800 space-y-1">
                                        <?php foreach ($item['masalah'] as $msg) { ?>
                                            <div><i class="fa-solid fa-circle-exclamation mr-1"></i><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>

                                <div class="mt-4">
                                    <div class="text-xs font-semibold text-gray-600 mb-2">
                                        Slot Waktu Dipilih (<?php echo $item['durasi']; ?> jam &times; Rp <?php echo number_format($item['harga_per_jam'], 0, ',', '.'); ?>)
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($item['slots'] as $slot) { ?>
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold border <?php echo !empty($slot['bentrok']) ? 'bg-red-50 border-red-500 text-red-700' : 'bg-ivory border-gold text-burgundy'; ?>">
                                                <i class="fa-regular fa-clock <?php echo !empty($slot['bentrok']) ? 'text-red-600' : 'text-mahjong-red'; ?>"></i>
                                                <span><?php echo htmlspecialchars($slot['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php if (!empty($slot['bentrok'])) { ?>
                                                    <span class="text-[10px] font-bold uppercase">(Bentrok)</span>
                                                <?php } ?>
                                                <form method="POST" action="keranjang_hapus.php" class="inline">
                                                    <input type="hidden" name="key" value="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="id_waktu" value="<?php echo htmlspecialchars($slot['id_waktu'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="redirect" value="keranjang.php">
                                                    <button type="submit" class="ml-1 text-red-500 hover:text-red-700 cursor-pointer" title="Hapus slot <?php echo htmlspecialchars($slot['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>
                            </section>
                        <?php } ?>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <a href="form.php" class="inline-flex items-center gap-2 px-4 h-11 rounded-md border border-gold bg-white text-burgundy hover:bg-beige text-sm font-semibold transition">
                                <i class="fa-solid fa-plus"></i> Tambah Jadwal Lain
                            </a>

                            <form method="POST" action="keranjang_hapus.php">
                                <input type="hidden" name="clear" value="1">
                                <input type="hidden" name="redirect" value="keranjang.php">
                                <button type="submit" class="inline-flex items-center gap-2 px-4 h-11 rounded-md border border-red-300 bg-white text-red-600 hover:bg-red-50 text-sm font-semibold cursor-pointer transition" onclick="return confirm('Kosongkan seluruh keranjang booking?');">
                                    <i class="fa-solid fa-trash"></i> Kosongkan Keranjang
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Ringkasan Pembayaran -->
                    <aside class="bg-white border border-gold rounded-xl p-6 shadow-sm lg:sticky lg:top-24">
                        <h3 class="font-heading text-xl font-bold text-burgundy pb-3 border-b border-gold/50 mb-4">
                            Ringkasan Booking
                        </h3>

                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between text-gray-700">
                                <span>Jumlah Meja / Tanggal</span>
                                <span class="font-semibold text-burgundy"><?php echo count($items_view); ?> item</span>
                            </div>
                            <div class="flex justify-between text-gray-700">
                                <span>Total Durasi</span>
                                <span class="font-semibold text-burgundy"><?php echo $total_slot; ?> jam</span>
                            </div>
                            <div class="pt-3 border-t border-gold/40 flex justify-between items-center">
                                <span class="font-semibold text-burgundy">Total Pembayaran</span>
                                <span class="font-heading text-2xl font-bold text-mahjong-red">
                                    Rp <?php echo number_format($grand_total, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($ada_masalah || $error_db !== '') { ?>
                            <button type="button" disabled class="mt-6 w-full h-12 rounded-md bg-gray-300 text-gray-500 text-sm font-semibold cursor-not-allowed flex items-center justify-center gap-2">
                                <i class="fa-solid fa-lock"></i> Perbaiki Jadwal Dulu
                            </button>
                        <?php } else { ?>
                            <a href="checkout.php" class="mt-6 w-full h-12 booking-btn-cart flex items-center justify-center gap-2">
                                Lanjut ke Checkout <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        <?php } ?>

                        <p class="text-[11px] text-gray-500 text-center mt-3">
                            Slot baru akan terkunci setelah pembayaran dikonfirmasi.
                        </p>
                    </aside>

                </div>
            <?php } ?>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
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
