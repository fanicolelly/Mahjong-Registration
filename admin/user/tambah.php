<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Muat koneksi, class User, dan fungsi validasi
    require_once("../../config/connection.php");
    require_once("../../class/User.php");
    require_once("../../includes/validasi_user.php");

    $user_model = new User($db_mahjong->getConnection());

    $prefix        = '../../';
    $halaman_aktif = 'user';
    $judul_halaman = 'Tambah User';

    $semua_role    = [];
    $field_errors  = [];
    $general_error = '';
    $old_nama      = '';
    $old_email     = '';
    $old_no_hp     = '';
    $old_id_role   = 'R002';

    // Ambil daftar role untuk pilihan dropdown
    try {
        $semua_role = $user_model->getAllRole();
    } catch(PDOException $e) {
        $general_error = 'Terjadi kesalahan, silakan coba lagi.';
    }

    // Proses tambah user saat form dikirim
    if($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Input
        $nama       = trim($_POST['nama']     ?? '');
        $email      = trim($_POST['email']    ?? '');
        $no_hp      = trim($_POST['no_hp']    ?? '');
        $id_role    = trim($_POST['id_role']  ?? '');
        $password   = $_POST['password']      ?? '';
        $konfirmasi = $_POST['konfirmasi']    ?? '';

        $old_nama    = $nama;
        $old_email   = $email;
        $old_no_hp   = $no_hp;
        $old_id_role = $id_role;

        // Validasi field umum (password wajib)
        $field_errors = validasi_user($nama, $email, $no_hp, $password, $konfirmasi, true);

        // Validasi pilihan role terhadap daftar role dari database
        $role_valid = false;
        foreach($semua_role as $role_row) {
            if($role_row['id_role'] === $id_role) {
                $role_valid = true;
                break;
            }
        }
        if(!$role_valid) {
            $field_errors['id_role'][] = 'Role wajib dipilih.';
        }

        // Simpan ke database jika semua validasi lolos
        if(empty($field_errors)) {
            try {
                $result = $user_model->create($nama, $email, $no_hp, $password, $id_role);

                if($result['success']) {
                    // Output: kembali ke halaman daftar user dengan toast sukses
                    $_SESSION['notif'] = 'User baru berhasil ditambahkan (ID: ' . $result['id_user'] . ').';
                    header('Location: index.php');
                    exit;
                } else {
                    $general_error = $result['message'];
                }
            } catch(PDOException $e) {
                $general_error = 'Terjadi kesalahan, silakan coba lagi.';
            }
        }
    }

    include($prefix . 'includes/admin_header.php');
?>

    <!-- Header halaman -->
    <h1 class="adm-title">Tambah User</h1>
    <p class="adm-subtitle">Tambahkan akun admin atau customer baru.</p>

    <div class="adm-form-card">
        <!-- Kotak pesan error dari database -->
        <?php if($general_error !== '') { ?>
            <div class="auth-error-box">
                <span><?php echo htmlspecialchars($general_error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php } ?>

        <!-- Form tambah user -->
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

            <!-- Role -->
            <div class="form-group">
                <label for="id_role" class="form-label">Role</label>
                <select id="id_role" name="id_role" class="form-input<?php echo !empty($field_errors['id_role']) ? ' is-invalid' : ''; ?>" required>
                    <?php foreach($semua_role as $role_row) { ?>
                        <option value="<?php echo htmlspecialchars($role_row['id_role'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $old_id_role === $role_row['id_role'] ? ' selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst($role_row['role']), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if(!empty($field_errors['id_role'])) { ?>
                    <?php foreach($field_errors['id_role'] as $err) { ?>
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

            <!-- Tombol aksi -->
            <div class="flex flex-col sm:flex-row gap-3 mt-2">
                <button type="submit" class="btn-submit mt-0">Simpan</button>
                <a href="index.php" class="adm-btn-secondary">Batal</a>
            </div>
        </form>
    </div>

        </div>
    </main>

    <!-- JS halaman admin -->
    <script src="<?php echo $prefix; ?>assets/js/home.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $prefix; ?>assets/js/auth.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $prefix; ?>assets/js/admin.js?v=<?php echo time(); ?>"></script>
</body>
</html>
