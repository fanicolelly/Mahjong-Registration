<?php
    // Mulai sesi PHP native (sama seperti index.php agar navbar sinkron dengan status login)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Cek status login user dari session
    $is_login  = isset($_SESSION['user_id']);
    $user_name = $is_login && isset($_SESSION['nama']) ? $_SESSION['nama'] : '';
    $user_role = $is_login && isset($_SESSION['role']) ? $_SESSION['role'] : 'customer';

    // Tentukan URL booking dan riwayat berdasarkan status login
    $booking_url     = $is_login ? 'booking/form.php' : 'login.php?pesan=harus_login';
    $my_bookings_url = $is_login ? 'riwayat/index.php' : 'login.php?pesan=harus_login';

    /**
     * Helper untuk menggambar ilustrasi SVG Mahjong Tile secara akurat & tajam.
     *
     * @param string $suit    'wan' | 'tong' | 'tiao' | 'wind' | 'dragon' | 'flower' | 'season'
     * @param mixed  $val     1-9 untuk suit angka, 'E'/'S'/'W'/'N' untuk angin, 'R'/'G'/'W' untuk naga, 1-4 untuk bunga/musim
     * @param string $caption Keterangan singkat di bawah tile (opsional)
     * @param string $size    'sm' (untuk contoh tangan 14-17 tile) | 'md' (untuk galeri kenalan tile)
     * @return string HTML tile siap cetak
     */
    function renderMahjongTile($suit, $val, $caption = '', $size = 'md')
    {
        $isSmall = ($size === 'sm');
        $boxSizeClass = $isSmall ? 'tile-box-sm' : 'tile-box-md';

        $svgInner = '';
        $cornerLabel = '';

        // Warna standar ukiran tile Mahjong di atas ivory
        $red   = '#9B2529';
        $green = '#15803D';
        $blue  = '#1E3A8A';
        $dark  = '#2B090B';
        $gold  = '#C9A45C';

        if ($suit === 'wan') {
            $hanziNums = [1 => '一', 2 => '二', 3 => '三', 4 => '四', 5 => '五', 6 => '六', 7 => '七', 8 => '八', 9 => '九'];
            $numChar = isset($hanziNums[$val]) ? $hanziNums[$val] : $val;
            $cornerLabel = $val . 'W';
            $svgInner = '
                <text x="30" y="31" text-anchor="middle" font-size="24" font-weight="800" fill="' . $dark . '" font-family="serif">' . $numChar . '</text>
                <text x="30" y="64" text-anchor="middle" font-size="26" font-weight="800" fill="' . $red . '" font-family="serif">萬</text>
            ';
        } elseif ($suit === 'tong') {
            $cornerLabel = $val . 'T';
            $dot = function ($cx, $cy, $r, $color) {
                return '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="' . $color . '" stroke="#F8F4EC" stroke-width="1"/>'
                     . '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($r * 0.42) . '" fill="none" stroke="#F8F4EC" stroke-width="1.2"/>'
                     . '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($r * 0.16) . '" fill="#F8F4EC"/>';
            };

            if ($val == 1) {
                $svgInner = '
                    <circle cx="30" cy="40" r="21" fill="' . $green . '" opacity="0.16"/>
                    <circle cx="30" cy="40" r="18" fill="none" stroke="' . $green . '" stroke-width="2.5" stroke-dasharray="4 2"/>
                    <circle cx="30" cy="40" r="12" fill="' . $red . '"/>
                    <circle cx="30" cy="40" r="6" fill="#F8F4EC"/>
                    <circle cx="30" cy="40" r="3" fill="' . $gold . '"/>
                ';
            } elseif ($val == 2) {
                $svgInner = $dot(30, 25, 10, $green) . $dot(30, 55, 10, $blue);
            } elseif ($val == 3) {
                $svgInner = $dot(17, 20, 8, $blue) . $dot(30, 40, 8, $red) . $dot(43, 60, 8, $green);
            } elseif ($val == 4) {
                $svgInner = $dot(18, 24, 8.5, $blue) . $dot(42, 24, 8.5, $green)
                          . $dot(18, 56, 8.5, $green) . $dot(42, 56, 8.5, $blue);
            } elseif ($val == 5) {
                $svgInner = $dot(16, 20, 7.5, $blue) . $dot(44, 20, 7.5, $green)
                          . $dot(30, 40, 7.5, $red)
                          . $dot(16, 60, 7.5, $green) . $dot(44, 60, 7.5, $blue);
            } elseif ($val == 6) {
                $svgInner = $dot(19, 18, 7.5, $green) . $dot(41, 18, 7.5, $green)
                          . $dot(19, 43, 7.5, $red) . $dot(41, 43, 7.5, $red)
                          . $dot(19, 62, 7.5, $red) . $dot(41, 62, 7.5, $red);
            } elseif ($val == 7) {
                $svgInner = $dot(16, 15, 6.3, $green) . $dot(30, 21, 6.3, $green) . $dot(44, 27, 6.3, $green)
                          . $dot(19, 46, 6.8, $red) . $dot(41, 46, 6.8, $red)
                          . $dot(19, 64, 6.8, $red) . $dot(41, 64, 6.8, $red);
            } elseif ($val == 8) {
                for ($row = 0; $row < 4; $row++) {
                    $y = 14 + $row * 17;
                    $svgInner .= $dot(19, $y, 6.5, $blue) . $dot(41, $y, 6.5, $blue);
                }
            } elseif ($val == 9) {
                $colors = [$green, $red, $blue];
                for ($r = 0; $r < 3; $r++) {
                    $y = 18 + $r * 22;
                    for ($c = 0; $c < 3; $c++) {
                        $x = 14 + $c * 16;
                        $svgInner .= $dot($x, $y, 6.3, $colors[$r]);
                    }
                }
            }
        } elseif ($suit === 'tiao') {
            $cornerLabel = $val . 'B';
            $stick = function ($x, $y, $h, $color) {
                $mid = $y + ($h / 2);
                return '<rect x="' . ($x - 2.6) . '" y="' . $y . '" width="5.2" height="' . $h . '" rx="2" fill="' . $color . '"/>'
                     . '<line x1="' . ($x - 3.6) . '" y1="' . $y . '" x2="' . ($x + 3.6) . '" y2="' . $y . '" stroke="' . $color . '" stroke-width="2" stroke-linecap="round"/>'
                     . '<line x1="' . ($x - 3.6) . '" y1="' . $mid . '" x2="' . ($x + 3.6) . '" y2="' . $mid . '" stroke="#F8F4EC" stroke-width="1.5"/>'
                     . '<line x1="' . ($x - 3.6) . '" y1="' . ($y + $h) . '" x2="' . ($x + 3.6) . '" y2="' . ($y + $h) . '" stroke="' . $color . '" stroke-width="2" stroke-linecap="round"/>';
            };

            if ($val == 1) {
                // Ilustrasi burung khas 1 Tiao / 1 Bambu
                $svgInner = '
                    <path d="M18 58 C18 40, 26 30, 35 28 C42 26, 47 31, 44 38 C41 44, 34 48, 30 56 Z" fill="' . $green . '"/>
                    <circle cx="34" cy="23" r="6" fill="' . $green . '"/>
                    <circle cx="35.5" cy="22" r="1.4" fill="#F8F4EC"/>
                    <polygon points="40,21 48,23 40,25" fill="' . $gold . '"/>
                    <path d="M22 45 C14 38, 12 28, 18 22 C22 27, 24 35, 27 42 Z" fill="' . $red . '"/>
                    <path d="M26 57 L22 66 M32 57 L36 66" stroke="' . $dark . '" stroke-width="2" stroke-linecap="round"/>
                    <path d="M14 66 Q30 62 46 66" fill="none" stroke="' . $green . '" stroke-width="2.5" stroke-linecap="round"/>
                ';
            } elseif ($val == 2) {
                $svgInner = $stick(30, 13, 22, $blue) . $stick(30, 44, 22, $green);
            } elseif ($val == 3) {
                $svgInner = $stick(30, 13, 22, $green) . $stick(19, 44, 22, $green) . $stick(41, 44, 22, $green);
            } elseif ($val == 4) {
                $svgInner = $stick(19, 13, 22, $blue) . $stick(41, 13, 22, $green)
                          . $stick(19, 44, 22, $green) . $stick(41, 44, 22, $blue);
            } elseif ($val == 5) {
                $svgInner = $stick(15, 13, 22, $green) . $stick(45, 13, 22, $blue)
                          . $stick(30, 29, 22, $red)
                          . $stick(15, 45, 22, $blue) . $stick(45, 45, 22, $green);
            } elseif ($val == 6) {
                $svgInner = $stick(16, 13, 22, $green) . $stick(30, 13, 22, $green) . $stick(44, 13, 22, $green)
                          . $stick(16, 44, 22, $green) . $stick(30, 44, 22, $green) . $stick(44, 44, 22, $green);
            } elseif ($val == 7) {
                $svgInner = $stick(30, 9, 16, $red)
                          . $stick(16, 31, 16, $green) . $stick(30, 31, 16, $blue) . $stick(44, 31, 16, $green)
                          . $stick(16, 54, 16, $green) . $stick(30, 54, 16, $blue) . $stick(44, 54, 16, $green);
            } elseif ($val == 8) {
                $svgInner = $stick(14, 13, 20, $green) . $stick(46, 13, 20, $green)
                          . '<g transform="rotate(28 24 23)">' . $stick(24, 13, 20, $green) . '</g>'
                          . '<g transform="rotate(-28 36 23)">' . $stick(36, 13, 20, $green) . '</g>'
                          . $stick(14, 46, 20, $blue) . $stick(46, 46, 20, $blue)
                          . '<g transform="rotate(-28 24 56)">' . $stick(24, 46, 20, $blue) . '</g>'
                          . '<g transform="rotate(28 36 56)">' . $stick(36, 46, 20, $blue) . '</g>';
            } elseif ($val == 9) {
                $cols = [$green, $red, $blue];
                for ($c = 0; $c < 3; $c++) {
                    $x = 16 + $c * 14;
                    $svgInner .= $stick($x, 10, 16, $cols[$c]) . $stick($x, 32, 16, $cols[$c]) . $stick($x, 54, 16, $cols[$c]);
                }
            }
        } elseif ($suit === 'wind') {
            $winds = ['E' => '東', 'S' => '南', 'W' => '西', 'N' => '北'];
            $char = isset($winds[$val]) ? $winds[$val] : $val;
            $cornerLabel = $val;
            $svgInner = '<text x="30" y="51" text-anchor="middle" font-size="34" font-weight="800" fill="' . $dark . '" font-family="serif">' . $char . '</text>';
        } elseif ($suit === 'dragon') {
            if ($val === 'R') {
                $cornerLabel = '中';
                $svgInner = '<text x="30" y="52" text-anchor="middle" font-size="36" font-weight="800" fill="' . $red . '" font-family="serif">中</text>';
            } elseif ($val === 'G') {
                $cornerLabel = '發';
                $svgInner = '<text x="30" y="52" text-anchor="middle" font-size="34" font-weight="800" fill="' . $green . '" font-family="serif">發</text>';
            } else {
                $cornerLabel = '白';
                $svgInner = '
                    <rect x="12" y="14" width="36" height="52" rx="4" fill="none" stroke="' . $blue . '" stroke-width="3.2"/>
                    <rect x="17" y="19" width="26" height="42" rx="2" fill="none" stroke="' . $blue . '" stroke-width="1.3" stroke-dasharray="3 2"/>
                ';
            }
        } elseif ($suit === 'flower') {
            $flowers = [1 => '梅', 2 => '蘭', 3 => '菊', 4 => '竹'];
            $char = isset($flowers[$val]) ? $flowers[$val] : $val;
            $cornerLabel = $val;
            $svgInner = '
                <circle cx="30" cy="24" r="7" fill="' . $red . '" opacity="0.16"/>
                <text x="30" y="29" text-anchor="middle" font-size="14" font-weight="800" fill="' . $red . '">' . $val . '</text>
                <text x="30" y="58" text-anchor="middle" font-size="28" font-weight="800" fill="' . $red . '" font-family="serif">' . $char . '</text>
            ';
        } elseif ($suit === 'season') {
            $seasons = [1 => '春', 2 => '夏', 3 => '秋', 4 => '冬'];
            $char = isset($seasons[$val]) ? $seasons[$val] : $val;
            $cornerLabel = $val;
            $svgInner = '
                <circle cx="30" cy="24" r="7" fill="' . $blue . '" opacity="0.14"/>
                <text x="30" y="29" text-anchor="middle" font-size="14" font-weight="800" fill="' . $blue . '">' . $val . '</text>
                <text x="30" y="58" text-anchor="middle" font-size="28" font-weight="800" fill="' . $blue . '" font-family="serif">' . $char . '</text>
            ';
        } elseif ($suit === 'animal') {
            // 4 Tile Hewan khusus Singapore & Malaysian Mahjong
            if ($val === 'cat') {
                $cornerLabel = '貓';
                $svgInner = '
                    <text x="46" y="20" text-anchor="middle" font-size="13" font-weight="800" fill="' . $red . '" font-family="serif">貓</text>
                    <polygon points="18,34 21,21 28,29" fill="' . $dark . '"/>
                    <polygon points="42,34 39,21 32,29" fill="' . $dark . '"/>
                    <circle cx="30" cy="39" r="12" fill="' . $dark . '"/>
                    <circle cx="25.5" cy="37" r="1.8" fill="' . $gold . '"/>
                    <circle cx="34.5" cy="37" r="1.8" fill="' . $gold . '"/>
                    <polygon points="28,41 32,41 30,43.5" fill="' . $red . '"/>
                    <path d="M13 39 L21 40 M13 43 L21 42 M47 39 L39 40 M47 43 L39 42" stroke="' . $dark . '" stroke-width="1.4" stroke-linecap="round"/>
                    <path d="M22 50 C20 62, 40 62, 38 50 Z" fill="' . $red . '"/>
                    <path d="M38 57 C46 57, 48 48, 43 45" fill="none" stroke="' . $dark . '" stroke-width="2.5" stroke-linecap="round"/>
                ';
            } elseif ($val === 'mouse') {
                $cornerLabel = '鼠';
                $svgInner = '
                    <text x="46" y="20" text-anchor="middle" font-size="13" font-weight="800" fill="' . $blue . '" font-family="serif">鼠</text>
                    <circle cx="22" cy="31" r="6" fill="' . $blue . '"/>
                    <circle cx="34" cy="29" r="6" fill="' . $blue . '"/>
                    <circle cx="22" cy="31" r="3" fill="#E8D5B5"/>
                    <circle cx="34" cy="29" r="3" fill="#E8D5B5"/>
                    <ellipse cx="30" cy="46" rx="13" ry="10" fill="' . $blue . '"/>
                    <circle cx="23" cy="43" r="1.5" fill="#F8F4EC"/>
                    <circle cx="17" cy="46" r="2" fill="' . $red . '"/>
                    <path d="M43 48 C50 48, 51 58, 43 62 C36 65, 24 64, 18 61" fill="none" stroke="' . $blue . '" stroke-width="2.2" stroke-linecap="round"/>
                ';
            } elseif ($val === 'rooster') {
                $cornerLabel = '雞';
                $svgInner = '
                    <text x="46" y="20" text-anchor="middle" font-size="13" font-weight="800" fill="' . $red . '" font-family="serif">雞</text>
                    <path d="M24 25 C22 19, 27 18, 28 22 C30 17, 35 18, 34 23 C37 20, 40 23, 36 27 Z" fill="' . $red . '"/>
                    <circle cx="29" cy="31" r="6.5" fill="' . $gold . '"/>
                    <circle cx="27" cy="30" r="1.4" fill="' . $dark . '"/>
                    <polygon points="23,31 17,33 23,35" fill="' . $red . '"/>
                    <path d="M24 37 C20 48, 25 58, 36 57 C43 56, 47 47, 44 39 C41 43, 35 42, 33 36 Z" fill="' . $red . '"/>
                    <path d="M41 42 C47 36, 50 41, 45 48" fill="none" stroke="' . $green . '" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M27 57 L25 65 M34 57 L36 65" stroke="' . $dark . '" stroke-width="2" stroke-linecap="round"/>
                ';
            } else {
                $cornerLabel = '蜈';
                $svgInner = '
                    <text x="46" y="20" text-anchor="middle" font-size="13" font-weight="800" fill="' . $green . '" font-family="serif">蜈</text>
                    <path d="M26 20 L22 14 M34 20 L38 14" stroke="' . $red . '" stroke-width="1.8" stroke-linecap="round"/>
                    <circle cx="30" cy="23" r="4.5" fill="' . $red . '"/>
                    <circle cx="30" cy="32" r="4.2" fill="' . $green . '"/>
                    <circle cx="30" cy="40" r="4.2" fill="' . $dark . '"/>
                    <circle cx="30" cy="48" r="4.2" fill="' . $green . '"/>
                    <circle cx="30" cy="56" r="4" fill="' . $dark . '"/>
                    <circle cx="30" cy="63" r="3.2" fill="' . $green . '"/>
                    <path d="M25 31 L18 29 M35 31 L42 29 M25 39 L18 38 M35 39 L42 38 M25 47 L18 47 M35 47 L42 47 M25 55 L19 57 M35 55 L41 57" stroke="' . $red . '" stroke-width="1.6" stroke-linecap="round"/>
                ';
            }
        }

        $html = '<div class="tile-item">';
        $html .= '<div class="tile-box ' . $boxSizeClass . '">';
        if ($cornerLabel !== '' && !$isSmall) {
            $html .= '<span class="tile-corner">' . htmlspecialchars($cornerLabel, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $html .= '<svg viewBox="0 0 60 80" class="tile-svg">' . $svgInner . '</svg>';
        $html .= '</div>';

        if ($caption !== '') {
            $html .= '<span class="tile-caption">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Helper untuk mencetak deretan tile (misal contoh kombinasi atau 14/17 tile tangan menang).
     */
    function renderTileGroup($tiles, $size = 'sm')
    {
        $out = '<div class="tile-strip">';
        foreach ($tiles as $t) {
            $out .= renderMahjongTile($t[0], $t[1], '', $size);
        }
        $out .= '</div>';
        return $out;
    }
?>
<!DOCTYPE html>
<html lang="id" class="tutorial-page">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutorial Bermain Mahjong - Mahjong House</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS (menggunakan konfigurasi tema & kelas komponen dari assets/css/tailwind.css) -->
    <?php include 'includes/tailwind.php'; ?>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="tutorial-body">

    <!-- NAVBAR -->
    <header class="navbar-wrapper">
        <div class="container">
            <nav class="navbar">
                <!-- Logo brand -->
                <a href="index.php" class="brand">
                    <img src="assets/img/logo.svg" alt="Logo Mahjong House" class="brand-icon">
                    <span>Mahjong <span class="gold">House</span></span>
                </a>

                <!-- Tombol hamburger mobile -->
                <button class="hamburger" id="navHamburger" aria-label="Menu navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <!-- Menu navigasi -->
                <div class="nav-menu-container" id="navMenuContainer">
                    <ul class="nav-menu">
                        <li><a href="index.php" class="nav-link">Home</a></li>
                        <li><a href="tutorial.php" class="nav-link active">Tutorial</a></li>
                        <li><a href="<?php echo $booking_url; ?>" class="nav-link">Booking</a></li>
                        <li><a href="<?php echo $my_bookings_url; ?>" class="nav-link">My Bookings</a></li>
                    </ul>

                    <div class="nav-actions">
                        <?php if (!$is_login) { ?>
                            <a href="login.php" class="btn-nav-login">Login</a>
                            <a href="register.php" class="btn-nav-signup">Sign Up</a>
                        <?php } else { ?>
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
                                    <?php if ($user_role === 'admin') { ?>
                                        <a href="admin/dashboard.php" class="dropdown-item">
                                            <i class="fa-solid fa-gauge-high"></i> Dashboard Admin
                                        </a>
                                    <?php } ?>
                                    <a href="profil.php" class="dropdown-item">
                                        <i class="fa-solid fa-id-card"></i> Profil
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="logout.php" class="dropdown-item">
                                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                                    </a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main>
        <!-- HERO BANNER TUTORIAL (reuse .hero, .hero-title, .gold-gradient) -->
        <section class="hero">
            <div class="container">
                <div class="tutorial-hero-wrap">
                    <span class="tutorial-hero-badge">
                        <i class="fa-solid fa-book-open"></i> Panduan Lengkap Pemula
                    </span>
                    <h1 class="hero-title">
                        Cara Bermain <span class="gold-gradient">Mahjong</span>
                    </h1>
                    <p class="tutorial-hero-desc">
                        Pelajari dari nol mulai dari pengenalan seluruh jenis tile, persiapan awal di meja, alur giliran bermain, sampai berbagai sistem aturan populer dunia lengkap dengan contoh tangan menangnya.
                    </p>

                    <!-- Navigasi Cepat Antar Bagian -->
                    <div class="tutorial-quick-nav">
                        <a href="#pengenalan-tile" class="tutorial-quick-link">1. Kenalan Tile</a>
                        <a href="#konteks-awal" class="tutorial-quick-link">2. Persiapan Awal</a>
                        <a href="#sistem-main" class="tutorial-quick-link">3. Alur &amp; Kombinasi</a>
                        <a href="#varian-sistem" class="tutorial-quick-link">4. Sistem &amp; Cara Menang</a>
                        <a href="#perbandingan" class="tutorial-quick-link">5. Tabel Ringkasan</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================================================================
             BAGIAN 1: PENGENALAN TILE MAHJONG
             ================================================================== -->
        <section id="pengenalan-tile" class="tutorial-section-light">
            <div class="container">
                <div class="section-header tutorial-section-head">
                    <span class="section-tag">Langkah 1 &bull; Komponen Permainan</span>
                    <h2 class="section-title">Mengenal Jenis-Jenis Tile Mahjong</h2>
                    <p class="tutorial-section-desc">
                        Satu set Mahjong standar terdiri dari <strong>144 tile</strong> (atau <strong>136 tile</strong> jika tidak memakai Bunga &amp; Musim). Hampir semua tile memiliki <strong>4 keping identik</strong> untuk tiap jenisnya.
                    </p>
                </div>

                <!-- Filter Kategori Tile (Interaktif via jQuery) -->
                <div class="tutorial-filter-bar" id="tileFilterBar">
                    <button type="button" data-filter="all" class="tile-filter-btn active">Semua Tile (144)</button>
                    <button type="button" data-filter="wan" class="tile-filter-btn">Wan / Karakter (36)</button>
                    <button type="button" data-filter="tong" class="tile-filter-btn">Tong / Bulat (36)</button>
                    <button type="button" data-filter="tiao" class="tile-filter-btn">Tiao / Bambu (36)</button>
                    <button type="button" data-filter="honor" class="tile-filter-btn">Angin &amp; Naga (28)</button>
                    <button type="button" data-filter="bonus" class="tile-filter-btn">Bunga &amp; Musim (8)</button>
                    <button type="button" data-filter="animal" class="tile-filter-btn">Hewan SG/MY (4)</button>
                </div>

                <div class="tile-group-list">
                    <!-- 1. SUIT WAN (CHARACTERS) -->
                    <div class="tile-group-card" data-category="wan">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-red">Suit Angka 1</span>
                                    <h3 class="tile-group-title">Wan / Character (萬子)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Menampilkan angka Mandarin <strong>1 sampai 9</strong> di atas aksara merah <strong>萬 (Wan)</strong>. <br>Ada 9 jenis &times; 4 keping = <strong>36 tile</strong>.
                                </p>
                            </div>
                            <span class="tile-pill-note">Bisa dibuat Urutan (Chi) &amp; Kembar (Pung/Kong)</span>
                        </div>
                        <div class="tile-grid-suit">
                            <?php
                                $wanLabels = [
                                    1 => '1 Wan (一)', 2 => '2 Wan (二)', 3 => '3 Wan (三)',
                                    4 => '4 Wan (四)', 5 => '5 Wan (五)', 6 => '6 Wan (六)',
                                    7 => '7 Wan (七)', 8 => '8 Wan (八)', 9 => '9 Wan (九)',
                                ];
                                for ($i = 1; $i <= 9; $i++) {
                                    echo renderMahjongTile('wan', $i, $wanLabels[$i], 'md');
                                }
                            ?>
                        </div>
                    </div>

                    <!-- 2. SUIT TONG (DOTS) -->
                    <div class="tile-group-card" data-category="tong">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-red">Suit Angka 2</span>
                                    <h3 class="tile-group-title">Tong / Dots / Lingkaran (筒子)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Ditandai jumlah bulatan/koin dari <strong>1 sampai 9</strong>. <br>Angka 1 Tong berupa 1 lingkaran bunga besar. <br>Ada 9 jenis &times; 4 keping = <strong>36 tile</strong>.
                                </p>
                            </div>
                            <span class="tile-pill-note">Bisa dibuat Urutan (Chi) &amp; Kembar (Pung/Kong)</span>
                        </div>
                        <div class="tile-grid-suit">
                            <?php
                                for ($i = 1; $i <= 9; $i++) {
                                    echo renderMahjongTile('tong', $i, $i . ' Tong', 'md');
                                }
                            ?>
                        </div>
                    </div>

                    <!-- 3. SUIT TIAO (BAMBOO) -->
                    <div class="tile-group-card" data-category="tiao">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-red">Suit Angka 3</span>
                                    <h3 class="tile-group-title">Tiao / Bamboo / Bambu (條子)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Ditandai jumlah batang bambu <strong>2 sampai 9</strong>, sedangkan <strong>1 Tiao bergambar burung</strong>. <br>Ada 9 jenis &times; 4 keping = <strong>36 tile</strong>.
                                </p>
                            </div>
                            <span class="tile-pill-note">Bisa dibuat Urutan (Chi) &amp; Kembar (Pung/Kong)</span>
                        </div>
                        <div class="tile-grid-suit">
                            <?php
                                for ($i = 1; $i <= 9; $i++) {
                                    $cap = ($i === 1) ? '1 Tiao (Burung)' : $i . ' Tiao';
                                    echo renderMahjongTile('tiao', $i, $cap, 'md');
                                }
                            ?>
                        </div>
                    </div>

                    <!-- 4. HONOR TILES (WINDS & DRAGONS) -->
                    <div class="tile-group-card" data-category="honor">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-dark">Honor Tiles</span>
                                    <h3 class="tile-group-title">Tile Angin &amp; Naga (字牌)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Bukan angka, sehingga <strong>tidak bisa diurutkan (Chi)</strong>. <br>Hanya bisa dijadikan kembar 2 (Pair), kembar 3 (Pung), atau kembar 4 (Kong). <br>Total 7 jenis &times; 4 keping = <strong>28 tile</strong>.
                                </p>
                            </div>
                            <span class="tile-pill-note">Hanya Kembar (Pair / Pung / Kong)</span>
                        </div>

                        <div class="tutorial-grid-2">
                            <!-- Angin -->
                            <div class="tile-subbox">
                                <h4 class="tile-subbox-title">
                                    <i class="fa-solid fa-compass text-mahjong-red"></i> 4 Tile Angin / Feng (風) — 16 keping
                                </h4>
                                <div class="tile-grid-4">
                                    <?php
                                        echo renderMahjongTile('wind', 'E', 'Timur (East)', 'md');
                                        echo renderMahjongTile('wind', 'S', 'Selatan (South)', 'md');
                                        echo renderMahjongTile('wind', 'W', 'Barat (West)', 'md');
                                        echo renderMahjongTile('wind', 'N', 'Utara (North)', 'md');
                                    ?>
                                </div>
                            </div>

                            <!-- Naga -->
                            <div class="tile-subbox">
                                <h4 class="tile-subbox-title">
                                    <i class="fa-solid fa-dragon text-mahjong-red"></i> 3 Tile Naga / Jian (箭) — 12 keping
                                </h4>
                                <div class="tile-grid-3">
                                    <?php
                                        echo renderMahjongTile('dragon', 'R', 'Naga Merah (中)', 'md');
                                        echo renderMahjongTile('dragon', 'G', 'Naga Hijau (發)', 'md');
                                        echo renderMahjongTile('dragon', 'W', 'Naga Putih (白)', 'md');
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. BONUS TILES (FLOWERS & SEASONS) -->
                    <div class="tile-group-card" data-category="bonus">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-gold">Bonus Tiles</span>
                                    <h3 class="tile-group-title">Tile Bunga &amp; Musim (花牌)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Masing-masing <strong>hanya ada 1 keping</strong> (total <strong>8 tile</strong>). <br><strong>Tidak disusun di tangan!</strong> <br>Jika dapat, langsung buka di pinggir meja sebagai poin bonus lalu ambil 1 tile pengganti dari ujung belakang tembok. <em><br>(Dipakai di Klasik/HK/SG/Taiwan, tidak dipakai di Riichi Jepang).</em>
                                </p>
                            </div>
                        </div>

                        <div class="tutorial-grid-2">
                            <div class="tile-subbox">
                                <h4 class="tile-subbox-title">4 Bunga (Merah: 1–4)</h4>
                                <div class="tile-grid-4">
                                    <?php
                                        echo renderMahjongTile('flower', 1, '1. Plum (梅)', 'md');
                                        echo renderMahjongTile('flower', 2, '2. Anggrek (蘭)', 'md');
                                        echo renderMahjongTile('flower', 3, '3. Krisan (菊)', 'md');
                                        echo renderMahjongTile('flower', 4, '4. Bambu (竹)', 'md');
                                    ?>
                                </div>
                            </div>
                            <div class="tile-subbox">
                                <h4 class="tile-subbox-title">4 Musim (Biru: 1–4)</h4>
                                <div class="tile-grid-4">
                                    <?php
                                        echo renderMahjongTile('season', 1, '1. Semi (春)', 'md');
                                        echo renderMahjongTile('season', 2, '2. Panas (夏)', 'md');
                                        echo renderMahjongTile('season', 3, '3. Gugur (秋)', 'md');
                                        echo renderMahjongTile('season', 4, '4. Dingin (冬)', 'md');
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6. BONUS KHUSUS: TILE HEWAN (SINGAPORE & MALAYSIAN MAHJONG) -->
                    <div class="tile-group-card" data-category="animal">
                        <div class="tile-group-head">
                            <div>
                                <div class="tile-group-title-row">
                                    <span class="tile-badge-gold">Bonus Khusus</span>
                                    <h3 class="tile-group-title">Tile Hewan / Animal Tiles (動物牌)</h3>
                                </div>
                                <p class="tile-group-desc">
                                    Masing-masing <strong>hanya ada 1 keping</strong> (total <strong>4 tile</strong>, sehingga 1 set menjadi <strong>148 tile</strong>). <br><strong>Tidak disusun di tangan!</strong> Sama seperti Bunga &amp; Musim, jika dapat langsung buka di pinggir meja lalu ambil 1 tile pengganti. <br><strong>Khusus dipakai untuk metode main:</strong> <strong>Singapore &amp; Malaysian Mahjong</strong> <br>(membentuk 2 pasangan rantai makanan untuk bonus <em>Tai</em> &amp; <em>Instant Pay</em>: <strong>Kucing &harr; Tikus</strong> dan <strong>Ayam &harr; Lipan</strong>).
                                </p>
                            </div>
                            <span class="tile-pill-note">Khusus Singapore &amp; Malaysian Mahjong</span>
                        </div>

                        <div class="tile-subbox">
                            <h4 class="tile-subbox-title">
                                <i class="fa-solid fa-paw text-mahjong-red"></i> 4 Tile Hewan — 2 Pasangan Bonus (Kucing–Tikus &amp; Ayam–Lipan)
                            </h4>
                            <div class="tile-grid-4">
                                <?php
                                    echo renderMahjongTile('animal', 'cat', 'Kucing (貓) • Pasangan Tikus', 'md');
                                    echo renderMahjongTile('animal', 'mouse', 'Tikus (鼠) • Pasangan Kucing', 'md');
                                    echo renderMahjongTile('animal', 'rooster', 'Ayam (雞) • Pasangan Lipan', 'md');
                                    echo renderMahjongTile('animal', 'centipede', 'Lipan (蜈) • Pasangan Ayam', 'md');
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================================================================
             BAGIAN 2: KONTEKS BERMAIN AWAL (PERSIAPAN MEJA)
             ================================================================== -->
        <section id="konteks-awal" class="tutorial-section-dark">
            <div class="container">
                <div class="section-header tutorial-section-head">
                    <span class="section-tag">Langkah 2 &bull; Konteks Bermain Awal</span>
                    <h2 class="section-title light">Persiapan Sebelum Ronde Dimulai</h2>
                    <p class="tutorial-section-desc light">
                        Sebelum saling melempar tile, ada 4 tahap setup awal yang selalu dilakukan oleh ke-4 pemain di meja Mahjong.
                    </p>
                </div>

                <div class="tutorial-cards-grid">
                    <!-- Step 1 -->
                    <div class="setup-card">
                        <div class="setup-card-head">
                            <span class="setup-step-num">1</span>
                            <h3 class="setup-card-title">Posisi Duduk &amp; Arah Angin</h3>
                        </div>
                        <p class="setup-card-text">
                            Mahjong dimainkan oleh <strong>4 pemain</strong>. Tiap kursi mewakili 1 arah angin. Uniknya, urutan angin berputar <strong>berlawanan arah jarum jam</strong>:
                        </p>
                        <div class="setup-wind-flow">
                            <span class="setup-wind-dealer">Timur (East / Dealer)</span>
                            <i class="fa-solid fa-arrow-right gold"></i>
                            <span class="setup-wind-seat">Selatan (South)</span>
                            <i class="fa-solid fa-arrow-right gold"></i>
                            <span class="setup-wind-seat">Barat (West)</span>
                            <i class="fa-solid fa-arrow-right gold"></i>
                            <span class="setup-wind-seat">Utara (North)</span>
                        </div>
                        <p class="text-xs text-beige/80">
                            Pemain di kursi <strong>Timur (East)</strong> adalah <em>Dealer (Bandar)</em> yang memimpin jalan pertama di ronde tersebut.
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div class="setup-card">
                        <div class="setup-card-head">
                            <span class="setup-step-num">2</span>
                            <h3 class="setup-card-title">Kocok &amp; Susun Tembok (The Wall)</h3>
                        </div>
                        <p class="setup-card-text">
                            Semua tile diaduk dalam posisi tertutup (tertelungkup). Di meja <em>automatic shuffle</em> seperti di <strong>Mahjong House</strong>, mesin akan otomatis mengocok dan menyusun tembok untuk kamu dalam hitungan detik!
                        </p>
                        <ul class="setup-list">
                            <li><strong>Set 144 tile (dengan bunga):</strong> Tiap pemain menyusun tembok sepanjang <strong>18 tumpuk &times; 2 tingkat</strong> (36 tile per sisi).</li>
                            <li><strong>Set 136 tile (tanpa bunga):</strong> Tiap pemain menyusun <strong>17 tumpuk &times; 2 tingkat</strong> (34 tile per sisi).</li>
                        </ul>
                    </div>

                    <!-- Step 3 -->
                    <div class="setup-card">
                        <div class="setup-card-head">
                            <span class="setup-step-num">3</span>
                            <h3 class="setup-card-title">Lempar Dadu &amp; Bagi Tile Awal</h3>
                        </div>
                        <p class="setup-card-text">
                            Dealer melempar <strong>2 dadu</strong> (atau tekan tombol dadu di meja otomatis) untuk menentukan titik awal tembok yang dibuka. Lalu tiap pemain mengambil tile secara bergiliran:
                        </p>
                        <div class="setup-tile-counts">
                            <div class="setup-count-box">
                                <div class="setup-count-num gold">14 Tile</div>
                                <div class="text-xs text-beige">Untuk <strong>Dealer (Timur)</strong> di awal, lalu ia buang 1 tile pertama</div>
                            </div>
                            <div class="setup-count-box">
                                <div class="setup-count-num">13 Tile</div>
                                <div class="text-xs text-beige">Untuk 3 pemain lainnya (Selatan, Barat, Utara)</div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="setup-card">
                        <div class="setup-card-head">
                            <span class="setup-step-num">4</span>
                            <h3 class="setup-card-title">Buka Bunga &amp; Putaran Ronde</h3>
                        </div>
                        <p class="setup-card-text">
                            Jika memakai tile Bunga &amp; Musim, pemain yang mendapat bunga di tangan awal langsung membukanya di samping lalu mengambil tile pengganti dari <strong>ujung belakang tembok</strong>.
                        </p>
                        <p class="setup-note-box">
                            <i class="fa-solid fa-rotate gold mr-1.5"></i>
                            <strong>Putaran Permainan:</strong> Satu permainan penuh biasanya terdiri dari <strong>4 Putaran Angin</strong> (Angin Timur, Selatan, Barat, Utara), dan di tiap putaran posisi Dealer bergeser sampai semua pemain pernah menjadi Dealer.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================================================================
             BAGIAN 3: SISTEM BERMAIN & BENTUK KOMBINASI DASAR
             ================================================================== -->
        <section id="sistem-main" class="tutorial-section-light">
            <div class="container">
                <div class="section-header tutorial-section-head">
                    <span class="section-tag">Langkah 3 &bull; Cara Kerja Permainan</span>
                    <h2 class="section-title">Alur Giliran &amp; Kombinasi Dasar</h2>
                    <p class="tutorial-section-desc">
                        Bayangkan Mahjong seperti menyusun kata atau kartu Remi: tujuanmu melengkapi <strong>4 Kelompok (Set) + 1 Pasangan (Pair)</strong> hingga total <strong>14 tile</strong> (kecuali Taiwanese 17 tile).
                    </p>
                </div>

                <!-- Alur Giliran 1-2-3 -->
                <div class="turn-box">
                    <h3 class="turn-title">
                        <i class="fa-solid fa-arrows-spin text-mahjong-red"></i> Siklus Giliran Setiap Pemain
                    </h3>
                    <div class="turn-grid">
                        <div class="turn-step">
                            <div class="turn-step-label">Aksi 1</div>
                            <h4 class="turn-step-title">Ambil 1 Tile (Draw)</h4>
                            <p class="turn-step-desc">
                                Ambil 1 tile dari tembok. Sekarang di tanganmu ada <strong>14 tile</strong> (jika belum ada set yang dibuka). Cek apakah kartumu sudah lengkap? Jika sudah, kamu menang!
                            </p>
                        </div>
                        <div class="turn-step">
                            <div class="turn-step-label">Aksi 2</div>
                            <h4 class="turn-step-title">Buang 1 Tile (Discard)</h4>
                            <p class="turn-step-desc">
                                Jika belum menang, buang 1 tile yang tidak dibutuhkan ke tengah meja dalam keadaan terbuka agar jumlah tile di tanganmu kembali <strong>13 tile</strong>.
                            </p>
                        </div>
                        <div class="turn-step">
                            <div class="turn-step-label">Aksi Opsional</div>
                            <h4 class="turn-step-title">Klaim Buangan Lawan</h4>
                            <p class="turn-step-desc">
                                Saat lawan membuang tile, pemain lain bisa langsung mengklaim tile itu untuk membentuk <strong>Chi, Pung, Kong,</strong> atau langsung <strong>Menang (Hu)!</strong>
                            </p>
                        </div>
                    </div>

                    <!-- Urutan Prioritas Klaim -->
                    <div class="priority-bar">
                        <div class="text-sm font-medium">
                            <i class="fa-solid fa-scale-balanced gold mr-2"></i>
                            <strong>Prioritas Klaim</strong> jika 2 orang berebut tile buangan yang sama:
                        </div>
                        <div class="priority-pills">
                            <span class="priority-pill-1">1. Menang (Hu / Ron)</span>
                            <i class="fa-solid fa-chevron-right gold"></i>
                            <span class="priority-pill-2">2. Pung / Kong</span>
                            <i class="fa-solid fa-chevron-right gold"></i>
                            <span class="priority-pill-3">3. Chi (kiri saja)</span>
                        </div>
                    </div>
                </div>

                <!-- 4 Bentuk Kombinasi -->
                <h3 class="tutorial-sub-title">4 Bentuk Kombinasi yang Wajib Kamu Tahu</h3>
                <div class="tutorial-cards-grid">
                    <!-- CHI / CHOW -->
                    <div class="meld-card">
                        <div>
                            <div class="meld-head">
                                <h4 class="meld-title">1. Chi / Chow (順子 — Urutan)</h4>
                                <span class="meld-count">3 Tile</span>
                            </div>
                            <p class="meld-desc">
                                3 angka berurutan dalam <strong>1 jenis suit yang sama</strong> (hanya Wan, Tong, atau Tiao; Angin &amp; Naga tidak bisa di-Chi).<br>
                                <span class="text-mahjong-red font-semibold">Aturan klaim:</span> Hanya boleh ambil buangan dari <strong>pemain tepat di sebelah kiri kamu</strong>!
                            </p>
                        </div>
                        <div class="meld-example">
                            <span class="meld-example-label">Contoh Chi (2 - 3 - 4 Tiao):</span>
                            <?php echo renderTileGroup([['tiao', 2], ['tiao', 3], ['tiao', 4]], 'sm'); ?>
                        </div>
                    </div>

                    <!-- PUNG -->
                    <div class="meld-card">
                        <div>
                            <div class="meld-head">
                                <h4 class="meld-title">2. Peng / Pung (刻子 — Kembar 3)</h4>
                                <span class="meld-count">3 Tile</span>
                            </div>
                            <p class="meld-desc">
                                3 tile yang <strong>persis sama</strong> (boleh angka, Angin, maupun Naga).<br>
                                <span class="text-mahjong-red font-semibold">Aturan klaim:</span> Jika kamu sudah punya 2 di tangan, kamu boleh ambil yang ke-3 dari <strong>buangan pemain mana saja</strong>!
                            </p>
                        </div>
                        <div class="meld-example">
                            <span class="meld-example-label">Contoh Pung (5 - 5 - 5 Tong):</span>
                            <?php echo renderTileGroup([['tong', 5], ['tong', 5], ['tong', 5]], 'sm'); ?>
                        </div>
                    </div>

                    <!-- KONG -->
                    <div class="meld-card">
                        <div>
                            <div class="meld-head">
                                <h4 class="meld-title">3. Gang / Kong (槓子 — Kembar 4)</h4>
                                <span class="meld-count">4 Tile</span>
                            </div>
                            <p class="meld-desc">
                                4 tile yang <strong>persis sama</strong> (semua keping yang ada di set!).<br>
                                <span class="text-mahjong-red font-semibold">Aturan penting:</span> Karena memakai 4 tile untuk 1 set, setelah deklarasi Kong kamu <strong>wajib ambil 1 tile pengganti</strong> dari ujung belakang tembok agar jumlah tile tidak kurang.
                            </p>
                        </div>
                        <div class="meld-example">
                            <span class="meld-example-label">Contoh Kong (4 keping 8 Wan):</span>
                            <?php echo renderTileGroup([['wan', 8], ['wan', 8], ['wan', 8], ['wan', 8]], 'sm'); ?>
                        </div>
                    </div>

                    <!-- PAIR -->
                    <div class="meld-card">
                        <div>
                            <div class="meld-head">
                                <h4 class="meld-title">4. Jiang / Pair / Mata (對子 — Pasangan)</h4>
                                <span class="meld-count">2 Tile</span>
                            </div>
                            <p class="meld-desc">
                                2 tile yang <strong>persis sama</strong>. Hampir semua formasi kemenangan membutuhkan tepat <strong>1 Pair</strong> sebagai "kepala/mata" tangan.<br>
                                <span class="text-mahjong-red font-semibold">Catatan:</span> Biasanya tidak boleh klaim buangan orang hanya untuk membentuk Pair—kecuali tile itu langsung membuatmu <strong>Menang (Hu)</strong>!
                            </p>
                        </div>
                        <div class="meld-example">
                            <span class="meld-example-label">Contoh Pair (2 Naga Merah):</span>
                            <?php echo renderTileGroup([['dragon', 'R'], ['dragon', 'R']], 'sm'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================================================================
             BAGIAN 4: SEMUA SISTEM BERMAIN MAHJONG & CONTOH CARA MENANGNYA
             ================================================================== -->
        <section id="varian-sistem" class="tutorial-section-dark">
            <div class="container">
                <div class="section-header tutorial-section-head">
                    <span class="section-tag">Langkah 4 &bull; Ragam Aturan Dunia</span>
                    <h2 class="section-title light">Semua Sistem Bermain Mahjong &amp; Cara Menangnya</h2>
                    <p class="tutorial-section-desc light">
                        Mahjong memiliki beberapa sistem aturan resmi di berbagai negara. Dasar kombinasinya sama, namun berbeda di <strong>jumlah tile, penggunaan bunga,</strong> dan <strong>syarat minimum poin untuk menang</strong>.
                    </p>
                </div>

                <!-- Penjelasan Apa Itu Fan / Tai / Yaku -->
                <div class="fan-box">
                    <div class="fan-box-inner">
                        <div class="fan-icon">
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <div class="space-y-2 text-sm">
                            <h3 class="fan-title">Apa itu "Fan" (番), "Tai" (台), dan "Yaku" (役)?</h3>
                            <p class="text-ivory/95 leading-relaxed">
                                Dalam Mahjong, <strong>Fan</strong> adalah <strong>satuan poin tingkat kesulitan kombinasi tangan</strong> saat kamu menang. Semakin sulit atau langka susunan tile yang kamu kumpulkan (misalnya punya 3 Naga, semua kembar 3, atau semuanya 1 warna), semakin besar nilai <strong>Fan</strong>-nya.
                            </p>
                            <div class="fan-subgrid">
                                <div class="fan-subbox">
                                    <strong class="gold block mb-1">2 Fungsi Utama Fan:</strong>
                                    1) <strong>Syarat sah menang</strong> (di Hong Kong minimal 3 Fan, di MCR minimal 8 Fan).<br>
                                    2) <strong>Penentu skor/bayaran</strong>—makin tinggi Fan, makin besar poin kemenanganmu!
                                </div>
                                <div class="fan-subbox">
                                    <strong class="gold block mb-1">Istilah Berbeda di Tiap Negara:</strong>
                                    Konsepnya sama, hanya beda sebutan:<br>
                                    &bull; <strong>Fan</strong> = Cina / Hong Kong <br>
                                    &bull; <strong>Tai</strong> = Singapura / Taiwan <br>
                                    &bull; <strong>Yaku (pola) &amp; Han (poin)</strong> = Jepang
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab Filter Sistem Bermain -->
                <div class="tutorial-filter-bar" id="systemFilterBar">
                    <button type="button" data-system="all" class="sys-filter-btn active">Tampilkan Semua</button>
                    <button type="button" data-system="klasik" class="sys-filter-btn">1. Klasik / Rumahan &amp; MCR</button>
                    <button type="button" data-system="hongkong" class="sys-filter-btn">2. Hong Kong (HKOS)</button>
                    <button type="button" data-system="singapore" class="sys-filter-btn">3. Singapore / Malaysia</button>
                    <button type="button" data-system="riichi" class="sys-filter-btn">4. Riichi (Jepang)</button>
                    <button type="button" data-system="taiwan" class="sys-filter-btn">5. Taiwanese (16 Tile)</button>
                </div>

                <div class="system-list">

                    <!-- ======================================================
                         SISTEM 1: MAHJONG KLASIK / RUMAHAN & CHINESE OFFICIAL (MCR)
                         ====================================================== -->
                    <article class="system-card" data-system-card="klasik">
                        <div class="system-head">
                            <div>
                                <span class="system-badge">Sistem 1 &bull; Paling Ramah Pemula</span>
                                <h3 class="system-title">Mahjong Klasik / Rumahan Indonesia &amp; Chinese Official (MCR)</h3>
                            </div>
                            <div class="system-meta">
                                <span class="system-meta-pill">13 Tile di Tangan (Menang di 14)</span>
                                <span class="system-meta-pill">144 Tile (dengan Bunga)</span>
                            </div>
                        </div>

                        <div class="system-intro-grid">
                            <div class="lg:col-span-2 space-y-3 text-sm leading-relaxed">
                                <p>
                                    <strong>Ciri khas:</strong> Ini aturan yang paling sering dipakai saat bermain santai di Indonesia atau turnamen resmi Tiongkok (MCR / <em>Guobiao</em>).
                                </p>
                                <ul class="system-bullet-list">
                                    <li><strong>Versi Rumahan / Pemula:</strong> Tidak ada syarat poin minimum! Siapa pun yang paling cepat melengkapi <strong>4 Set + 1 Pair = 14 tile</strong> (atau formasi khusus 7 Pair), langsung menang (<em>Hu</em>).</li>
                                    <li><strong>Versi Turnamen MCR (Chinese Official):</strong> Ada 81 pola kombinasi resmi (<em>Fan</em>), dan pemain harus mengumpulkan minimal <strong>8 Fan</strong> untuk boleh menang agar permainan lebih menantang.</li>
                                    <li><strong>Cara Menang:</strong> Bisa menang dari ambil sendiri di tembok (<em>Zimo</em>—semua pemain bayar) atau dari buangan lawan (<em>Dianpao</em>—yang membuang tile kemenangan yang bayar lebih besar).</li>
                                </ul>
                            </div>
                            <div class="system-tip-box">
                                <div class="font-heading font-bold text-burgundy text-base"><i class="fa-solid fa-lightbulb text-mahjong-red mr-1.5"></i>Tips Pemula</div>
                                <p class="text-burgundy/85">Kalau baru pertama kali main bareng teman di Mahjong House, mulai dulu dengan <strong>versi Rumahan (tanpa syarat minimum Fan)</strong> supaya langsung paham ritme <strong>Chi, Pung, dan Hu</strong>!</p>
                            </div>
                        </div>

                        <!-- Contoh Menang Sistem 1 -->
                        <div class="win-examples-wrap">
                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh A: Menang Standar (4 Set + 1 Pair = 14 Tile)</h4>
                                    <span class="win-badge-ivory">Total 14 Tile (4 Set + 1 Pair)</span>
                                </div>
                                <div class="win-tiles-row">
                                    <?php
                                        echo renderTileGroup([['wan', 1], ['wan', 2], ['wan', 3]], 'sm');
                                        echo '<span class="text-burgundy font-bold">+</span>';
                                        echo renderTileGroup([['tong', 4], ['tong', 4], ['tong', 4]], 'sm');
                                        echo '<span class="text-burgundy font-bold">+</span>';
                                        echo renderTileGroup([['tiao', 6], ['tiao', 7], ['tiao', 8]], 'sm');
                                        echo '<span class="text-burgundy font-bold">+</span>';
                                        echo renderTileGroup([['wind', 'E'], ['wind', 'E'], ['wind', 'E']], 'sm');
                                        echo '<span class="text-burgundy font-bold">+</span>';
                                        echo renderTileGroup([['dragon', 'R'], ['dragon', 'R']], 'sm');
                                    ?>
                                </div>
                                <p class="win-explain">
                                    <strong>Penjelasan:</strong><br> Set 1 Chi (1-2-3 Wan) + Set 2 Pung (4-4-4 Tong) + Set 3 Chi (6-7-8 Tiao) + Set 4 Pung (3 Angin Timur) + 1 Pair (2 Naga Merah). <br>Saat Naga Merah ke-2 didapat, langsung teriak <strong>"Hu!" (Menang)</strong>.
                                </p>
                            </div>

                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh B: Tangan Spesial "Seven Pairs" / Qi Dui (7 Pasang = 14 Tile)</h4>
                                    <span class="win-badge-ivory">Tidak pakai rumus 4 Set + 1 Pair</span>
                                </div>
                                <div class="win-tiles-row">
                                    <?php
                                        echo renderTileGroup([['wan', 2], ['wan', 2]], 'sm');
                                        echo renderTileGroup([['wan', 9], ['wan', 9]], 'sm');
                                        echo renderTileGroup([['tong', 1], ['tong', 1]], 'sm');
                                        echo renderTileGroup([['tong', 6], ['tong', 6]], 'sm');
                                        echo renderTileGroup([['tiao', 3], ['tiao', 3]], 'sm');
                                        echo renderTileGroup([['wind', 'N'], ['wind', 'N']], 'sm');
                                        echo renderTileGroup([['dragon', 'G'], ['dragon', 'G']], 'sm');
                                    ?>
                                </div>
                                <p class="win-explain">
                                    <strong>Penjelasan:</strong><br> Seluruh 14 tile tersusun tertutup dari <strong>7 pasang tile berbeda</strong> (harus <em>concealed</em> / belum pernah Chi atau Pung dari buangan orang).
                                </p>
                            </div>
                        </div>
                    </article>

                    <!-- ======================================================
                         SISTEM 2: HONG KONG OLD STYLE (HKOS)
                         ====================================================== -->
                    <article class="system-card" data-system-card="hongkong">
                        <div class="system-head">
                            <div>
                                <span class="system-badge">Sistem 2 &bull; Populer di Asia Tenggara</span>
                                <h3 class="system-title">Hong Kong Mahjong (HKOS / Cantonese)</h3>
                            </div>
                            <div class="system-meta">
                                <span class="system-meta-pill">13 Tile di Tangan (Menang di 14)</span>
                                <span class="system-meta-pill">Syarat Umum: Minimal 3 Fan</span>
                            </div>
                        </div>

                        <div class="space-y-3 text-sm leading-relaxed mb-6">
                            <p>
                                <strong>Ciri khas:</strong> Sangat terkenal dengan aturan <strong>"Minimal 3 Fan"</strong> (poin kombinasi). Artinya, kamu <strong>tidak boleh sembarangan menang</strong> kalau kombinasi tanganmu cuma 0–2 Fan (kecuali meja menyepakati aturan 0 atau 1 Fan). Semakin tinggi nilai Fan (maksimal 8–13 Fan tergantung kesepakatan), semakin besar bayaran poinnya.
                            </p>
                            <div class="system-points-grid">
                                <div class="system-point-item">
                                    <strong class="text-burgundy block mb-1">1 Fan:</strong>
                                    Pung Naga (中/發/白), Pung Angin Ronde/Kursi, Menang Ambil Sendiri (Zimo), Bunga cocok dengan nomor kursi, atau <em>Ping Hu</em> (semua Chi).
                                </div>
                                <div class="system-point-item">
                                    <strong class="text-burgundy block mb-1">3 Fan (Langsung Layak Menang!):</strong>
                                    <em>Peng Peng Hu</em> (All Pungs / semua kembar 3) atau <em>Hun Yi Se</em> (Half Flush: 1 jenis angka + Honor).
                                </div>
                                <div class="system-point-item">
                                    <strong class="text-burgundy block mb-1">7–10 Fan (Skor Tinggi):</strong>
                                    <em>Qing Yi Se</em> (Full Flush: 1 jenis angka murni tanpa Honor = 7 Fan), <em>Small Three Dragons</em> (5 Fan), <em>Big Three Dragons</em> (8 Fan).
                                </div>
                            </div>
                        </div>

                        <!-- Contoh Menang HKOS -->
                        <div class="win-examples-wrap">
                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh A: Peng Peng Hu / All Pungs (3 Fan — Sah Menang!)</h4>
                                    <span class="win-badge-red">Total: 3 Fan (+1 Fan jika ada Pung Naga)</span>
                                </div>
                                <div class="win-tiles-row">
                                    <?php
                                        echo renderTileGroup([['wan', 2], ['wan', 2], ['wan', 2]], 'sm');
                                        echo renderTileGroup([['tong', 7], ['tong', 7], ['tong', 7]], 'sm');
                                        echo renderTileGroup([['tiao', 9], ['tiao', 9], ['tiao', 9]], 'sm');
                                        echo renderTileGroup([['dragon', 'W'], ['dragon', 'W'], ['dragon', 'W']], 'sm');
                                        echo renderTileGroup([['tiao', 3], ['tiao', 3]], 'sm');
                                    ?>
                                </div>
                                <p class="win-explain">
                                    <strong>Penjelasan:</strong><br> Ke-4 set semuanya berupa <strong>Pung (kembar 3)</strong> tanpa ada Chi sama sekali (+ 1 Pair 3 Tiao). Di HKOS ini langsung bernilai 3 Fan (+1 Fan lagi dari Pung Naga Putih = 4 Fan).
                                </p>
                            </div>

                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh B: Hun Yi Se / Half Flush (3 Fan) vs Qing Yi Se / Full Flush (7 Fan)</h4>
                                    <span class="win-badge-dark">Hanya 1 Warna Suit</span>
                                </div>
                                <div class="space-y-3">
                                    <div>
                                        <div class="text-xs font-semibold text-burgundy mb-1">Half Flush (3 Fan): 1 Suit (Tiao) + Tile Angin/Naga</div>
                                        <div class="win-tiles-row">
                                            <?php
                                                echo renderTileGroup([['tiao', 1], ['tiao', 2], ['tiao', 3]], 'sm');
                                                echo renderTileGroup([['tiao', 4], ['tiao', 5], ['tiao', 6]], 'sm');
                                                echo renderTileGroup([['tiao', 8], ['tiao', 8], ['tiao', 8]], 'sm');
                                                echo renderTileGroup([['wind', 'S'], ['wind', 'S'], ['wind', 'S']], 'sm');
                                                echo renderTileGroup([['dragon', 'G'], ['dragon', 'G']], 'sm');
                                            ?>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold text-burgundy mb-1">Full Flush (7 Fan): 100% 1 Suit Saja (Semua Tong, tanpa Honor)</div>
                                        <div class="win-tiles-row">
                                            <?php
                                                echo renderTileGroup([['tong', 1], ['tong', 2], ['tong', 3]], 'sm');
                                                echo renderTileGroup([['tong', 3], ['tong', 4], ['tong', 5]], 'sm');
                                                echo renderTileGroup([['tong', 6], ['tong', 7], ['tong', 8]], 'sm');
                                                echo renderTileGroup([['tong', 9], ['tong', 9], ['tong', 9]], 'sm');
                                                echo renderTileGroup([['tong', 2], ['tong', 2]], 'sm');
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>

                    <!-- ======================================================
                         SISTEM 3: SINGAPORE / MALAYSIAN MAHJONG
                         ====================================================== -->
                    <article class="system-card" data-system-card="singapore">
                        <div class="system-head">
                            <div>
                                <span class="system-badge">Sistem 3 &bull; Cepat &amp; Dinamis</span>
                                <h3 class="system-title">Singapore &amp; Malaysian Mahjong</h3>
                            </div>
                            <div class="system-meta">
                                <span class="system-meta-pill">13 Tile di Tangan (Menang di 14)</span>
                                <span class="system-meta-pill">Syarat Umum: Minimal 1 Tai (Maks 5 Tai)</span>
                            </div>
                        </div>

                        <div class="space-y-3 text-sm leading-relaxed mb-6">
                            <p>
                                <strong>Ciri khas:</strong> Aturan di Singapura (dan mirip di Malaysia/Indonesia modern) terkenal seru karena <strong>pembayaran instan (Instant Pay)</strong> untuk Kong &amp; kombinasi bunga tertentu, serta syarat menang yang lebih ringan yaitu minimal <strong>1 Tai</strong> (maksimal batas 5 Tai).
                            </p>
                            <ul class="system-bullet-list">
                                <li><strong>Bunga &amp; Hewan:</strong> Selain 8 Bunga/Musim standar, set Singapura sering menambah <strong>4 tile Hewan</strong> (Kucing, Tikus, Ayam, Lipan = 148 tile). Setiap pasang hewan yang cocok langsung memberi bonus poin instan!</li>
                                <li><strong>Cara Mendapat Minimal 1 Tai:</strong> Cukup punya salah satu dari <strong> 1 Pung Naga, 1 Pung Angin Ronde/Kursi, Bunga</strong> yang nomornya cocok dengan nomor kursimu, tangan tertutup penuh (<em>Menqing</em>), atau <em>Ping Hu</em> (semua Chi).</li>
                                <li><strong>Aturan Bao (Penalti):</strong> Jika kamu membuang tile berbahaya yang membuat lawan sukses menyelesaikan tangan super langka (misal 4 Pung Naga/Angin), penanggung bayaran bisa dibebankan padamu.</li>
                            </ul>
                        </div>

                        <!-- Contoh Menang Singapore -->
                        <div class="win-example-box">
                            <div class="win-example-head">
                                <h4 class="win-example-title">Contoh Menang 1–2 Tai (Syarat Minimal Terpenuhi via Pung Naga)</h4>
                                <span class="win-badge-red">Sah Menang (1 Tai dari Naga Hijau)</span>
                            </div>
                            <div class="win-tiles-row">
                                <?php
                                    echo renderTileGroup([['wan', 3], ['wan', 4], ['wan', 5]], 'sm');
                                    echo renderTileGroup([['tong', 6], ['tong', 7], ['tong', 8]], 'sm');
                                    echo renderTileGroup([['tiao', 2], ['tiao', 3], ['tiao', 4]], 'sm');
                                    echo renderTileGroup([['dragon', 'G'], ['dragon', 'G'], ['dragon', 'G']], 'sm');
                                    echo renderTileGroup([['wan', 7], ['wan', 7]], 'sm');
                                ?>
                            </div>
                            <p class="win-explain">
                                <strong>Penjelasan:</strong><br> Walaupun tangan ini berisi Chi campuran (Wan, Tong, Tiao), adanya <strong>Pung Naga Hijau (發-發-發)</strong> otomatis memberi <strong>1 Tai</strong>, sehingga sudah memenuhi syarat minimal 1 Tai untuk menang di Mahjong Singapura!
                            </p>
                        </div>
                    </article>

                    <!-- ======================================================
                         SISTEM 4: RIICHI MAHJONG (JEPANG)
                         ====================================================== -->
                    <article class="system-card" data-system-card="riichi">
                        <div class="system-head">
                            <div>
                                <span class="system-badge">Sistem 4 &bull; Paling Strategis &amp; Kompetitif</span>
                                <h3 class="system-title">Riichi Mahjong (Japanese Mahjong)</h3>
                            </div>
                            <div class="system-meta">
                                <span class="system-meta-pill">13 Tile di Tangan (Menang di 14)</span>
                                <span class="system-meta-pill">136 Tile (Tanpa Bunga)</span>
                            </div>
                        </div>

                        <div class="space-y-3 text-sm leading-relaxed mb-6">
                            <p>
                                <strong>Ciri khas:</strong> Populer di seluruh dunia (seperti di game <em>Mahjong Soul</em> &amp; turnamen internasional). Di Riichi, <strong>kamu WAJIB punya minimal 1 "Yaku" (pola tangan sah)</strong> untuk bisa menang! Tidak boleh asal 4 set + 1 pair.
                            </p>
                            <div class="system-points-grid">
                                <div class="system-point-item">
                                    <strong class="text-mahjong-red block text-sm mb-1">1. Deklarasi "Riichi!"</strong>
                                    Jika tanganmu masih tertutup rapat (belum pernah Chi/Pung/Kong) dan tinggal tunggu 1 tile lagi (<em>Tenpai</em>), kamu bisa teriak <strong>"Riichi!"</strong> dan menaruh 1000 poin. Riichi sendiri sudah dihitung 1 Yaku!
                                </div>
                                <div class="system-point-item">
                                    <strong class="text-mahjong-red block text-sm mb-1">2. Aturan Furiten (Hati-hati!)</strong>
                                    Jika tile yang sedang kamu tunggu untuk menang <strong>pernah kamu buang sendiri</strong> sebelumnya, kamu kena status <em>Furiten</em>: tidak boleh menang dari buangan orang (<em>Ron</em>), hanya boleh dari ambil sendiri (<em>Tsumo</em>).
                                </div>
                                <div class="system-point-item">
                                    <strong class="text-mahjong-red block text-sm mb-1">3. Dora (Tile Bonus)</strong>
                                    Ada 1 tile terbuka di <em>Dead Wall</em> yang menentukan tile <strong>Dora</strong> (pengganda skor). Catatan penting: <strong>Dora bukan Yaku!</strong> Tetap butuh minimal 1 Yaku asli untuk menang.
                                </div>
                            </div>
                        </div>

                        <!-- Contoh Menang Riichi -->
                        <div class="win-examples-wrap">
                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh A: Yaku "Tanyao / All Simples" (1 Yaku — Paling Favorit Pemula!)</h4>
                                    <span class="win-badge-red">Boleh Open (Chi/Pung) maupun Closed</span>
                                </div>
                                <div class="win-tiles-row">
                                    <?php
                                        echo renderTileGroup([['wan', 2], ['wan', 3], ['wan', 4]], 'sm');
                                        echo renderTileGroup([['tong', 4], ['tong', 5], ['tong', 6]], 'sm');
                                        echo renderTileGroup([['tiao', 3], ['tiao', 4], ['tiao', 5]], 'sm');
                                        echo renderTileGroup([['tiao', 7], ['tiao', 7], ['tiao', 7]], 'sm');
                                        echo renderTileGroup([['tong', 2], ['tong', 2]], 'sm');
                                    ?>
                                </div>
                                <p class="win-explain">
                                    <strong>Penjelasan:</strong> Seluruh 14 tile hanya memakai <strong>angka tengah 2 sampai 8</strong>—sama sekali tidak ada angka 1, angka 9, Angin, maupun Naga. Karena bebas dari tile ujung/honor, otomatis sah sebagai 1 Yaku (<em>Tanyao</em>)!
                                </p>
                            </div>

                            <div class="win-example-box">
                                <div class="win-example-head">
                                    <h4 class="win-example-title">Contoh B: Yakuman Langka "Kokushi Musou / Thirteen Orphans"</h4>
                                    <span class="win-badge-dark">Skor Tertinggi (Yakuman)</span>
                                </div>
                                <div class="win-tiles-row">
                                    <?php
                                        echo renderTileGroup([
                                            ['wan', 1], ['wan', 9],
                                            ['tong', 1], ['tong', 9],
                                            ['tiao', 1], ['tiao', 9],
                                            ['wind', 'E'], ['wind', 'S'], ['wind', 'W'], ['wind', 'N'],
                                            ['dragon', 'R'], ['dragon', 'G'], ['dragon', 'W'],
                                            ['dragon', 'R'],
                                        ], 'sm');
                                    ?>
                                </div>
                                <p class="win-explain">
                                    <strong>Penjelasan:</strong> Kumpulkan <strong>1 keping masing-masing</strong> dari semua angka ujung (1 &amp; 9 Wan, 1 &amp; 9 Tong, 1 &amp; 9 Tiao), semua 4 Angin, dan semua 3 Naga (13 tile berbeda), lalu tambah <strong>1 keping kembarannya</strong> (di contoh ini Naga Merah ke-2) sehingga jadi 14 tile.
                                </p>
                            </div>
                        </div>
                    </article>

                    <!-- ======================================================
                         SISTEM 5: TAIWANESE MAHJONG (16-TILE)
                         ====================================================== -->
                    <article class="system-card" data-system-card="taiwan">
                        <div class="system-head">
                            <div>
                                <span class="system-badge">Sistem 5 &bull; Unik 16 Tile</span>
                                <h3 class="system-title">Taiwanese Mahjong (16-Tile System)</h3>
                            </div>
                            <div class="system-meta">
                                <span class="system-meta-pill">16 Tile di Tangan (Menang di 17!)</span>
                                <span class="system-meta-pill">144 Tile (dengan Bunga)</span>
                            </div>
                        </div>

                        <div class="space-y-3 text-sm leading-relaxed mb-6">
                            <p>
                                <strong>Ciri khas:</strong> Berbeda dari varian lain yang memegang 13 tile, di Mahjong Taiwan setiap pemain memegang <strong>16 tile di tangan</strong> (Dealer dapat 17 tile di awal). Karena pegang lebih banyak tile, pemain lebih mudah membentuk banyak kombinasi beruntun dalam satu ronde.
                            </p>
                            <ul class="system-bullet-list">
                                <li><strong>Rumus Menang:</strong> 5 Set (Chi / Pung / Kong) + 1 Pair = 17 Tile!</li>
                                <li><strong>Tidak Ada Minimum Tai:</strong> Kamu boleh langsung menang kapan saja begitu 5 Set + 1 Pair terbentuk (<em>Pi Hu</em>), lalu poin dihitung dari jumlah <em>Tai</em> (bunga, angka berurutan, menang sendiri, dsb).</li>
                                <li><strong>Fitur Khas "Lianzhuang" (Streak Dealer):</strong> Jika Dealer menang atau seri, posisinya berlanjut dan setiap kali Dealer menang berturut-turut, nilai poin bonusnya terus bertambah!</li>
                            </ul>
                        </div>

                        <!-- Contoh Menang Taiwanese 17-Tile -->
                        <div class="win-example-box">
                            <div class="win-example-head">
                                <h4 class="win-example-title">Contoh Menang Taiwanese (5 Set + 1 Pair = 17 Tile)</h4>
                                <span class="win-badge-red">Total 17 Tile</span>
                            </div>
                            <div class="win-tiles-row">
                                <?php
                                    echo renderTileGroup([['wan', 1], ['wan', 2], ['wan', 3]], 'sm');
                                    echo '<span class="text-burgundy font-bold">+</span>';
                                    echo renderTileGroup([['wan', 6], ['wan', 7], ['wan', 8]], 'sm');
                                    echo '<span class="text-burgundy font-bold">+</span>';
                                    echo renderTileGroup([['tong', 2], ['tong', 3], ['tong', 4]], 'sm');
                                    echo '<span class="text-burgundy font-bold">+</span>';
                                    echo renderTileGroup([['tiao', 5], ['tiao', 5], ['tiao', 5]], 'sm');
                                    echo '<span class="text-burgundy font-bold">+</span>';
                                    echo renderTileGroup([['wind', 'W'], ['wind', 'W'], ['wind', 'W']], 'sm');
                                    echo '<span class="text-burgundy font-bold">+</span>';
                                    echo renderTileGroup([['tong', 9], ['tong', 9]], 'sm');
                                ?>
                            </div>
                            <p class="win-explain">
                                <strong>Penjelasan:</strong> Set 1 (1-2-3 Wan) + Set 2 (6-7-8 Wan) + Set 3 (2-3-4 Tong) + Set 4 (5-5-5 Tiao) + Set 5 (3 Angin Barat) + 1 Pair (9-9 Tong) = <strong>17 tile lengkap!</strong>
                            </p>
                        </div>
                    </article>

                </div>
            </div>
        </section>

        <!-- ==================================================================
             BAGIAN 5: TABEL PERBANDINGAN SINGKAT & CTA BOOKING
             ================================================================== -->
        <section id="perbandingan" class="tutorial-section-last">
            <div class="container">
                <div class="section-header tutorial-section-head">
                    <span class="section-tag">Ringkasan Cepat</span>
                    <h2 class="section-title">Perbandingan Semua Sistem Bermain</h2>
                    <p class="tutorial-section-desc">
                        Bingung mau main pakai aturan yang mana bareng temanmu nanti? Cek tabel perbandingan ini sebelum duduk di meja!
                    </p>
                </div>

                <div class="compare-table-wrap">
                    <table class="compare-table">
                        <thead>
                            <tr>
                                <th>Sistem Bermain</th>
                                <th>Tile di Tangan</th>
                                <th>Rumus Menang</th>
                                <th>Pakai Bunga?</th>
                                <th>Syarat Khusus Menang</th>
                                <th>Cocok Untuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-bold">Rumahan Indonesia</td>
                                <td>13 tile</td>
                                <td>4 Set + 1 Pair (14)</td>
                                <td>Opsional</td>
                                <td>Bebas (tidak wajib poin min.)</td>
                                <td>Pemula &amp; main santai</td>
                            </tr>
                            <tr>
                                <td class="font-bold">Chinese Official (MCR)</td>
                                <td>13 tile</td>
                                <td>4 Set + 1 Pair (14)</td>
                                <td>Ya (144)</td>
                                <td>Minimal 8 Fan (81 pola)</td>
                                <td>Kompetitif &amp; variasi pola</td>
                            </tr>
                            <tr>
                                <td class="font-bold">Hong Kong (HKOS)</td>
                                <td>13 tile</td>
                                <td>4 Set + 1 Pair (14)</td>
                                <td>Ya (144)</td>
                                <td>Umumnya minimal 3 Fan</td>
                                <td>Grup reguler &amp; klasik</td>
                            </tr>
                            <tr>
                                <td class="font-bold">Singapore / Malaysia</td>
                                <td>13 tile</td>
                                <td>4 Set + 1 Pair (14)</td>
                                <td>Ya (+4 Hewan)</td>
                                <td>Minimal 1 Tai (Instant Pay)</td>
                                <td>Main cepat &amp; seru</td>
                            </tr>
                            <tr>
                                <td class="font-bold">Riichi (Jepang)</td>
                                <td>13 tile</td>
                                <td>4 Set + 1 Pair (14)</td>
                                <td>Tidak (136)</td>
                                <td>Wajib min. 1 Yaku + cek Furiten</td>
                                <td>Strategi &amp; pemain game online</td>
                            </tr>
                            <tr>
                                <td class="font-bold">Taiwanese (16-Tile)</td>
                                <td>16 tile</td>
                                <td>5 Set + 1 Pair (17)</td>
                                <td>Ya (144)</td>
                                <td>Tidak wajib min. Tai (Lianzhuang)</td>
                                <td>Suka tangan besar &amp; cepat jadi</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- CTA Siap Bermain di Mahjong House (reuse .btn-primary) -->
                <div class="tutorial-cta-box">
                    <h3 class="tutorial-cta-title">
                        Sudah Paham Aturannya? Saatnya Praktik Langsung!
                    </h3>
                    <p class="tutorial-cta-desc">
                        Nikmati sensasi bermain di <strong>8 meja automatic shuffle</strong> kami dengan ruangan ber-AC, bebas asap rokok, plus free snack &amp; air mineral.
                    </p>
                    <div class="tutorial-cta-actions">
                        <a href="<?php echo $booking_url; ?>" class="btn-primary w-full sm:w-auto">
                            <i class="fa-solid fa-calendar-check"></i> Booking Meja Sekarang
                        </a>
                        <a href="index.php" class="btn-tutorial-back">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER (sama dengan index.php) -->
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

    <!-- JS Navbar & Dropdown (sama dengan index.php) -->
    <script src="assets/js/home.js?v=<?php echo time(); ?>"></script>

    <!-- JS Interaktif Filter Tile & Filter Sistem Bermain -->
    <script>
        $(document).ready(function () {
            // Filter kategori tile di Bagian 1
            $(".tile-filter-btn").on("click", function () {
                var filter = $(this).data("filter");

                $(".tile-filter-btn").removeClass("active");
                $(this).addClass("active");

                if (filter === "all") {
                    $(".tile-group-card").fadeIn(180);
                } else {
                    $(".tile-group-card").hide();
                    $('.tile-group-card[data-category="' + filter + '"]').fadeIn(180);
                }
            });

            // Filter sistem bermain di Bagian 4
            $(".sys-filter-btn").on("click", function () {
                var system = $(this).data("system");

                $(".sys-filter-btn").removeClass("active");
                $(this).addClass("active");

                if (system === "all") {
                    $(".system-card").fadeIn(180);
                } else {
                    $(".system-card").hide();
                    $('.system-card[data-system-card="' + system + '"]').fadeIn(180);
                }
            });
        });
    </script>
</body>
</html>
