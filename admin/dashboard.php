<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../includes/auth_check.php");
    wajib_admin('../');

    // Muat koneksi dan class yang dibutuhkan (hanya untuk dibaca)
    require_once("../config/connection.php");
    require_once("../class/User.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");

    $prefix        = '../';
    $halaman_aktif = 'dashboard';
    $judul_halaman = 'Dashboard Admin';

    $conn          = $db_mahjong->getConnection();
    $user_model    = new User($conn);
    $meja_model    = new Meja($conn);
    $booking_model = new Booking($conn);

    // Siapkan nilai awal statistik
    $total_customer   = 0;
    $total_admin      = 0;
    $meja_aktif       = 0;
    $total_meja       = 0;
    $total_booking    = 0;
    $booking_hari_ini = 0;
    $total_pendapatan = 0;
    $error_db         = '';

    // Ambil data statistik dari masing-masing class
    try {
        $semua_user    = $user_model->getAll();
        $semua_meja    = $meja_model->getAll();
        $semua_booking = $booking_model->getAll();

        // Hitung jumlah customer dan admin yang aktif ('SU001')
        foreach($semua_user as $row) {
            if(($row['id_status_user'] ?? '') === 'SU001') {
                if($row['role'] === 'admin') {
                    $total_admin++;
                } else {
                    $total_customer++;
                }
            }
        }

        // Hitung jumlah meja yang bisa dibooking dari total meja
        $total_meja = count($semua_meja);
        foreach($semua_meja as $row) {
            if(!empty($row['bisa_dibooking'])) {
                $meja_aktif++;
            }
        }

        // Hitung total booking, booking hari ini, dan pendapatan (SB002 confirmed / SB003 completed)
        $hari_ini      = date('Y-m-d');
        $total_booking = count($semua_booking);
        foreach($semua_booking as $row) {
            if(($row['tanggal_booking'] ?? '') === $hari_ini) {
                $booking_hari_ini++;
            }
            if(in_array($row['id_status_book'] ?? '', ['SB002', 'SB003'], true)) {
                $total_pendapatan += (float) ($row['total_harga'] ?? 0);
            }
        }
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan, silakan coba lagi.';
    }

    include($prefix . 'includes/admin_header.php');
?>

    <!-- Header halaman -->
    <h1 class="adm-title">Dashboard Admin</h1>
    <p class="adm-subtitle">Selamat datang, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?>.</p>

    <!-- Pesan error jika gagal membaca database -->
    <?php if($error_db !== '') { ?>
        <div class="auth-error-box">
            <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php } ?>

    <!-- Kartu statistik (kerangka dasar yang bisa dikembangkan anggota lain) -->
    <div class="adm-stat-grid">
        <a href="user/index.php" class="adm-stat hover:border-gold transition">
            <span class="adm-stat-label">Customer Aktif</span>
            <span class="adm-stat-value"><?php echo $total_customer; ?></span>
        </a>

        <a href="user/index.php" class="adm-stat hover:border-gold transition">
            <span class="adm-stat-label">Admin Aktif</span>
            <span class="adm-stat-value"><?php echo $total_admin; ?></span>
        </a>

        <div class="adm-stat">
            <span class="adm-stat-label">Meja Aktif / Total Meja</span>
            <span class="adm-stat-value"><?php echo $meja_aktif . ' / ' . $total_meja; ?></span>
        </div>

        <div class="adm-stat">
            <span class="adm-stat-label">Total Booking</span>
            <span class="adm-stat-value"><?php echo $total_booking; ?></span>
        </div>

        <div class="adm-stat">
            <span class="adm-stat-label">Booking Hari Ini</span>
            <span class="adm-stat-value"><?php echo $booking_hari_ini; ?></span>
        </div>

        <div class="adm-stat">
            <span class="adm-stat-label">Total Pendapatan</span>
            <span class="adm-stat-value"><?php echo 'Rp ' . number_format($total_pendapatan, 0, ',', '.'); ?></span>
        </div>
    </div>

        </div>
    </main>

    <!-- JS halaman admin -->
    <script src="<?php echo $prefix; ?>assets/js/home.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $prefix; ?>assets/js/auth.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $prefix; ?>assets/js/admin.js?v=<?php echo time(); ?>"></script>
</body>
</html>
