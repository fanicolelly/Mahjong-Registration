<?php
    // Mulai session jika belum aktif
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Muat koneksi dan class User
    require_once("config/connection.php");
    require_once("class/User.php");

    $user_model = new User($db_mahjong->getConnection());

    // Jika sudah login, arahkan sesuai role
    if(!empty($_SESSION['user_id'])) {
        if($_SESSION['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }

    // Batas panjang karakter
    $min_password = 8;
    $max_password = 72;
    $min_hp_digit = 10;
    $max_hp_digit = 13;

    $field_errors  = [];
    $general_error = '';
    $old_nama      = '';
    $old_email     = '';
    $old_no_hp     = '';

    // Proses registrasi saat form dikirim
    if($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Input
        $nama       = trim($_POST['nama']       ?? '');
        $email      = trim($_POST['email']      ?? '');
        $no_hp      = trim($_POST['no_hp']      ?? '');
        $password   = $_POST['password']        ?? '';
        $konfirmasi = $_POST['konfirmasi']      ?? '';

        $old_nama  = $nama;
        $old_email = $email;
        $old_no_hp = $no_hp;

        // Validasi nama
        if($nama === '') {
            $field_errors['nama'][] = 'Nama lengkap wajib diisi.';
        } elseif(mb_strlen($nama) > 100) {
            $field_errors['nama'][] = 'Nama tidak boleh lebih dari 100 karakter.';
        }

        // Validasi email
        if($email === '') {
            $field_errors['email'][] = 'Email wajib diisi.';
        } elseif(mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $field_errors['email'][] = 'Email tidak valid';
        }

        // Validasi nomor HP
        $digits = preg_replace('/\D/', '', $no_hp);
        if($no_hp === '' || $digits === '') {
            $field_errors['no_hp'][] = 'Nomor HP wajib diisi.';
        } else {
            $len_digits = strlen($digits);
            if(strpos($digits, '08') !== 0) {
                // Cek awalan nomor HP
                $field_errors['no_hp'][] = 'Nomor HP harus diawali 08, contoh: 081234567890.';
            } elseif($len_digits < $min_hp_digit || $len_digits > $max_hp_digit) {
                // Cek panjang digit nomor HP
                $field_errors['no_hp'][] = 'Nomor HP tidak valid.';
            }
        }

        // Validasi password
        if($password === '') {
            $field_errors['password'][] = 'Password wajib diisi.';
        } else {
            if(mb_strlen($password) < $min_password || mb_strlen($password) > $max_password || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
                $field_errors['password'][] = 'Password minimal 8 karakter, kombinasi huruf besar, huruf kecil, dan angka.';
            }
        }

        // Validasi konfirmasi password
        if($konfirmasi === '') {
            $field_errors['konfirmasi'][] = 'Konfirmasi password wajib diisi.';
        } elseif($konfirmasi !== $password) {
            $field_errors['konfirmasi'][] = 'Konfirmasi password tidak sama.';
        }

        // Simpan ke database jika validasi lolos
        if(empty($field_errors)) {
            try {
                $result = $user_model->register($nama, $email, $no_hp, $password);

                if($result['success']) {
                    // Output: kembali ke halaman login
                    header('Location: login.php?pesan=registrasi_sukses');
                    exit;
                } else {
                    $general_error = $result['message'];
                }
            } catch(PDOException $e) {
                $general_error = 'Terjadi kesalahan, silakan coba lagi.';
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up Customer - Mahjong House</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <?php include 'includes/tailwind.php'; ?>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="font-body">

    <div class="auth-wrapper">
        <!-- Logo brand -->
        <a href="index.php" class="auth-brand">
            <img src="assets/img/logo.svg" alt="Logo Mahjong House">
            <span>Mahjong <span class="gold">House</span></span>
        </a>

        <!-- Card sign up -->
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Sign Up</h1>
            </div>

            <!-- Pesan error umum -->
            <?php if(!empty($general_error)) { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($general_error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <!-- Form registrasi -->
            <form method="post" action="" class="auth-form">
                <!-- Nama lengkap -->
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-input<?php echo !empty($field_errors['nama']) ? ' is-invalid' : ''; ?>" placeholder="Masukkan nama lengkap" required autocomplete="name" value="<?php echo htmlspecialchars($old_nama, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if(!empty($field_errors['nama'])) { ?>
                        <?php foreach($field_errors['nama'] as $err) { ?>
                            <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } ?>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input<?php echo !empty($field_errors['email']) ? ' is-invalid' : ''; ?>" placeholder="nama@email.com" required autocomplete="email" value="<?php echo htmlspecialchars($old_email, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if(!empty($field_errors['email'])) { ?>
                        <?php foreach($field_errors['email'] as $err) { ?>
                            <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } ?>
                </div>

                <!-- Nomor HP -->
                <div class="form-group">
                    <label for="no_hp" class="form-label">Nomor HP</label>
                    <input type="tel" id="no_hp" name="no_hp" class="form-input<?php echo !empty($field_errors['no_hp']) ? ' is-invalid' : ''; ?>" placeholder="08xxxxxxxxxx" required autocomplete="tel" inputmode="numeric" value="<?php echo htmlspecialchars($old_no_hp, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if(empty($field_errors['no_hp'])) { ?>
                        <span class="form-hint">Harus diawali 08, contoh: 081234567890.</span>
                    <?php } else { ?>
                        <?php foreach($field_errors['no_hp'] as $err) { ?>
                            <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } ?>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-input-wrap">
                        <input type="password" id="password" name="password" class="form-input<?php echo !empty($field_errors['password']) ? ' is-invalid' : ''; ?>" placeholder="Buat password" required autocomplete="new-password">
                        <button type="button" class="btn-toggle-password" tabindex="-1">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <?php if(empty($field_errors['password'])) { ?>
                        <span class="form-hint">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, dan angka.</span>
                    <?php } else { ?>
                        <?php foreach($field_errors['password'] as $err) { ?>
                            <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } ?>
                </div>

                <!-- Konfirmasi Password -->
                <div class="form-group">
                    <label for="konfirmasi" class="form-label">Konfirmasi Password</label>
                    <div class="password-input-wrap">
                        <input type="password" id="konfirmasi" name="konfirmasi" class="form-input<?php echo !empty($field_errors['konfirmasi']) ? ' is-invalid' : ''; ?>" placeholder="Ulangi password" required autocomplete="new-password">
                        <button type="button" class="btn-toggle-password" tabindex="-1">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <?php if(!empty($field_errors['konfirmasi'])) { ?>
                        <?php foreach($field_errors['konfirmasi'] as $err) { ?>
                            <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } ?>
                </div>

                <button type="submit" class="btn-submit">Sign Up</button>
            </form>

            <!-- Link login -->
            <div class="auth-switch-text">
                Already have an account? <a href="login.php">Log in</a>
            </div>
        </div>

        <!-- Kembali ke home -->
        <a href="index.php" class="auth-back-link">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Home
        </a>
    </div>

    <!-- JS auth -->
    <script src="assets/js/auth.js?v=<?php echo time(); ?>"></script>
</body>
</html>
