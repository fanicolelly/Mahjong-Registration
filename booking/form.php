<?php
    // Set zona waktu WIB agar tanggal hari ini akurat untuk Indonesia
    date_default_timezone_set('Asia/Jakarta');

    // Wajib login untuk mengakses halaman booking (mengarahkan ke login.php?pesan=harus_login jika belum login)
    require_once("../includes/auth_check.php");
    wajib_login('../');

    // Ambil data user dari session untuk navbar
    $user_name = $_SESSION['nama'] ?? '';
    $user_role = $_SESSION['role'] ?? 'customer';

    // Ambil flash notifikasi jika ada
    $notif_message = $_SESSION['notif'] ?? '';
    if ($notif_message !== '') {
        unset($_SESSION['notif']);
    }
    $notif_error = $_SESSION['notif_error'] ?? '';
    if ($notif_error !== '') {
        unset($_SESSION['notif_error']);
    }

    // Ambil data keranjang booking dari session agar tetap tersimpan saat refresh
    $session_cart     = $_SESSION['booking_cart'] ?? [];
    $initial_cart_arr = [];
    $cart_badge_init  = 0;
    $cart_total_init  = 0.0;
    foreach ($session_cart as $item) {
        if (empty($item['slots'])) {
            continue;
        }
        $cnt = count($item['slots']);
        $sub = $cnt * (float) ($item['harga_per_jam'] ?? 0);
        $cart_badge_init += $cnt;
        $cart_total_init += $sub;
        $item['durasi_jam']      = $cnt;
        $item['subtotal']        = $sub;
        $item['subtotal_format'] = 'Rp ' . number_format($sub, 0, ',', '.');
        $initial_cart_arr[]      = $item;
    }

    // Muat koneksi dan class Meja & Booking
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

    // Tanggal aktif (default hari ini; dibatasi tepat 2 minggu = 14 hari dari hari ini)
    $tanggal_hari_ini = date('Y-m-d');
    $tanggal_maksimal = (new DateTime($tanggal_hari_ini))->modify('+13 days')->format('Y-m-d');
    $tanggal_aktif    = trim($_GET['tanggal'] ?? $tanggal_hari_ini);
    $parsed_tgl       = DateTime::createFromFormat('Y-m-d', $tanggal_aktif);
    if (!$parsed_tgl || $parsed_tgl->format('Y-m-d') !== $tanggal_aktif || $tanggal_aktif < $tanggal_hari_ini || $tanggal_aktif > $tanggal_maksimal) {
        $tanggal_aktif = $tanggal_hari_ini;
        $parsed_tgl    = new DateTime($tanggal_hari_ini);
    }

    $hari_singkat  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $hari_panjang  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan_singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $bulan_panjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $w_aktif = (int) $parsed_tgl->format('w');
    $d_aktif = (int) $parsed_tgl->format('j');
    $m_aktif = (int) $parsed_tgl->format('n');
    $y_aktif = $parsed_tgl->format('Y');

    $label_tanggal_aktif   = $hari_singkat[$w_aktif] . ', ' . $d_aktif . ' ' . $bulan_singkat[$m_aktif] . ' ' . $y_aktif;
    $label_tanggal_lengkap = $hari_panjang[$w_aktif] . ', ' . $d_aktif . ' ' . $bulan_panjang[$m_aktif] . ' ' . $y_aktif;

    // Susun 14 hari (2 minggu penuh: minggu 0 = hari 0..6, minggu 1 = hari 7..13)
    $today_dt      = new DateTime($tanggal_hari_ini);
    $diff_days     = (int) $today_dt->diff($parsed_tgl)->format('%r%a');
    $minggu_aktif  = ($diff_days >= 7) ? 1 : 0;
    $tanggal_cepat = [];
    for ($i = 0; $i < 14; $i++) {
        $cur = clone $today_dt;
        $cur->modify('+' . $i . ' days');
        $iso = $cur->format('Y-m-d');
        $cw  = (int) $cur->format('w');
        $cd  = (int) $cur->format('j');
        $cm  = (int) $cur->format('n');
        $cy  = $cur->format('Y');

        $tanggal_cepat[] = [
            'iso'    => $iso,
            'hari'   => ($iso === $tanggal_hari_ini) ? 'Hari Ini' : $hari_singkat[$cw],
            'tgl'    => $cd . ' ' . $bulan_singkat[$cm],
            'label'  => $hari_singkat[$cw] . ', ' . $cd . ' ' . $bulan_singkat[$cm] . ' ' . $cy,
            'week'   => ($i < 7) ? 0 : 1,
            'active' => ($iso === $tanggal_aktif),
        ];
    }

    try {
        // Ambil daftar meja untuk customer (Active & Under Maintenance; meja Inactive disembunyikan)
        $daftar_meja = $meja_model->getVisibleForCustomer();
        $semua_waktu = $booking_model->getAllWaktu();

        // Ambil ketersediaan slot per meja berdasarkan tanggal aktif
        foreach ($daftar_meja as &$meja_item) {
            if (!empty($meja_item['bisa_dibooking'])) {
                $meja_item['jadwal'] = $booking_model->getAvailableWaktu($meja_item['id_meja'], $tanggal_aktif);
            } else {
                $meja_item['jadwal'] = [];
            }
        }
        unset($meja_item);
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan saat memuat data meja dan jadwal.';
    }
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

    <!-- Notifikasi toast jika ada pesan flash -->
    <?php if($notif_message !== '') { ?>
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
                        <span id="cartBadgeCount" class="booking-cart-badge"><?php echo $cart_badge_init; ?></span>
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

            <!-- Bar Tanggal (dinamis lewat API, navigasi per minggu pakai panah) & Filter Waktu -->
            <div class="booking-topbar"
                 id="bookingTopbar"
                 data-today="<?php echo htmlspecialchars($tanggal_hari_ini, ENT_QUOTES, 'UTF-8'); ?>"
                 data-max-date="<?php echo htmlspecialchars($tanggal_maksimal, ENT_QUOTES, 'UTF-8'); ?>"
                 data-selected-date="<?php echo htmlspecialchars($tanggal_aktif, ENT_QUOTES, 'UTF-8'); ?>"
                 data-selected-label="<?php echo htmlspecialchars($label_tanggal_aktif, ENT_QUOTES, 'UTF-8'); ?>"
                 data-active-week="<?php echo $minggu_aktif; ?>">
                <div class="booking-week-wrap">
                    <button type="button" id="btnWeekPrev" class="booking-week-arrow" aria-label="Minggu sebelumnya"<?php echo $minggu_aktif === 0 ? ' disabled' : ''; ?>>
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <div class="booking-date-list" id="bookingDateList">
                        <?php foreach($tanggal_cepat as $tgl) { ?>
                            <?php $sembunyi = ($tgl['week'] !== $minggu_aktif); ?>
                            <button type="button"
                                    class="booking-date-pill<?php echo $tgl['active'] ? ' active' : ''; ?><?php echo $sembunyi ? ' week-hidden' : ''; ?>"
                                    data-week="<?php echo $tgl['week']; ?>"
                                    data-date-iso="<?php echo htmlspecialchars($tgl['iso'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-date-label="<?php echo htmlspecialchars($tgl['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="booking-date-day"><?php echo htmlspecialchars($tgl['hari'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="booking-date-num"><?php echo htmlspecialchars($tgl['tgl'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </button>
                        <?php } ?>
                    </div>

                    <button type="button" id="btnWeekNext" class="booking-week-arrow" aria-label="Minggu berikutnya"<?php echo $minggu_aktif === 1 ? ' disabled' : ''; ?>>
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>

                <div class="booking-filter-group">
                    <!-- Tombol Kalender Interaktif -->
                    <div class="booking-filter-wrap">
                        <button type="button" id="btnPilihTanggal" class="booking-filter-chip">
                            <i class="fa-regular fa-calendar"></i>
                            <span id="pilihTanggalLabel"><?php echo htmlspecialchars($label_tanggal_aktif, ENT_QUOTES, 'UTF-8'); ?></span>
                        </button>

                        <div id="calendarDropdown" class="booking-cal-dropdown">
                            <div class="booking-cal-header">
                                <span id="calendarMonthTitle" class="booking-cal-month"></span>
                                <div class="booking-cal-nav">
                                    <button type="button" id="calTodayBtn" class="booking-cal-today-btn">Hari Ini</button>
                                    <button type="button" id="calPrevMonth" class="booking-cal-nav-btn" aria-label="Bulan sebelumnya">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </button>
                                    <button type="button" id="calNextMonth" class="booking-cal-nav-btn" aria-label="Bulan berikutnya">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="booking-cal-body">
                                <div class="booking-cal-weekdays">
                                    <span class="booking-cal-weekday-sun">Min</span>
                                    <span>Sen</span>
                                    <span>Sel</span>
                                    <span>Rab</span>
                                    <span>Kam</span>
                                    <span>Jum</span>
                                    <span>Sab</span>
                                </div>
                                <div id="calendarGrid" class="booking-cal-grid"></div>
                                <p class="booking-cal-limit-note">Booking hanya tersedia maksimal 2 minggu dari hari ini.</p>
                            </div>

                            <div class="booking-cal-footer">
                                <div class="booking-cal-selected-info">
                                    <strong id="calendarSelectedInfo"><?php echo htmlspecialchars($label_tanggal_lengkap, ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span id="calendarHolidayTag" class="booking-cal-holiday-tag" style="display: none;"></span>
                                </div>
                                <button type="button" id="btnTutupCalendar" class="booking-cal-close">Tutup</button>
                            </div>
                        </div>
                    </div>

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

            <!-- Pesan error flash / gagal memuat database -->
            <?php if($notif_error !== '') { ?>
                <div class="auth-error-box">
                    <span><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo htmlspecialchars($notif_error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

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
                            $jadwal_meja  = !empty($meja['jadwal']) ? $meja['jadwal'] : [];
                            $grid_id      = 'jadwal-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $meja['id_meja']);
                            $harga_format = 'Rp ' . number_format((float) $meja['harga'], 0, ',', '.');
                            $jumlah_slot  = 0;
                            foreach ($jadwal_meja as $s) {
                                if (!empty($s['tersedia'])) {
                                    $jumlah_slot++;
                                }
                            }
                        ?>
                        <section class="booking-table-card" data-card-meja-id="<?php echo htmlspecialchars($meja['id_meja'], ENT_QUOTES, 'UTF-8'); ?>">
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
                                    <?php if(empty($jadwal_meja)) { ?>
                                        <p class="text-sm text-gray-500 col-span-full">Belum ada data jadwal waktu.</p>
                                    <?php } else { ?>
                                        <?php foreach($jadwal_meja as $slot) { ?>
                                            <?php
                                                $jam_mulai   = substr($slot['waktu_mulai'], 0, 5);
                                                $jam_selesai = substr($slot['waktu_selesai'], 0, 5);
                                                $label_jam   = $jam_mulai . ' - ' . $jam_selesai;
                                                $tersedia    = !empty($slot['tersedia']);
                                            ?>
                                            <button type="button"
                                                    class="booking-slot-btn<?php echo !$tersedia ? ' disabled' : ''; ?>"
                                                    <?php echo !$tersedia ? 'disabled' : ''; ?>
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
                                                <span class="booking-slot-status"><?php echo $tersedia ? 'Tersedia' : 'Sudah Dibook'; ?></span>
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
                    <div id="cartTotalPrice" class="font-heading text-lg font-bold text-burgundy">Rp <?php echo number_format($cart_total_init, 0, ',', '.'); ?></div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="keranjang.php" class="px-3.5 h-11 inline-flex items-center justify-center rounded-md border border-gold bg-ivory hover:bg-beige text-burgundy text-xs sm:text-sm font-semibold transition">
                        Lihat Keranjang
                    </a>
                    <button type="button" id="btnCheckoutCart" class="booking-btn-cart">
                        Checkout <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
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

    <!-- JS Navbar & Booking (terhubung ke api_libur.php, api_jadwal.php, cek_jadwal.php, keranjang_*.php, checkout.php) -->
    <script src="<?php echo $prefix; ?>assets/js/home.js?v=<?php echo time(); ?>"></script>
    <script>
        window.INITIAL_BOOKING_CART = <?php echo json_encode($initial_cart_arr, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var topbar = document.getElementById("bookingTopbar");
            var todayIso = (topbar && topbar.getAttribute("data-today")) || "";
            var maxDateIso = (topbar && topbar.getAttribute("data-max-date")) || "";
            var activeDateIso = (topbar && topbar.getAttribute("data-selected-date")) || todayIso;
            var activeDateLabel = (topbar && topbar.getAttribute("data-selected-label")) || "";
            var activeWeek = parseInt((topbar && topbar.getAttribute("data-active-week")) || "0", 10);

            var cartItems = Array.isArray(window.INITIAL_BOOKING_CART) ? window.INITIAL_BOOKING_CART : [];
            var holidayCache = {};
            var currentFilter = { start: "00:00", end: "24:00", label: "Filter Waktu" };
            var checkSeq = 0;

            var dateListEl = document.getElementById("bookingDateList");
            var btnWeekPrev = document.getElementById("btnWeekPrev");
            var btnWeekNext = document.getElementById("btnWeekNext");
            var toggleButtons = document.querySelectorAll(".booking-toggle-btn");
            var allSlotButtons = document.querySelectorAll(".booking-slot-btn");
            var footerEl = document.querySelector(".footer");

            var floatingBar = document.getElementById("bookingFloatingBar");
            var floatingSummary = document.getElementById("bookingFloatingSummary");
            var btnCancelSelection = document.getElementById("btnCancelSelection");
            var btnAddToCart = document.getElementById("btnAddToCart");

            // Elemen Kalender Interaktif
            var btnPilihTanggal = document.getElementById("btnPilihTanggal");
            var pilihTanggalLabel = document.getElementById("pilihTanggalLabel");
            var calendarDropdown = document.getElementById("calendarDropdown");
            var calendarMonthTitle = document.getElementById("calendarMonthTitle");
            var calendarGrid = document.getElementById("calendarGrid");
            var calPrevMonth = document.getElementById("calPrevMonth");
            var calNextMonth = document.getElementById("calNextMonth");
            var calTodayBtn = document.getElementById("calTodayBtn");
            var calendarSelectedInfo = document.getElementById("calendarSelectedInfo");
            var calendarHolidayTag = document.getElementById("calendarHolidayTag");
            var btnTutupCalendar = document.getElementById("btnTutupCalendar");

            // Elemen Filter Waktu
            var filterWaktuBtn = document.getElementById("filterWaktuBtn");
            var filterWaktuLabel = document.getElementById("filterWaktuLabel");
            var filterWaktuDropdown = document.getElementById("filterWaktuDropdown");
            var filterPresets = document.querySelectorAll(".booking-filter-preset");
            var filterJamMulai = document.getElementById("filterJamMulai");
            var filterJamSelesai = document.getElementById("filterJamSelesai");
            var filterWaktuApply = document.getElementById("filterWaktuApply");
            var filterWaktuReset = document.getElementById("filterWaktuReset");

            // Elemen Keranjang
            var cartToggleBtn = document.getElementById("cartToggleBtn");
            var cartBadgeCount = document.getElementById("cartBadgeCount");
            var cartModal = document.getElementById("cartModal");
            var cartModalClose = document.getElementById("cartModalClose");
            var cartItemsContainer = document.getElementById("cartItemsContainer");
            var cartTotalPrice = document.getElementById("cartTotalPrice");
            var btnCheckoutCart = document.getElementById("btnCheckoutCart");

            var namaHariPanjang = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
            var namaBulanPanjang = [
                "Januari", "Februari", "Maret", "April", "Mei", "Juni",
                "Juli", "Agustus", "September", "Oktober", "November", "Desember"
            ];
            var namaBulanSingkat = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

            function parseIso(iso) {
                var parts = String(iso).split("-");
                return {
                    year: parseInt(parts[0], 10),
                    month: parseInt(parts[1], 10) - 1,
                    day: parseInt(parts[2], 10)
                };
            }

            function toIso(year, monthIndex, day) {
                var m = String(monthIndex + 1).padStart(2, "0");
                var d = String(day).padStart(2, "0");
                return year + "-" + m + "-" + d;
            }

            function formatRupiah(angka) {
                return "Rp " + Number(angka).toLocaleString("id-ID");
            }

            function escapeHtml(teks) {
                return String(teks)
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;");
            }

            // Toast ringan untuk feedback AJAX
            function showToast(message, isError) {
                var existing = document.getElementById("dynamicBookingToast");
                if (existing && existing.parentNode) {
                    existing.parentNode.removeChild(existing);
                }

                var wrap = document.createElement("div");
                wrap.id = "dynamicBookingToast";
                wrap.className = "toast-container";
                wrap.innerHTML =
                    '<div class="toast show" style="' + (isError ? "border-left-color:#dc2626;" : "") + '">' +
                        '<div class="toast-content">' +
                            '<i class="fa-solid ' + (isError ? "fa-circle-exclamation text-red-400" : "fa-circle-check toast-icon") + '"></i>' +
                            '<span>' + escapeHtml(message) + '</span>' +
                        '</div>' +
                        '<button type="button" class="toast-close" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>' +
                    '</div>';
                document.body.appendChild(wrap);

                var closeBtn = wrap.querySelector(".toast-close");
                var timer = setTimeout(function () {
                    if (wrap.parentNode) {
                        wrap.parentNode.removeChild(wrap);
                    }
                }, 4000);
                if (closeBtn) {
                    closeBtn.addEventListener("click", function () {
                        clearTimeout(timer);
                        if (wrap.parentNode) {
                            wrap.parentNode.removeChild(wrap);
                        }
                    });
                }
            }

            var parsedActive = parseIso(activeDateIso || "2026-01-01");
            var viewYear = parsedActive.year;
            var viewMonth = parsedActive.month;

            // =========================================================================
            // 1. API HARI LIBUR NASIONAL VIA BACKEND PHP (booking/api_libur.php)
            // =========================================================================
            function loadHolidaysForYear(year) {
                if (holidayCache[year]) {
                    return Promise.resolve(holidayCache[year]);
                }

                return fetch("api_libur.php?year=" + encodeURIComponent(year))
                    .then(function (res) {
                        if (!res.ok) {
                            throw new Error("Holiday API unavailable");
                        }
                        return res.json();
                    })
                    .then(function (data) {
                        var map = {};
                        if (data && data.success && data.holidays && typeof data.holidays === "object") {
                            Object.keys(data.holidays).forEach(function (dateKey) {
                                var val = data.holidays[dateKey];
                                map[dateKey] = typeof val === "string"
                                    ? val
                                    : ((val && (val.localName || val.name)) || "Hari Libur Nasional");
                            });
                        }
                        holidayCache[year] = map;
                        return map;
                    })
                    .catch(function () {
                        holidayCache[year] = {};
                        return {};
                    });
            }

            function updateHolidayPreview() {
                if (!calendarSelectedInfo || !calendarHolidayTag) {
                    return;
                }
                var p = parseIso(activeDateIso);
                var dt = new Date(p.year, p.month, p.day);
                calendarSelectedInfo.textContent =
                    namaHariPanjang[dt.getDay()] + ", " + p.day + " " + namaBulanSingkat[p.month] + " " + p.year;

                var yearHolidays = holidayCache[p.year] || {};
                var holidayName = yearHolidays[activeDateIso];
                if (holidayName) {
                    calendarHolidayTag.textContent = "Libur Nasional: " + holidayName;
                    calendarHolidayTag.style.display = "inline-block";
                } else {
                    calendarHolidayTag.textContent = "";
                    calendarHolidayTag.style.display = "none";
                }
            }

            function renderCalendar() {
                if (!calendarGrid || !calendarMonthTitle) {
                    return;
                }

                calendarMonthTitle.textContent = namaBulanPanjang[viewMonth] + " " + viewYear;

                var parsedToday = parseIso(todayIso);
                if (calPrevMonth) {
                    calPrevMonth.disabled = (viewYear < parsedToday.year) ||
                        (viewYear === parsedToday.year && viewMonth <= parsedToday.month);
                }
                if (calNextMonth && maxDateIso !== "") {
                    var parsedMax = parseIso(maxDateIso);
                    calNextMonth.disabled = (viewYear > parsedMax.year) ||
                        (viewYear === parsedMax.year && viewMonth >= parsedMax.month);
                }

                loadHolidaysForYear(viewYear).then(function (holidays) {
                    var firstDay = new Date(viewYear, viewMonth, 1).getDay();
                    var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                    var html = "";

                    for (var blank = 0; blank < firstDay; blank++) {
                        html += "<div></div>";
                    }

                    for (var day = 1; day <= daysInMonth; day++) {
                        var iso = toIso(viewYear, viewMonth, day);
                        var dayOfWeek = (firstDay + day - 1) % 7;
                        var isPast = (todayIso !== "" && iso < todayIso);
                        var isBeyondLimit = (maxDateIso !== "" && iso > maxDateIso);
                        var isUnavailable = isPast || isBeyondLimit;
                        var isToday = (iso === todayIso);
                        var isSelected = (iso === activeDateIso);
                        var holidayName = holidays[iso] || "";

                        var classes = ["booking-cal-day"];
                        if (dayOfWeek === 0) classes.push("sunday");
                        if (holidayName) classes.push("holiday");
                        if (isToday) classes.push("today");
                        if (isSelected) classes.push("selected");
                        if (isUnavailable) classes.push("disabled");

                        var dotHtml = (isToday || holidayName) ? '<span class="booking-cal-dot"></span>' : "";
                        var tooltipText = holidayName;
                        if (isBeyondLimit) {
                            tooltipText = "Belum tersedia (maksimal 2 minggu dari hari ini)";
                        }

                        html +=
                            '<button type="button" class="' + classes.join(" ") + '"' +
                            (isUnavailable ? " disabled" : "") +
                            ' data-cal-iso="' + iso + '"' +
                            (tooltipText ? ' title="' + escapeHtml(tooltipText) + '"' : "") +
                            ">" +
                                "<span>" + day + "</span>" +
                                dotHtml +
                            "</button>";
                    }

                    calendarGrid.innerHTML = html;
                    updateHolidayPreview();

                    calendarGrid.querySelectorAll(".booking-cal-day:not(.disabled)").forEach(function (dayBtn) {
                        dayBtn.addEventListener("click", function () {
                            var chosenIso = dayBtn.getAttribute("data-cal-iso");
                            if (chosenIso) {
                                selectDateViaApi(chosenIso, true);
                            }
                        });
                    });
                });
            }

            // =========================================================================
            // 2. API LOKAL PHP (booking/api_jadwal.php) & NAVIGASI MINGGU (< / >)
            // =========================================================================
            function showWeek(weekIndex) {
                activeWeek = weekIndex <= 0 ? 0 : 1;
                if (dateListEl) {
                    dateListEl.querySelectorAll(".booking-date-pill").forEach(function (pill) {
                        var pillWeek = parseInt(pill.getAttribute("data-week") || "0", 10);
                        pill.classList.toggle("week-hidden", pillWeek !== activeWeek);
                    });
                }
                if (btnWeekPrev) btnWeekPrev.disabled = (activeWeek === 0);
                if (btnWeekNext) btnWeekNext.disabled = (activeWeek === 1);
            }

            if (btnWeekPrev) {
                btnWeekPrev.addEventListener("click", function () { showWeek(0); });
            }
            if (btnWeekNext) {
                btnWeekNext.addEventListener("click", function () { showWeek(1); });
            }

            function renderQuickDates(quickDates) {
                if (!dateListEl || !Array.isArray(quickDates)) return;

                var foundActiveWeek = activeWeek;
                quickDates.forEach(function (item) {
                    if (item.active && typeof item.week === "number") {
                        foundActiveWeek = item.week;
                    }
                });
                activeWeek = foundActiveWeek;

                var html = "";
                quickDates.forEach(function (item) {
                    var hiddenClass = (item.week !== activeWeek) ? " week-hidden" : "";
                    html +=
                        '<button type="button" class="booking-date-pill' + (item.active ? " active" : "") + hiddenClass + '"' +
                        ' data-week="' + item.week + '"' +
                        ' data-date-iso="' + escapeHtml(item.iso) + '"' +
                        ' data-date-label="' + escapeHtml(item.label) + '">' +
                            '<span class="booking-date-day">' + escapeHtml(item.hari) + "</span>" +
                            '<span class="booking-date-num">' + escapeHtml(item.tgl) + "</span>" +
                        "</button>";
                });
                dateListEl.innerHTML = html;
                showWeek(activeWeek);
                bindQuickDateListeners();
            }

            function updateTableAvailability(ketersediaanMap) {
                if (!ketersediaanMap) return;

                document.querySelectorAll(".booking-table-card").forEach(function (card) {
                    var mejaId = card.getAttribute("data-card-meja-id");
                    if (!mejaId || !ketersediaanMap[mejaId]) return;

                    var mejaSlots = ketersediaanMap[mejaId];
                    card.querySelectorAll(".booking-slot-btn").forEach(function (slotBtn) {
                        var waktuId = slotBtn.getAttribute("data-waktu-id");
                        var tersedia = (mejaSlots[waktuId] !== false);
                        var statusLabel = slotBtn.querySelector(".booking-slot-status");

                        slotBtn.classList.remove("selected");
                        if (tersedia) {
                            slotBtn.classList.remove("disabled");
                            slotBtn.disabled = false;
                            if (statusLabel) statusLabel.textContent = "Tersedia";
                        } else {
                            slotBtn.classList.add("disabled");
                            slotBtn.disabled = true;
                            if (statusLabel) statusLabel.textContent = "Sudah Dibook";
                        }
                    });
                });

                applyTimeFilter(currentFilter.start, currentFilter.end, currentFilter.label);
            }

            function selectDateViaApi(dateIso, closeCalendarAfter) {
                clearSelection();

                fetch("api_jadwal.php?tanggal=" + encodeURIComponent(dateIso))
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (!data || !data.success) return;

                        activeDateIso = data.tanggal;
                        activeDateLabel = data.tanggal_label;

                        var p = parseIso(activeDateIso);
                        viewYear = p.year;
                        viewMonth = p.month;

                        if (pilihTanggalLabel) {
                            pilihTanggalLabel.textContent = activeDateLabel;
                        }

                        renderQuickDates(data.quick_dates);
                        updateTableAvailability(data.ketersediaan);
                        renderCalendar();

                        if (closeCalendarAfter && calendarDropdown) {
                            calendarDropdown.classList.remove("active");
                            if (btnPilihTanggal) btnPilihTanggal.classList.remove("active");
                        }
                    })
                    .catch(function () {
                        showToast("Gagal mengambil data tanggal dari server.", true);
                    });
            }

            function bindQuickDateListeners() {
                if (!dateListEl) return;
                dateListEl.querySelectorAll(".booking-date-pill").forEach(function (pill) {
                    pill.addEventListener("click", function () {
                        var iso = pill.getAttribute("data-date-iso");
                        if (iso) selectDateViaApi(iso, false);
                    });
                });
            }

            bindQuickDateListeners();

            // Kontrol buka/tutup kalender
            if (btnPilihTanggal && calendarDropdown) {
                btnPilihTanggal.addEventListener("click", function (event) {
                    event.stopPropagation();
                    if (filterWaktuDropdown) filterWaktuDropdown.classList.remove("active");
                    var willOpen = !calendarDropdown.classList.contains("active");
                    calendarDropdown.classList.toggle("active", willOpen);
                    btnPilihTanggal.classList.toggle("active", willOpen);
                    if (willOpen) renderCalendar();
                });

                calendarDropdown.addEventListener("click", function (event) {
                    event.stopPropagation();
                });

                document.addEventListener("click", function () {
                    calendarDropdown.classList.remove("active");
                    btnPilihTanggal.classList.remove("active");
                });
            }

            if (calPrevMonth) {
                calPrevMonth.addEventListener("click", function () {
                    viewMonth--;
                    if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                    renderCalendar();
                });
            }
            if (calNextMonth) {
                calNextMonth.addEventListener("click", function () {
                    viewMonth++;
                    if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                    renderCalendar();
                });
            }
            if (calTodayBtn) {
                calTodayBtn.addEventListener("click", function () {
                    if (todayIso) selectDateViaApi(todayIso, true);
                });
            }
            if (btnTutupCalendar && calendarDropdown && btnPilihTanggal) {
                btnTutupCalendar.addEventListener("click", function () {
                    calendarDropdown.classList.remove("active");
                    btnPilihTanggal.classList.remove("active");
                });
            }

            // =========================================================================
            // 3. FILTER WAKTU (PRESET & JAM CUSTOM)
            // =========================================================================
            function applyTimeFilter(startTime, endTime, labelText) {
                currentFilter = { start: startTime, end: endTime, label: labelText };

                document.querySelectorAll(".booking-table-card").forEach(function (card) {
                    var slots = card.querySelectorAll(".booking-slot-btn");
                    if (slots.length === 0) return;

                    var visibleCount = 0;
                    var availableVisibleCount = 0;

                    slots.forEach(function (slot) {
                        var mulai = slot.getAttribute("data-waktu-mulai") || "";
                        var selesai = slot.getAttribute("data-waktu-selesai") || "";
                        var cocok = (mulai >= startTime && selesai <= endTime);

                        slot.style.display = cocok ? "" : "none";
                        if (cocok) {
                            visibleCount++;
                            if (!slot.classList.contains("disabled")) {
                                availableVisibleCount++;
                            }
                        }
                    });

                    var countSpan = card.querySelector(".booking-toggle-count");
                    if (countSpan) countSpan.textContent = String(availableVisibleCount);

                    var emptyMsg = card.querySelector(".booking-slots-empty");
                    if (emptyMsg) emptyMsg.style.display = visibleCount === 0 ? "block" : "none";
                });

                var isDefault = (startTime === "00:00" && endTime === "24:00");
                if (filterWaktuBtn) filterWaktuBtn.classList.toggle("active", !isDefault);
                if (filterWaktuLabel) filterWaktuLabel.textContent = isDefault ? "Filter Waktu" : labelText;
            }

            if (filterWaktuBtn && filterWaktuDropdown) {
                filterWaktuBtn.addEventListener("click", function (event) {
                    event.stopPropagation();
                    if (calendarDropdown && btnPilihTanggal) {
                        calendarDropdown.classList.remove("active");
                        btnPilihTanggal.classList.remove("active");
                    }
                    filterWaktuDropdown.classList.toggle("active");
                });
                filterWaktuDropdown.addEventListener("click", function (event) {
                    event.stopPropagation();
                });
                document.addEventListener("click", function () {
                    filterWaktuDropdown.classList.remove("active");
                });
            }

            filterPresets.forEach(function (preset) {
                preset.addEventListener("click", function () {
                    var start = preset.getAttribute("data-start");
                    var end = preset.getAttribute("data-end");
                    var label = preset.getAttribute("data-label");
                    filterPresets.forEach(function (p) { p.classList.remove("active"); });
                    preset.classList.add("active");
                    applyTimeFilter(start, end, label);
                    if (filterWaktuDropdown) filterWaktuDropdown.classList.remove("active");
                });
            });

            if (filterWaktuApply && filterJamMulai && filterJamSelesai) {
                filterWaktuApply.addEventListener("click", function () {
                    var start = filterJamMulai.value;
                    var end = filterJamSelesai.value;
                    if (start >= end) {
                        showToast("Jam selesai harus lebih besar dari jam mulai.", true);
                        return;
                    }
                    filterPresets.forEach(function (p) { p.classList.remove("active"); });
                    applyTimeFilter(start, end, start + " - " + end);
                    if (filterWaktuDropdown) filterWaktuDropdown.classList.remove("active");
                });
            }

            if (filterWaktuReset) {
                filterWaktuReset.addEventListener("click", function () {
                    if (filterJamMulai) filterJamMulai.selectedIndex = 0;
                    if (filterJamSelesai) filterJamSelesai.selectedIndex = filterJamSelesai.options.length - 1;
                    filterPresets.forEach(function (p, idx) { p.classList.toggle("active", idx === 0); });
                    applyTimeFilter("00:00", "24:00", "Filter Waktu");
                    if (filterWaktuDropdown) filterWaktuDropdown.classList.remove("active");
                });
            }

            // =========================================================================
            // 4. BUKA / TUTUP JADWAL & PILIH SLOT + AJAX CEK JADWAL (cek_jadwal.php)
            // =========================================================================
            toggleButtons.forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var targetId = btn.getAttribute("data-target");
                    var grid = document.getElementById(targetId);
                    if (!grid) return;
                    var isCollapsed = btn.classList.toggle("collapsed");
                    grid.style.display = isCollapsed ? "none" : "";
                });
            });

            allSlotButtons.forEach(function (slot) {
                slot.addEventListener("click", function () {
                    if (slot.classList.contains("disabled") || slot.disabled) return;
                    var statusLabel = slot.querySelector(".booking-slot-status");
                    var isSelected = slot.classList.toggle("selected");
                    if (statusLabel) {
                        statusLabel.textContent = isSelected ? "Terpilih" : "Tersedia";
                    }
                    updateFloatingBar();
                });
            });

            function getSelectedSlots() {
                return Array.prototype.slice.call(document.querySelectorAll(".booking-slot-btn.selected"));
            }

            function groupSelectedSlots(selected) {
                var grouped = {};
                selected.forEach(function (slot) {
                    var mejaId = slot.getAttribute("data-meja-id");
                    var mejaNama = slot.getAttribute("data-meja-nama");
                    var harga = parseFloat(slot.getAttribute("data-harga")) || 0;
                    var waktuId = slot.getAttribute("data-waktu-id");
                    var key = mejaId + "|" + activeDateIso;
                    if (!grouped[key]) {
                        grouped[key] = {
                            id_meja: mejaId,
                            nama_meja: mejaNama,
                            tanggal: activeDateIso,
                            harga: harga,
                            id_waktu: []
                        };
                    }
                    grouped[key].id_waktu.push(waktuId);
                });
                return Object.keys(grouped).map(function (k) { return grouped[k]; });
            }

            function syncFooterPadding() {
                if (!footerEl || !floatingBar) return;
                if (floatingBar.classList.contains("active")) {
                    footerEl.style.paddingBottom = (floatingBar.offsetHeight + 40) + "px";
                } else {
                    footerEl.style.paddingBottom = "";
                }
            }

            function updateFloatingBar() {
                var selected = getSelectedSlots();
                if (!floatingBar || !floatingSummary) return;

                if (selected.length === 0) {
                    floatingBar.classList.remove("active");
                    syncFooterPadding();
                    return;
                }

                var groups = groupSelectedSlots(selected);
                var tableNames = groups.map(function (g) { return g.nama_meja; });
                var estimasi = 0;
                selected.forEach(function (slot) {
                    estimasi += parseFloat(slot.getAttribute("data-harga")) || 0;
                });

                floatingSummary.innerHTML =
                    "<strong>" + escapeHtml(tableNames.join(", ")) + "</strong> &bull; " +
                    escapeHtml(activeDateLabel) + " &bull; Terpilih <strong>" +
                    selected.length + " jam</strong> &bull; Estimasi <strong>" + formatRupiah(estimasi) + "</strong>" +
                    ' <span class="text-xs text-gray-500">(memeriksa ketersediaan...)</span>';
                floatingBar.classList.add("active");
                if (btnAddToCart) btnAddToCart.disabled = false;
                syncFooterPadding();

                // Panggil AJAX cek_jadwal.php untuk validasi bentrok & hitung harga resmi server
                var mySeq = ++checkSeq;
                Promise.all(groups.map(function (g) {
                    return fetch("cek_jadwal.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json", "Accept": "application/json" },
                        body: JSON.stringify({
                            id_meja: g.id_meja,
                            tanggal: g.tanggal,
                            id_waktu: g.id_waktu
                        })
                    }).then(function (r) { return r.json(); });
                })).then(function (results) {
                    if (mySeq !== checkSeq) return; // Abaikan hasil lama jika user klik slot baru

                    var grandTotal = 0;
                    var totalJam = 0;
                    var adaBentrok = false;
                    var pesanBentrok = "";
                    var holidayBadge = "";

                    results.forEach(function (res) {
                        if (!res || !res.success) {
                            adaBentrok = true;
                            pesanBentrok = (res && res.message) || "Gagal memeriksa jadwal.";
                            return;
                        }
                        if (res.bentrok || !res.tersedia) {
                            adaBentrok = true;
                            pesanBentrok = res.message || "Terdapat jadwal yang bentrok.";
                        }
                        grandTotal += Number(res.total_harga || 0);
                        totalJam += Number(res.durasi_jam || 0);
                        if (res.is_holiday && res.holiday_name) {
                            holidayBadge = ' <span class="inline-block ml-1 px-2 py-0.5 rounded bg-red-100 text-red-700 text-[11px] font-semibold">Libur: ' + escapeHtml(res.holiday_name) + "</span>";
                        }
                    });

                    if (adaBentrok) {
                        floatingSummary.innerHTML =
                            '<span class="text-red-700 font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1"></i>' +
                            escapeHtml(pesanBentrok) + "</span>";
                        if (btnAddToCart) btnAddToCart.disabled = true;
                    } else {
                        floatingSummary.innerHTML =
                            "<strong>" + escapeHtml(tableNames.join(", ")) + "</strong> &bull; " +
                            escapeHtml(activeDateLabel) + holidayBadge + " &bull; Terpilih <strong>" +
                            totalJam + " jam</strong> &bull; Total <strong>" + formatRupiah(grandTotal) + "</strong>" +
                            ' <span class="text-xs font-semibold text-green-700"><i class="fa-solid fa-circle-check ml-1"></i>Tersedia</span>';
                        if (btnAddToCart) btnAddToCart.disabled = false;
                    }
                    syncFooterPadding();
                }).catch(function () {
                    // Tetap izinkan server keranjang_tambah.php memvalidasi ulang
                });
            }

            window.addEventListener("resize", syncFooterPadding);

            function clearSelection() {
                getSelectedSlots().forEach(function (slot) {
                    slot.classList.remove("selected");
                    if (!slot.classList.contains("disabled")) {
                        var statusLabel = slot.querySelector(".booking-slot-status");
                        if (statusLabel) statusLabel.textContent = "Tersedia";
                    }
                });
                updateFloatingBar();
            }

            if (btnCancelSelection) {
                btnCancelSelection.addEventListener("click", clearSelection);
            }

            // =========================================================================
            // 5. KERANJANG SESSION PHP (keranjang_tambah.php & keranjang_hapus.php)
            // =========================================================================
            if (btnAddToCart) {
                btnAddToCart.addEventListener("click", function () {
                    var selected = getSelectedSlots();
                    if (selected.length === 0) return;

                    var groups = groupSelectedSlots(selected).map(function (g) {
                        return {
                            id_meja: g.id_meja,
                            tanggal: g.tanggal,
                            id_waktu: g.id_waktu
                        };
                    });

                    var originalHtml = btnAddToCart.innerHTML;
                    btnAddToCart.disabled = true;
                    btnAddToCart.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

                    fetch("keranjang_tambah.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json", "Accept": "application/json" },
                        body: JSON.stringify({ items: groups })
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (!data || !data.success) {
                                showToast((data && data.message) || "Gagal menambahkan ke keranjang.", true);
                                if (data && data.bentrok) {
                                    selectDateViaApi(activeDateIso, false);
                                }
                                return;
                            }

                            cartItems = Array.isArray(data.cart) ? data.cart : cartItems;
                            clearSelection();
                            renderCart();
                            showToast(data.message || "Berhasil ditambahkan ke keranjang.", false);
                        })
                        .catch(function () {
                            showToast("Terjadi gangguan koneksi saat menyimpan ke keranjang.", true);
                        })
                        .finally(function () {
                            btnAddToCart.disabled = false;
                            btnAddToCart.innerHTML = originalHtml;
                        });
                });
            }

            function renderCart() {
                var totalSlots = 0;
                var grandTotal = 0;

                cartItems.forEach(function (item) {
                    var count = Array.isArray(item.slots) ? item.slots.length : 0;
                    totalSlots += count;
                    grandTotal += count * (parseFloat(item.harga_per_jam) || 0);
                });

                if (cartBadgeCount) cartBadgeCount.textContent = String(totalSlots);
                if (cartTotalPrice) cartTotalPrice.textContent = formatRupiah(grandTotal);
                if (!cartItemsContainer) return;

                if (cartItems.length === 0) {
                    cartItemsContainer.innerHTML =
                        '<p class="text-sm text-gray-500 text-center py-6">Keranjang booking masih kosong. Silakan pilih slot waktu pada meja yang tersedia.</p>';
                    return;
                }

                var html = "";
                cartItems.forEach(function (item) {
                    var daftarJam = (item.slots || []).map(function (s) {
                        return s.label || (s.waktu_mulai + " - " + s.waktu_selesai);
                    }).join(", ");
                    var count = (item.slots || []).length;
                    var subtotal = count * (parseFloat(item.harga_per_jam) || 0);
                    var holidayNote = (item.is_holiday && item.holiday_name)
                        ? ' <span class="text-[10px] font-semibold text-red-600">(' + escapeHtml(item.holiday_name) + ")</span>"
                        : "";

                    html +=
                        '<div class="booking-cart-item">' +
                            "<div>" +
                                '<div class="font-heading font-bold text-burgundy text-base">' + escapeHtml(item.nama_meja) + "</div>" +
                                '<div class="text-xs text-gray-600 mt-0.5">' + escapeHtml(item.tanggal_label || item.tanggal) + " &bull; " + count + " jam" + holidayNote + "</div>" +
                                '<div class="text-xs font-medium text-mahjong-red mt-1">' + escapeHtml(daftarJam) + "</div>" +
                                '<div class="text-xs font-bold text-burgundy mt-1.5">' + formatRupiah(subtotal) + "</div>" +
                            "</div>" +
                            '<button type="button" class="booking-cart-remove" data-cart-key="' + escapeHtml(item.key) + '" title="Hapus dari keranjang">' +
                                '<i class="fa-solid fa-trash-can"></i>' +
                            "</button>" +
                        "</div>";
                });

                cartItemsContainer.innerHTML = html;

                cartItemsContainer.querySelectorAll(".booking-cart-remove").forEach(function (btn) {
                    btn.addEventListener("click", function () {
                        var key = btn.getAttribute("data-cart-key");
                        if (!key) return;
                        fetch("keranjang_hapus.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json", "Accept": "application/json" },
                            body: JSON.stringify({ key: key })
                        })
                            .then(function (r) { return r.json(); })
                            .then(function (data) {
                                if (data && data.success) {
                                    cartItems = Array.isArray(data.cart) ? data.cart : [];
                                    renderCart();
                                    showToast(data.message || "Item dihapus dari keranjang.", false);
                                } else {
                                    showToast((data && data.message) || "Gagal menghapus item.", true);
                                }
                            })
                            .catch(function () {
                                showToast("Gagal terhubung ke server.", true);
                            });
                    });
                });
            }

            if (cartToggleBtn && cartModal) {
                cartToggleBtn.addEventListener("click", function () {
                    renderCart();
                    cartModal.classList.add("active");
                });
            }
            if (cartModalClose && cartModal) {
                cartModalClose.addEventListener("click", function () {
                    cartModal.classList.remove("active");
                });
            }
            if (cartModal) {
                cartModal.addEventListener("click", function (event) {
                    if (event.target === cartModal) {
                        cartModal.classList.remove("active");
                    }
                });
            }
            if (btnCheckoutCart) {
                btnCheckoutCart.addEventListener("click", function () {
                    if (cartItems.length === 0) {
                        showToast("Keranjang booking masih kosong.", true);
                        return;
                    }
                    window.location.href = "checkout.php";
                });
            }

            // Inisialisasi awal kalender & keranjang
            renderCalendar();
            renderCart();
        });
    </script>
</body>
</html>
