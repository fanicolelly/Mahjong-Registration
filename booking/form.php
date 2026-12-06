<?php
    // Wajib login untuk mengakses halaman booking (mengarahkan ke login.php?pesan=harus_login jika belum login)
    require_once("../includes/auth_check.php");
    wajib_login('../');

    // Ambil data user dari session untuk navbar
    $user_name = $_SESSION['nama'] ?? '';
    $user_role = $_SESSION['role'] ?? 'customer';

    // Muat koneksi dan class Meja & Booking (hanya untuk mengambil daftar meja & master jadwal waktu dari DB)
    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");

    $prefix          = '../';
    $booking_url     = 'form.php';
    $my_bookings_url = '../riwayat/index.php';

    $conn          = $db_mahjong->getConnection();
    $meja_model    = new Meja($conn);
    $booking_model = new Booking($conn);

    $daftar_meja = [];
    $semua_waktu = [];
    $error_db    = '';

    try {
        // Ambil daftar meja untuk customer (Active & Under Maintenance; meja Inactive disembunyikan)
        // dan daftar jam operasional dari database
        $daftar_meja = $meja_model->getVisibleForCustomer();
        $semua_waktu = $booking_model->getAllWaktu();
        // Catatan untuk tim: jika tanggal dari API/input sudah siap nanti,
        // bisa panggil $booking_model->getAvailableWaktu($id_meja, $tanggal_terpilih) per meja.
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan saat memuat data meja dan jadwal.';
    }

    // Pilihan tanggal statis sementara (tanpa API tanggal, nanti disambungkan oleh tim)
    $tanggal_statis = [
        ['hari' => 'Jum', 'tgl' => '5 Des',  'label' => 'Jum, 5 Des'],
        ['hari' => 'Sab', 'tgl' => '6 Des',  'label' => 'Sab, 6 Des'],
        ['hari' => 'Min', 'tgl' => '7 Des',  'label' => 'Min, 7 Des'],
        ['hari' => 'Sen', 'tgl' => '8 Des',  'label' => 'Sen, 8 Des'],
        ['hari' => 'Sel', 'tgl' => '9 Des',  'label' => 'Sel, 9 Des'],
        ['hari' => 'Rab', 'tgl' => '10 Des', 'label' => 'Rab, 10 Des'],
        ['hari' => 'Kam', 'tgl' => '11 Des', 'label' => 'Kam, 11 Des'],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Meja - Mahjong House</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <?php include($prefix . 'includes/tailwind.php'); ?>
    <!-- jQuery (dipakai oleh home.js untuk dropdown & hamburger navbar) -->
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="font-body bg-ivory text-burgundy">

    <!-- NAVBAR (sama seperti halaman customer lainnya + ikon keranjang khusus halaman booking) -->
    <header class="navbar-wrapper">
        <div class="container">
            <nav class="navbar">
                <!-- Logo brand -->
                <a href="<?php echo $prefix; ?>index.php" class="brand">
                    <img src="<?php echo $prefix; ?>assets/img/logo.svg" alt="Logo Mahjong House" class="brand-icon">
                    <span>Mahjong <span class="gold">House</span></span>
                </a>

                <!-- Menu navigasi -->
                <div class="nav-menu-container" id="navMenuContainer">
                    <ul class="nav-menu">
                        <li><a href="<?php echo $prefix; ?>index.php" class="nav-link">Home</a></li>
                        <li><a href="<?php echo $prefix; ?>tutorial.php" class="nav-link">Tutorial</a></li>
                        <li><a href="<?php echo $booking_url; ?>" class="nav-link active">Booking</a></li>
                        <li><a href="<?php echo $my_bookings_url; ?>" class="nav-link">My Bookings</a></li>
                    </ul>

                    <div class="nav-actions">
                        <!-- Dropdown user login -->
                        <div class="user-dropdown">
                            <button type="button" class="user-toggle" id="userDropdownToggle">
                                <span class="user-avatar">
                                    <i class="fa-solid fa-user"></i>
                                </span>
                                <span>Hi, <?php echo htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </button>
                            <div class="dropdown-menu" id="userDropdownMenu">
                                <div class="dropdown-header">Akun Saya</div>
                                <?php if($user_role === 'admin') { ?>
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

                <!-- Ikon Keranjang + Tombol Hamburger (ikon keranjang tetap tampil di navbar atas baik HP maupun desktop) -->
                <div class="booking-nav-controls">
                    <button type="button" id="cartToggleBtn" class="booking-cart-btn" aria-label="Keranjang Booking">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span id="cartBadgeCount" class="booking-cart-badge">0</span>
                    </button>

                    <button class="hamburger" id="navHamburger" aria-label="Menu navigasi">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <!-- CONTENT BODY -->
    <main class="booking-main">
        <div class="container">

            <!-- Judul Halaman -->
            <div class="booking-page-head">
                <div class="booking-page-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div>
                    <h1 class="booking-page-title">Pilih Meja &amp; Jadwal</h1>
                    <p class="booking-page-subtitle">Klik slot waktu yang diinginkan untuk memilih meja bermain, lalu tambahkan ke keranjang.</p>
                </div>
            </div>

            <!-- Bar Tanggal & Filter Statis (tanpa API, sementara statis) -->
            <div class="booking-topbar">
                <div class="booking-date-list">
                    <?php foreach($tanggal_statis as $index => $tgl) { ?>
                        <button type="button" class="booking-date-pill<?php echo $index === 0 ? ' active' : ''; ?>" data-date-label="<?php echo htmlspecialchars($tgl['label'], ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="booking-date-day"><?php echo htmlspecialchars($tgl['hari'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="booking-date-num"><?php echo htmlspecialchars($tgl['tgl'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </button>
                    <?php } ?>
                </div>

                <div class="booking-filter-group">
                    <button type="button" class="booking-filter-chip" title="Kalender tanggal (statis)">
                        <i class="fa-regular fa-calendar"></i>
                        <span>Pilih Tanggal</span>
                    </button>

                    <!-- Filter Waktu Aktif -->
                    <div class="booking-filter-wrap">
                        <button type="button" id="filterWaktuBtn" class="booking-filter-chip">
                            <i class="fa-solid fa-sliders"></i>
                            <span id="filterWaktuLabel">Filter Waktu</span>
                        </button>

                        <div id="filterWaktuDropdown" class="booking-filter-dropdown">
                            <div class="booking-filter-title">Filter Rentang Waktu</div>
                            <div class="booking-filter-presets">
                                <button type="button" class="booking-filter-preset active" data-start="00:00" data-end="24:00" data-label="Filter Waktu">Semua Waktu (10:00 - 22:00)</button>
                                <button type="button" class="booking-filter-preset" data-start="10:00" data-end="14:00" data-label="10:00 - 14:00">Pagi – Siang (10:00 - 14:00)</button>
                                <button type="button" class="booking-filter-preset" data-start="14:00" data-end="18:00" data-label="14:00 - 18:00">Siang – Sore (14:00 - 18:00)</button>
                                <button type="button" class="booking-filter-preset" data-start="18:00" data-end="22:00" data-label="18:00 - 22:00">Malam (18:00 - 22:00)</button>
                            </div>

                            <div class="booking-filter-custom">
                                <span class="text-xs font-semibold text-gray-600">Atau pilih rentang jam sendiri:</span>
                                <div class="booking-filter-selects">
                                    <select id="filterJamMulai" class="booking-filter-select" aria-label="Jam mulai">
                                        <?php foreach($semua_waktu as $slot) { ?>
                                            <?php $jm = substr($slot['waktu_mulai'], 0, 5); ?>
                                            <option value="<?php echo htmlspecialchars($jm, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $jm === '10:00' ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars($jm, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <select id="filterJamSelesai" class="booking-filter-select" aria-label="Jam selesai">
                                        <?php foreach($semua_waktu as $slot) { ?>
                                            <?php $js = substr($slot['waktu_selesai'], 0, 5); ?>
                                            <option value="<?php echo htmlspecialchars($js, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $js === '22:00' ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars($js, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="booking-filter-actions">
                                    <button type="button" id="filterWaktuReset" class="booking-filter-reset">Reset</button>
                                    <button type="button" id="filterWaktuApply" class="booking-filter-apply">Terapkan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pesan error jika gagal memuat database -->
            <?php if($error_db !== '') { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <!-- Daftar Meja dari Database -->
            <div class="booking-table-list">
                <?php if(empty($daftar_meja)) { ?>
                    <div class="booking-table-card">
                        <p class="text-sm text-gray-500 text-center">Belum ada data meja yang tersedia.</p>
                    </div>
                <?php } else { ?>
                    <?php foreach($daftar_meja as $meja) { ?>
                        <?php
                            $bisa_dibook  = !empty($meja['bisa_dibooking']);
                            $grid_id      = 'jadwal-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $meja['id_meja']);
                            $harga_format = 'Rp ' . number_format((float) $meja['harga'], 0, ',', '.');
                            $jumlah_slot  = count($semua_waktu);
                        ?>
                        <section class="booking-table-card">
                            <!-- Header Kartu Meja (tanpa gambar, nama & harga sesuai DB meja) -->
                            <div class="booking-table-head">
                                <div>
                                    <div class="booking-table-title-row">
                                        <h2 class="booking-table-name"><?php echo htmlspecialchars($meja['nama_meja'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                        <span class="booking-table-id"><?php echo htmlspecialchars($meja['id_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <!-- Info fasilitas statis -->
                                    <div class="booking-table-specs">
                                        <span class="booking-table-spec-item"><i class="fa-solid fa-table-cells-large"></i> Automatic Shuffle</span>
                                        <span class="booking-table-spec-item"><i class="fa-solid fa-wind"></i> Full AC &amp; Bebas Asap Rokok</span>
                                        <span class="booking-table-spec-item"><i class="fa-solid fa-mug-hot"></i> Free Snack &amp; Mineral</span>
                                    </div>
                                </div>

                                <!-- Status Meja & Harga Per Meja dari DB -->
                                <div class="booking-table-right">
                                    <?php if($meja['id_status_meja'] === 'SM001') { ?>
                                        <span class="status-badge"><?php echo htmlspecialchars($meja['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } elseif($meja['id_status_meja'] === 'SM003') { ?>
                                        <span class="adm-badge-admin"><?php echo htmlspecialchars($meja['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } else { ?>
                                        <span class="adm-badge-customer"><?php echo htmlspecialchars($meja['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>

                                    <div class="booking-table-price">
                                        <?php echo $harga_format; ?> <span class="booking-table-price-unit">/ jam</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Expand Jadwal / Info Status Tidak Aktif -->
                            <div class="booking-schedule-bar">
                                <?php if($bisa_dibook) { ?>
                                    <button type="button" class="booking-toggle-btn" data-target="<?php echo htmlspecialchars($grid_id, ENT_QUOTES, 'UTF-8'); ?>">
                                        <span><span class="booking-toggle-count"><?php echo $jumlah_slot; ?></span> Jadwal Tersedia</span>
                                        <i class="fa-solid fa-chevron-down"></i>
                                    </button>
                                    <span class="text-xs text-gray-500">Klik kotak jam untuk memilih, klik lagi untuk membatalkan.</span>
                                <?php } else { ?>
                                    <div class="booking-unavailable-note">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        <span>Meja berstatus <strong><?php echo htmlspecialchars($meja['status_meja'], ENT_QUOTES, 'UTF-8'); ?></strong> sehingga sementara tidak dapat dibooking.</span>
                                    </div>
                                <?php } ?>
                            </div>

                            <!-- Grid Slot Waktu dari Database `waktu` (hanya muncul interaktif jika meja Active) -->
                            <?php if($bisa_dibook) { ?>
                                <div class="booking-slots-grid" id="<?php echo htmlspecialchars($grid_id, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php if(empty($semua_waktu)) { ?>
                                        <p class="text-sm text-gray-500 col-span-full">Belum ada data jadwal waktu.</p>
                                    <?php } else { ?>
                                        <?php foreach($semua_waktu as $slot) { ?>
                                            <?php
                                                $jam_mulai   = substr($slot['waktu_mulai'], 0, 5);
                                                $jam_selesai = substr($slot['waktu_selesai'], 0, 5);
                                                $label_jam   = $jam_mulai . ' - ' . $jam_selesai;
                                            ?>
                                            <button type="button"
                                                    class="booking-slot-btn"
                                                    data-meja-id="<?php echo htmlspecialchars($meja['id_meja'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-meja-nama="<?php echo htmlspecialchars($meja['nama_meja'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-harga="<?php echo htmlspecialchars((string) (float) $meja['harga'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-waktu-id="<?php echo htmlspecialchars($slot['id_waktu'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-waktu-mulai="<?php echo htmlspecialchars($jam_mulai, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-waktu-selesai="<?php echo htmlspecialchars($jam_selesai, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-waktu-label="<?php echo htmlspecialchars($label_jam, ENT_QUOTES, 'UTF-8'); ?>">
                                                <span class="booking-slot-check"><i class="fa-solid fa-check"></i></span>
                                                <span class="booking-slot-duration">60 Menit</span>
                                                <span class="booking-slot-time"><?php echo htmlspecialchars($label_jam, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="booking-slot-status">Tersedia</span>
                                            </button>
                                        <?php } ?>
                                        <p class="booking-slots-empty text-sm text-gray-500 col-span-full" style="display: none;">Tidak ada jadwal pada rentang waktu yang dipilih.</p>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </section>
                    <?php } ?>
                <?php } ?>
            </div>

        </div>
    </main>

    <!-- FLOATING BAR BAWAH SAAT ADA SLOT TERPILIH -->
    <div id="bookingFloatingBar" class="booking-floating-bar">
        <div class="container">
            <div class="booking-floating-inner">
                <div id="bookingFloatingSummary" class="booking-floating-summary"></div>
                <div class="booking-floating-actions">
                    <button type="button" id="btnCancelSelection" class="booking-btn-cancel">Batal</button>
                    <button type="button" id="btnAddToCart" class="booking-btn-cart">
                        <i class="fa-solid fa-cart-plus"></i> Tambah ke Keranjang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL KERANJANG BOOKING (Statis sementara saat ikon keranjang navbar diklik) -->
    <div id="cartModal" class="booking-modal-overlay">
        <div class="booking-modal-card">
            <div class="booking-modal-head">
                <h3 class="booking-modal-title">
                    <i class="fa-solid fa-cart-shopping"></i> Keranjang Booking
                </h3>
                <button type="button" id="cartModalClose" class="booking-modal-close" aria-label="Tutup keranjang">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div id="cartItemsContainer" class="booking-modal-body"></div>
            <div class="booking-modal-foot">
                <div>
                    <div class="text-xs text-gray-600">Estimasi Total</div>
                    <div id="cartTotalPrice" class="font-heading text-lg font-bold text-burgundy">Rp 0</div>
                </div>
                <button type="button" id="btnCheckoutCart" class="booking-btn-cart">
                    Lanjut Booking <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- FOOTER (sama seperti halaman utama) -->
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

    <!-- JS Navbar & Booking (booking.js memakai vanilla JavaScript) -->
    <script src="<?php echo $prefix; ?>assets/js/home.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $prefix; ?>assets/js/booking.js?v=<?php echo time(); ?>"></script>
</body>
</html>
