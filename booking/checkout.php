<?php
    /**
     * Halaman Checkout Booking (booking/checkout.php)
     * -----------------------------------------------
     * Menampilkan data penyewa, ringkasan jadwal yang dipilih dari keranjang,
     * aturan booking, serta pilihan metode pembayaran sebelum dikirim ke bayar.php.
     */
    date_default_timezone_set('Asia/Jakarta');

    require_once("../includes/auth_check.php");
    wajib_login('../');

    require_once("../config/connection.php");
    require_once("../class/Meja.php");
    require_once("../class/Booking.php");
    require_once("api_libur.php");

    $prefix        = '../';
    $judul_halaman = 'Checkout Booking - Mahjong House';
    $halaman_aktif = 'booking';

    $cart = $_SESSION['booking_cart'] ?? [];
    if (empty($cart)) {
        $_SESSION['notif_error'] = 'Keranjang booking masih kosong. Silakan pilih jadwal terlebih dahulu.';
        header('Location: keranjang.php');
        exit;
    }

    // Ambil flash error jika redirect dari bayar.php
    $notif_error = $_SESSION['notif_error'] ?? '';
    if ($notif_error !== '') {
        unset($_SESSION['notif_error']);
    }

    $old_input = $_SESSION['checkout_old'] ?? [];
    unset($_SESSION['checkout_old']);

    $user_name = $_SESSION['nama'] ?? '';
    $user_role = $_SESSION['role'] ?? 'customer';
    $user_id   = $_SESSION['user_id'] ?? '';

    $user_data   = ['nama' => $user_name, 'email' => '', 'no_telp' => ''];
    $items_view  = [];
    $total_slot  = 0;
    $grand_total = 0.0;
    $today       = date('Y-m-d');
    $max_date    = (new DateTime($today))->modify('+13 days')->format('Y-m-d');

    try {
        $conn       = $db_mahjong->getConnection();
        $meja_model = new Meja($conn);

        // Query langsung ke tabel users agar tetap berjalan pada struktur DB lokal maupun lengkap
        $stmtUser = $conn->prepare("SELECT id_user, nama, email, no_telp FROM users WHERE id_user = ? LIMIT 1");
        $stmtUser->execute([$user_id]);
        $rowUser = $stmtUser->fetch();
        if ($rowUser) {
            $user_data = $rowUser;
        }

        // Validasi ulang semua item keranjang terhadap database
        foreach ($cart as $key => $item) {
            $id_meja = $item['id_meja'] ?? '';
            $tanggal = $item['tanggal'] ?? '';
            $slots   = $item['slots'] ?? [];

            if ($id_meja === '' || $tanggal === '' || empty($slots)) {
                unset($_SESSION['booking_cart'][$key]);
                continue;
            }

            if ($tanggal < $today || $tanggal > $max_date) {
                $_SESSION['notif_error'] = 'Terdapat tanggal booking di luar batas 2 minggu. Silakan periksa kembali keranjang Anda.';
                header('Location: keranjang.php');
                exit;
            }

            $meja = $meja_model->getById($id_meja);
            if (!$meja || empty($meja['bisa_dibooking'])) {
                $_SESSION['notif_error'] = 'Salah satu meja di keranjang sedang tidak tersedia. Silakan periksa kembali keranjang Anda.';
                header('Location: keranjang.php');
                exit;
            }

            $slot_ids     = array_column($slots, 'id_waktu');
            $placeholders = implode(',', array_fill(0, count($slot_ids), '?'));
            $sqlCek = "SELECT db.id_waktu
                       FROM detail_booking db
                       JOIN booking b ON db.id_booking = b.id_booking
                       WHERE b.id_meja = ? AND b.tanggal_booking = ? AND db.id_waktu IN ({$placeholders})";
            $stmtCek = $conn->prepare($sqlCek);
            $stmtCek->execute(array_merge([$id_meja, $tanggal], $slot_ids));
            if ($stmtCek->fetch()) {
                $_SESSION['notif_error'] = 'Salah satu slot pada ' . $meja['nama_meja'] . ' baru saja dibooking pengguna lain. Silakan perbarui keranjang Anda.';
                header('Location: keranjang.php');
                exit;
            }

            $harga_per_jam = (float) $meja['harga'];
            $durasi        = count($slots);
            $subtotal      = $durasi * $harga_per_jam;
            $info_libur    = cek_info_tanggal_libur($tanggal);

            // Perbarui cache session dengan harga & nama terbaru dari DB
            $_SESSION['booking_cart'][$key]['harga_per_jam'] = $harga_per_jam;
            $_SESSION['booking_cart'][$key]['nama_meja']     = $meja['nama_meja'];

            $total_slot  += $durasi;
            $grand_total += $subtotal;

            $items_view[] = [
                'id_meja'       => $id_meja,
                'nama_meja'     => $meja['nama_meja'],
                'tanggal'       => $tanggal,
                'tanggal_label' => $item['tanggal_label'] ?? $tanggal,
                'harga_per_jam' => $harga_per_jam,
                'durasi'        => $durasi,
                'subtotal'      => $subtotal,
                'is_holiday'    => $info_libur['is_holiday'],
                'holiday_name'  => $info_libur['holiday_name'],
                'is_weekend'    => $info_libur['is_weekend'],
                'slots'         => $slots,
            ];
        }
    } catch (PDOException $e) {
        $_SESSION['notif_error'] = 'Terjadi kesalahan saat menyiapkan checkout. Silakan coba lagi.';
        header('Location: keranjang.php');
        exit;
    }

    if (empty($items_view)) {
        $_SESSION['notif_error'] = 'Keranjang booking masih kosong.';
        header('Location: keranjang.php');
        exit;
    }

    // Token CSRF agar form tidak disubmit ganda / dipalsukan
    if (empty($_SESSION['booking_csrf'])) {
        $_SESSION['booking_csrf'] = bin2hex(random_bytes(16));
    }
    $csrf_token = $_SESSION['booking_csrf'];

    $val_nama    = $old_input['nama_penyewa'] ?? ($user_data['nama'] ?? '');
    $val_email   = $old_input['email_penyewa'] ?? ($user_data['email'] ?? '');
    $val_telp    = $old_input['no_telp'] ?? ($user_data['no_telp'] ?? '');
    $val_catatan = $old_input['catatan'] ?? '';
    $val_metode  = $old_input['metode_bayar'] ?? 'qris';

    $metode_pembayaran = [
        'qris' => [
            'nama'  => 'QRIS',
            'desc'  => 'Scan QR via BCA, Mandiri, GoPay, OVO, DANA, ShopeePay (instan)',
            'icon'  => 'fa-qrcode',
        ],
        'transfer_bca' => [
            'nama'  => 'Transfer Bank / Virtual Account BCA',
            'desc'  => 'Konfirmasi otomatis langsung tercatat Lunas',
            'icon'  => 'fa-building-columns',
        ],
        'transfer_mandiri' => [
            'nama'  => 'Transfer Bank / Virtual Account Mandiri',
            'desc'  => 'Konfirmasi otomatis langsung tercatat Lunas',
            'icon'  => 'fa-landmark',
        ],
        'ewallet' => [
            'nama'  => 'E-Wallet (GoPay / OVO / DANA)',
            'desc'  => 'Pembayaran digital cepat tanpa biaya tambahan',
            'icon'  => 'fa-wallet',
        ],
    ];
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

            <!-- Judul + Langkah -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div class="booking-page-head !mb-0">
                    <div class="booking-page-icon">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <div>
                        <h1 class="booking-page-title">Checkout &amp; Pembayaran</h1>
                        <p class="booking-page-subtitle">Lengkapi data penyewa, setujui aturan bermain, lalu pilih metode pembayaran.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold">
                    <a href="form.php" class="px-3 py-1.5 rounded-full bg-beige text-burgundy hover:bg-gold transition">1. Pilih Jadwal</a>
                    <i class="fa-solid fa-chevron-right text-gray-400"></i>
                    <a href="keranjang.php" class="px-3 py-1.5 rounded-full bg-beige text-burgundy hover:bg-gold transition">2. Keranjang</a>
                    <i class="fa-solid fa-chevron-right text-gray-400"></i>
                    <span class="px-3 py-1.5 rounded-full bg-mahjong-red text-white border border-gold">3. Checkout</span>
                </div>
            </div>

            <?php if ($notif_error !== '') { ?>
                <div class="auth-error-box">
                    <span><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo htmlspecialchars($notif_error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <form method="POST" action="bayar.php" id="checkoutForm" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                <!-- Kolom Kiri: Data Penyewa, Aturan, Metode Pembayaran -->
                <div class="lg:col-span-2 flex flex-col gap-6">

                    <!-- 1. Data Penyewa -->
                    <section class="bg-white border border-gold/70 rounded-xl p-6 shadow-sm">
                        <h2 class="font-heading text-xl font-bold text-burgundy pb-3 border-b border-gold/40 mb-4 flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-mahjong-red text-gold text-xs flex items-center justify-center font-body font-bold">1</span>
                            Data Penyewa
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label for="nama_penyewa" class="form-label">Nama Lengkap Penyewa <span class="text-red-600">*</span></label>
                                <input type="text" id="nama_penyewa" name="nama_penyewa" class="form-input" required maxlength="100"
                                       value="<?php echo htmlspecialchars($val_nama, ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="Masukkan nama lengkap">
                            </div>

                            <div class="form-group">
                                <label for="no_telp" class="form-label">Nomor WhatsApp / HP <span class="text-red-600">*</span></label>
                                <input type="tel" id="no_telp" name="no_telp" class="form-input" required maxlength="20"
                                       value="<?php echo htmlspecialchars($val_telp, ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="08xxxxxxxxxx">
                            </div>

                            <div class="form-group md:col-span-2">
                                <label for="email_penyewa" class="form-label">Email Konfirmasi</label>
                                <input type="email" id="email_penyewa" name="email_penyewa" class="form-input" maxlength="255"
                                       value="<?php echo htmlspecialchars($val_email, ENT_QUOTES, 'UTF-8'); ?>"
                                       placeholder="nama@email.com">
                                <span class="form-hint">Data akun otomatis diisi. Anda dapat memperbarui kontak khusus booking ini.</span>
                            </div>

                            <div class="form-group md:col-span-2">
                                <label for="catatan" class="form-label">Catatan Tambahan (Opsional)</label>
                                <textarea id="catatan" name="catatan" rows="2" maxlength="300"
                                          class="w-full px-3.5 py-2.5 text-sm bg-ivory border border-gray-300 rounded-md focus:outline-none focus:border-gold transition"
                                          placeholder="Contoh: Butuh panduan pemula / kursi tambahan..."><?php echo htmlspecialchars($val_catatan, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- 2. Metode Pembayaran -->
                    <section class="bg-white border border-gold/70 rounded-xl p-6 shadow-sm">
                        <h2 class="font-heading text-xl font-bold text-burgundy pb-3 border-b border-gold/40 mb-4 flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-mahjong-red text-gold text-xs flex items-center justify-center font-body font-bold">2</span>
                            Metode Pembayaran
                        </h2>

                        <div class="grid grid-cols-1 gap-3">
                            <?php foreach ($metode_pembayaran as $kode => $info) { ?>
                                <?php $checked = ($val_metode === $kode); ?>
                                <label class="flex items-start gap-3.5 p-4 rounded-xl border cursor-pointer transition hover:border-gold <?php echo $checked ? 'border-mahjong-red bg-beige/40' : 'border-gray-300 bg-ivory'; ?>" data-method-card>
                                    <input type="radio" name="metode_bayar" value="<?php echo htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?>"
                                           class="mt-1 accent-mahjong-red w-4 h-4 cursor-pointer"
                                           <?php echo $checked ? 'checked' : ''; ?> required>
                                    <div class="w-10 h-10 rounded-lg bg-burgundy text-gold flex items-center justify-center shrink-0">
                                        <i class="fa-solid <?php echo htmlspecialchars($info['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-bold text-burgundy"><?php echo htmlspecialchars($info['nama'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="text-xs text-gray-600 mt-0.5"><?php echo htmlspecialchars($info['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                </label>
                            <?php } ?>
                        </div>
                    </section>

                    <!-- 3. Aturan & Ketentuan -->
                    <section class="bg-white border border-gold/70 rounded-xl p-6 shadow-sm">
                        <h2 class="font-heading text-xl font-bold text-burgundy pb-3 border-b border-gold/40 mb-4 flex items-center gap-2">
                            <span class="w-7 h-7 rounded-full bg-mahjong-red text-gold text-xs flex items-center justify-center font-body font-bold">3</span>
                            Aturan &amp; Ketentuan Booking
                        </h2>

                        <ul class="space-y-2 text-sm text-gray-700 mb-4">
                            <li class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-check text-gold mt-1"></i>
                                <span>Harap tiba di lokasi maksimal <strong>15 menit sebelum</strong> sesi bermain dimulai.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-check text-gold mt-1"></i>
                                <span>Durasi bermain dihitung sesuai slot waktu yang dibooking (toleransi keterlambatan tidak memperpanjang sesi).</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-check text-gold mt-1"></i>
                                <span>Area bermain <strong>bebas asap rokok</strong>. Dilarang merusak peralatan meja otomatis.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-check text-gold mt-1"></i>
                                <span>Booking yang sudah berstatus <strong>Lunas</strong> tidak dapat dibatalkan sepihak; perubahan jadwal hubungi admin via WhatsApp.</span>
                            </li>
                        </ul>

                        <label class="flex items-start gap-3 p-3.5 rounded-lg bg-ivory border border-gold/60 cursor-pointer">
                            <input type="checkbox" name="setuju_aturan" id="setuju_aturan" value="1" class="mt-0.5 w-4 h-4 accent-mahjong-red cursor-pointer" required>
                            <span class="text-xs sm:text-sm text-burgundy font-medium">
                                Saya telah membaca dan menyetujui seluruh aturan serta ketentuan booking di Mahjong House.
                            </span>
                        </label>
                    </section>
                </div>

                <!-- Kolom Kanan: Ringkasan Pesanan -->
                <aside class="bg-white border border-gold rounded-xl p-6 shadow-sm lg:sticky lg:top-24">
                    <h3 class="font-heading text-xl font-bold text-burgundy pb-3 border-b border-gold/50 mb-4">
                        Ringkasan Pesanan
                    </h3>

                    <div class="space-y-4 mb-5">
                        <?php foreach ($items_view as $item) { ?>
                            <div class="pb-3 border-b border-gray-200 last:border-b-0 last:pb-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-bold text-burgundy">
                                            <?php echo htmlspecialchars($item['nama_meja'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="text-xs text-gray-600 mt-0.5">
                                            <?php echo htmlspecialchars($item['tanggal_label'], ENT_QUOTES, 'UTF-8'); ?>
                                            &bull; <?php echo $item['durasi']; ?> jam
                                        </div>
                                        <?php if ($item['is_holiday']) { ?>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-semibold">
                                                Libur: <?php echo htmlspecialchars($item['holiday_name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        <?php } ?>
                                    </div>
                                    <div class="text-sm font-bold text-burgundy whitespace-nowrap">
                                        Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1 mt-2">
                                    <?php foreach ($item['slots'] as $slot) { ?>
                                        <span class="px-2 py-0.5 rounded bg-ivory border border-gold/50 text-[11px] font-medium text-mahjong-red">
                                            <?php echo htmlspecialchars($slot['label'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <div class="pt-3 border-t border-gold/50 space-y-2 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Total Durasi</span>
                            <span class="font-semibold text-burgundy"><?php echo $total_slot; ?> jam</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Biaya Layanan</span>
                            <span class="font-semibold text-green-700">Gratis</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-200">
                            <span class="font-bold text-burgundy">Total Bayar</span>
                            <span class="font-heading text-2xl font-bold text-mahjong-red">
                                Rp <?php echo number_format($grand_total, 0, ',', '.'); ?>
                            </span>
                        </div>
                    </div>

                    <button type="submit" id="btnBayarSekarang" class="mt-6 w-full h-12 booking-btn-cart flex items-center justify-center gap-2">
                        <i class="fa-solid fa-lock"></i> Bayar Sekarang
                    </button>

                    <a href="keranjang.php" class="mt-3 w-full h-10 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-burgundy hover:text-mahjong-red transition">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke Keranjang
                    </a>
                </aside>
            </form>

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
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Highlight kartu metode pembayaran yang dipilih
            var methodCards = document.querySelectorAll("[data-method-card]");
            methodCards.forEach(function (card) {
                var radio = card.querySelector('input[type="radio"]');
                if (!radio) {
                    return;
                }
                radio.addEventListener("change", function () {
                    methodCards.forEach(function (c) {
                        c.classList.remove("border-mahjong-red", "bg-beige/40");
                        c.classList.add("border-gray-300", "bg-ivory");
                    });
                    if (radio.checked) {
                        card.classList.remove("border-gray-300", "bg-ivory");
                        card.classList.add("border-mahjong-red", "bg-beige/40");
                    }
                });
            });

            // Cegah klik ganda saat proses pembayaran dikirim
            var form = document.getElementById("checkoutForm");
            var submitBtn = document.getElementById("btnBayarSekarang");
            if (form && submitBtn) {
                form.addEventListener("submit", function () {
                    if (form.checkValidity()) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses Pembayaran...';
                    }
                });
            }
        });
    </script>
</body>
</html>
