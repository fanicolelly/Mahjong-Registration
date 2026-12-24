<?php
    // Mulai session jika belum aktif
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Muat koneksi dan class User
    require_once("../config/connection.php");
    require_once("../class/User.php");

    $user_model = new User($db_mahjong->getConnection());

    // Jika sudah login, arahkan sesuai role
    if(!empty($_SESSION['user_id'])) {
        if($_SESSION['role'] === 'admin') {
            header('Location: dashboard.php');
        } else {
            header('Location: ../index.php');
        }
        exit;
    }

    $error_message = '';
    $old_email     = '';

    // Proses login admin saat form dikirim
    if($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Input
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']      ?? '';

        $old_email = $email;

        try {
            // Cek login dengan role admin
            $result = $user_model->login($email, $password, 'admin');

            if($result['success']) {
                // Perbarui ID session untuk mencegah session fixation
                session_regenerate_id(true);
                $user_model->setSession($result['data']);

                // Output: masuk ke dashboard admin
                header('Location: dashboard.php');
                exit;
            } else {
                if(isset($result['kode']) && $result['kode'] === 'nonaktif') {
                    $error_message = $result['message'];
                } else {
                    $error_message = 'Email atau password salah.';
                }
            }
        } catch(PDOException $e) {
            $error_message = 'Email atau password salah.';
        }
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Mahjong House</title>
    <!-- Mencegah mesin pencari mengindeks halaman admin yang tersembunyi -->
    <meta name="robots" content="noindex, nofollow">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <?php include '../includes/tailwind.php'; ?>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-4.0.0.js"></script>
</head>
<body class="font-body">

    <div class="auth-wrapper">
        <!-- Logo brand -->
        <a href="../index.php" class="auth-brand">
            <img src="../assets/img/logo.svg" alt="Logo Mahjong House">
            <span>Mahjong <span class="gold">House</span></span>
        </a>

        <!-- Card login admin -->
        <div class="auth-card admin-card">
            <div class="auth-header">
                <h1 class="auth-title">Admin Login</h1>
            </div>

            <!-- Kotak pesan error -->
            <?php if(!empty($error_message)) { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <!-- Form login admin -->
            <form method="post" action="" class="auth-form">
                <div class="form-group">
                    <label for="email" class="form-label">Email Admin</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="admin@mahjonghouse.id" required autocomplete="email" value="<?php echo htmlspecialchars($old_email, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-input-wrap">
                        <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password admin" required autocomplete="current-password">
                        <button type="button" class="btn-toggle-password" tabindex="-1">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Login</button>
            </form>
        </div>

        <!-- Kembali ke home -->
        <a href="../index.php" class="auth-back-link">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Home
        </a>
    </div>

    <!-- JS auth -->
    <script src="../assets/js/auth.js?v=<?php echo time(); ?>"></script>
</body>
</html>
