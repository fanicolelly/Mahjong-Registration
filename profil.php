<?php
    // Pastikan hanya pengguna yang sudah login yang bisa mengakses halaman profil
    require_once("includes/auth_check.php");
    wajib_login();

    // Muat koneksi, class User, dan fungsi validasi
    require_once("config/connection.php");
    require_once("class/User.php");
    require_once("includes/validasi_user.php");

    $user_model = new User($db_mahjong->getConnection());

    $prefix        = '';
    $judul_halaman = 'Profil Saya - Mahjong House';
    $halaman_aktif = '';

    $user_data     = false;
    $error_db      = '';

    // Ambil data profil milik user yang sedang login
    try {
        $user_data = $user_model->getById($_SESSION['user_id']);
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan, silakan coba lagi.';
    }

    // Jika user tidak ditemukan di database, paksa logout
    if($error_db === '' && !$user_data) {
        header('Location: logout.php');
        exit;
    }

    // Siapkan variabel error terpisah untuk kedua form
    $profil_errors          = [];
    $profil_general_error   = '';
    $password_errors        = [];
    $password_general_error = '';

    $old_nama  = $user_data ? $user_data['nama']    : '';
    $old_email = $user_data ? $user_data['email']   : '';
    $old_no_hp = $user_data ? $user_data['no_telp'] : '';

    // Proses form 1: Simpan perubahan data diri
    if(isset($_POST['simpan_profil']) && $user_data) {
        // Input
        $nama  = trim($_POST['nama']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');

        $old_nama  = $nama;
        $old_email = $email;
        $old_no_hp = $no_hp;

        // Validasi data diri (aturan password dilewati karena parameter terakhir false)
        $profil_errors = validasi_user($nama, $email, $no_hp, '', '', false);

        if(empty($profil_errors)) {
            try {
                $result = $user_model->updateProfil($_SESSION['user_id'], $nama, $email, $no_hp);

                if($result['success']) {
                    // Perbarui nama di session agar navbar langsung menampilkan nama baru
                    $_SESSION['nama']  = $nama;
                    $_SESSION['notif'] = 'Profil berhasil diperbarui.';

                    // Output: redirect agar refresh tidak mengirim ulang form
                    header('Location: profil.php');
                    exit;
                } else {
                    $profil_general_error = $result['message'];
                }
            } catch(PDOException $e) {
                $profil_general_error = 'Terjadi kesalahan, silakan coba lagi.';
            }
        }
    }

    // Proses form 2: Ganti password
    if(isset($_POST['ganti_password']) && $user_data) {
        // Input (password tidak di-trim)
        $password_lama = $_POST['password_lama'] ?? '';
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi    = $_POST['konfirmasi']    ?? '';

        // Validasi password lama wajib diisi
        if($password_lama === '') {
            $password_errors['password_lama'][] = 'Password lama wajib diisi.';
        }

        // Validasi password baru dan konfirmasi lewat validasi_password()
        $pw_baru_errors = validasi_password($password_baru, $konfirmasi);
        foreach($pw_baru_errors as $key => $msgs) {
            $password_errors[$key] = $msgs;
        }

        if(empty($password_errors)) {
            try {
                $result = $user_model->gantiPassword($_SESSION['user_id'], $password_lama, $password_baru);

                if($result['success']) {
                    // Perbarui ID session setelah ganti password untuk keamanan
                    session_regenerate_id(true);
                    $_SESSION['notif'] = 'Password berhasil diganti.';

                    // Output: redirect agar refresh tidak mengirim ulang form
                    header('Location: profil.php');
                    exit;
                } else {
                    if($result['message'] === 'Password lama salah.') {
                        $password_errors['password_lama'][] = $result['message'];
                    } else {
                        $password_errors['password'][] = $result['message'];
                    }
                }
            } catch(PDOException $e) {
                $password_general_error = 'Terjadi kesalahan, silakan coba lagi.';
            }
        }
    }

    include('includes/header.php');
?>

    <section class="prf-main">
        <div class="container">
            <!-- Pesan error jika gagal memuat data dari database -->
            <?php if($error_db !== '') { ?>
                <div class="auth-error-box">
                    <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php } ?>

            <?php if($user_data) { ?>
                <?php $inisial = mb_strtoupper(mb_substr($user_data['nama'], 0, 1, 'UTF-8'), 'UTF-8'); ?>

                <!-- Kartu ringkasan profil -->
                <div class="prf-summary">
                    <div class="prf-summary-user">
                        <div class="prf-avatar"><?php echo htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div>
                            <h1 class="font-heading text-2xl font-bold text-burgundy"><?php echo htmlspecialchars($user_data['nama'], ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($user_data['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="prf-info-row">
                                <?php if($user_data['role'] === 'admin') { ?>
                                    <span class="adm-badge-admin">Admin</span>
                                <?php } else { ?>
                                    <span class="adm-badge-customer">Customer</span>
                                <?php } ?>
                                <span>ID: <strong><?php echo htmlspecialchars($user_data['id_user'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                                <span>Bergabung sejak: <strong><?php echo htmlspecialchars(date('d-m-Y', strtotime($user_data['created_at'])), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grid dua form: Data Diri & Ganti Password -->
                <div class="prf-grid">
                    <!-- Kartu 1: Form Data Diri -->
                    <div class="prf-card">
                        <h2 class="prf-card-title">Data Diri</h2>

                        <?php if($profil_general_error !== '') { ?>
                            <div class="auth-error-box">
                                <span><?php echo htmlspecialchars($profil_general_error, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php } ?>

                        <form method="post" action="" class="auth-form">
                            <!-- Nama lengkap -->
                            <div class="form-group">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" id="nama" name="nama" class="form-input<?php echo !empty($profil_errors['nama']) ? ' is-invalid' : ''; ?>" placeholder="Masukkan nama lengkap" required autocomplete="name" value="<?php echo htmlspecialchars($old_nama, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if(!empty($profil_errors['nama'])) { ?>
                                    <?php foreach($profil_errors['nama'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Email -->
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-input<?php echo !empty($profil_errors['email']) ? ' is-invalid' : ''; ?>" placeholder="nama@email.com" required autocomplete="email" value="<?php echo htmlspecialchars($old_email, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if(!empty($profil_errors['email'])) { ?>
                                    <?php foreach($profil_errors['email'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Nomor HP -->
                            <div class="form-group">
                                <label for="no_hp" class="form-label">Nomor HP</label>
                                <input type="tel" id="no_hp" name="no_hp" class="form-input<?php echo !empty($profil_errors['no_hp']) ? ' is-invalid' : ''; ?>" placeholder="08xxxxxxxxxx" required autocomplete="tel" inputmode="numeric" value="<?php echo htmlspecialchars($old_no_hp, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if(empty($profil_errors['no_hp'])) { ?>
                                    <span class="form-hint">Harus diawali 08, contoh: 081234567890.</span>
                                <?php } else { ?>
                                    <?php foreach($profil_errors['no_hp'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <button type="submit" name="simpan_profil" class="btn-submit">Simpan Data Diri</button>
                        </form>
                    </div>

                    <!-- Kartu 2: Form Ganti Password -->
                    <div class="prf-card">
                        <h2 class="prf-card-title">Ganti Password</h2>

                        <?php if($password_general_error !== '') { ?>
                            <div class="auth-error-box">
                                <span><?php echo htmlspecialchars($password_general_error, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php } ?>

                        <form method="post" action="" class="auth-form">
                            <!-- Password lama -->
                            <div class="form-group">
                                <label for="password_lama" class="form-label">Password Lama</label>
                                <div class="password-input-wrap">
                                    <input type="password" id="password_lama" name="password_lama" class="form-input<?php echo !empty($password_errors['password_lama']) ? ' is-invalid' : ''; ?>" placeholder="Masukkan password lama" required autocomplete="current-password">
                                    <button type="button" class="btn-toggle-password" tabindex="-1">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                <?php if(!empty($password_errors['password_lama'])) { ?>
                                    <?php foreach($password_errors['password_lama'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Password baru -->
                            <div class="form-group">
                                <label for="password_baru" class="form-label">Password Baru</label>
                                <div class="password-input-wrap">
                                    <input type="password" id="password_baru" name="password_baru" class="form-input<?php echo !empty($password_errors['password']) ? ' is-invalid' : ''; ?>" placeholder="Buat password baru" required autocomplete="new-password">
                                    <button type="button" class="btn-toggle-password" tabindex="-1">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                <?php if(empty($password_errors['password'])) { ?>
                                    <span class="form-hint">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, dan angka.</span>
                                <?php } else { ?>
                                    <?php foreach($password_errors['password'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Konfirmasi password baru -->
                            <div class="form-group">
                                <label for="konfirmasi" class="form-label">Konfirmasi Password Baru</label>
                                <div class="password-input-wrap">
                                    <input type="password" id="konfirmasi" name="konfirmasi" class="form-input<?php echo !empty($password_errors['konfirmasi']) ? ' is-invalid' : ''; ?>" placeholder="Ulangi password baru" required autocomplete="new-password">
                                    <button type="button" class="btn-toggle-password" tabindex="-1">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                <?php if(!empty($password_errors['konfirmasi'])) { ?>
                                    <?php foreach($password_errors['konfirmasi'] as $err) { ?>
                                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <button type="submit" name="ganti_password" class="btn-submit">Ganti Password</button>
                        </form>
                    </div>
                </div>
            <?php } ?>
        </div>
    </section>

<?php include('includes/footer.php'); ?>
