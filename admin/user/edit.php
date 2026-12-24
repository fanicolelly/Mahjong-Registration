<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Muat koneksi, class User, dan fungsi validasi
    require_once("../../config/connection.php");
    require_once("../../class/User.php");
    require_once("../../includes/validasi_user.php");

    $user_model = new User($db_mahjong->getConnection());

    // Ambil edit_id dari POST; jika kosong, kembalikan ke halaman daftar
    $edit_id = trim($_POST['edit_id'] ?? '');
    if($edit_id === '') {
        header('Location: index.php');
        exit;
    }

    $prefix        = '../../';
    $halaman_aktif = 'user';
    $judul_halaman = 'Edit User';

    $user_data     = false;
    $semua_role    = [];
    $field_errors  = [];
    $general_error = '';

    // Ambil data user yang akan diedit dan daftar role
    try {
        $user_data  = $user_model->getById($edit_id);
        $semua_role = $user_model->getAllRole();
    } catch(PDOException $e) {
        $_SESSION['notif_error'] = 'Terjadi kesalahan, silakan coba lagi.';
        header('Location: index.php');
        exit;
    }

    if(!$user_data) {
        $_SESSION['notif_error'] = 'User tidak ditemukan.';
        header('Location: index.php');
        exit;
    }

    // Cek apakah admin sedang mengedit akunnya sendiri
    $sedang_edit_diri_sendiri = ($edit_id === ($_SESSION['user_id'] ?? ''));

    // Nilai awal form diambil dari data database
    $old_nama    = $user_data['nama'];
    $old_email   = $user_data['email'];
    $old_no_hp   = $user_data['no_telp'];
    $old_id_role = $user_data['id_role'];

    // Proses simpan perubahan saat tombol simpan diklik
    if(isset($_POST['simpan'])) {
        // Input
        $nama       = trim($_POST['nama']     ?? '');
        $email      = trim($_POST['email']    ?? '');
        $no_hp      = trim($_POST['no_hp']    ?? '');
        $id_role    = $sedang_edit_diri_sendiri ? $user_data['id_role'] : trim($_POST['id_role'] ?? '');
        $password   = $_POST['password']      ?? '';
        $konfirmasi = $_POST['konfirmasi']    ?? '';

        $old_nama    = $nama;
        $old_email   = $email;
        $old_no_hp   = $no_hp;
        $old_id_role = $id_role;

        // Validasi field (password opsional: false)
        $field_errors = validasi_user($nama, $email, $no_hp, $password, $konfirmasi, false);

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

        // Simpan perubahan jika validasi lolos
        if(empty($field_errors)) {
            try {
                $result = $user_model->update($edit_id, $nama, $email, $no_hp, $id_role, $password, $_SESSION['user_id'] ?? '');

                if($result['success']) {
                    // Perbarui nama di session jika mengedit akun sendiri
                    if($sedang_edit_diri_sendiri) {
                        $_SESSION['nama'] = $nama;
                    }

                    // Output: kembali ke halaman daftar user dengan toast sukses
                    $_SESSION['notif'] = 'Data user berhasil diperbarui.';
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
    <h1 class="adm-title">Edit User</h1>
    <p class="adm-subtitle">Perbarui data akun pengguna.</p>

    <div class="adm-form-card">
        <!-- Kotak pesan error dari database -->
        <?php if($general_error !== '') { ?>
            <div class="auth-error-box">
                <span><?php echo htmlspecialchars($general_error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php } ?>

        <!-- Form edit user -->
        <form method="post" action="" class="auth-form">
            <input type="hidden" name="edit_id" value="<?php echo htmlspecialchars($edit_id, ENT_QUOTES, 'UTF-8'); ?>">

            <!-- ID User (read-only) -->
            <div class="form-group">
                <label for="id_user_tampil" class="form-label">ID User</label>
                <input type="text" id="id_user_tampil" class="form-input bg-gray-100" value="<?php echo htmlspecialchars($user_data['id_user'], ENT_QUOTES, 'UTF-8'); ?>" readonly disabled>
            </div>

            <!-- Status akun (read-only) -->
            <div class="form-group">
                <span class="form-label">Status Akun</span>
                <div>
                    <?php if($user_data['id_status_user'] === 'SU001') { ?>
                        <span class="status-badge"><?php echo htmlspecialchars($user_data['status_user'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } else { ?>
                        <span class="adm-badge-inactive"><?php echo htmlspecialchars($user_data['status_user'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                </div>
                <span class="form-hint">Status diubah lewat tombol Nonaktifkan/Aktifkan di daftar user.</span>
            </div>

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
                <?php if($sedang_edit_diri_sendiri) { ?>
                    <select id="id_role" class="form-input bg-gray-100" disabled>
                        <?php foreach($semua_role as $role_row) { ?>
                            <option value="<?php echo htmlspecialchars($role_row['id_role'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $old_id_role === $role_row['id_role'] ? ' selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucfirst($role_row['role']), ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="hidden" name="id_role" value="<?php echo htmlspecialchars($old_id_role, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="form-hint">Role akun sendiri tidak bisa diubah.</span>
                <?php } else { ?>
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
                <?php } ?>
            </div>

            <!-- Password Baru -->
            <div class="form-group">
                <label for="password" class="form-label">Password Baru</label>
                <div class="password-input-wrap">
                    <input type="password" id="password" name="password" class="form-input<?php echo !empty($field_errors['password']) ? ' is-invalid' : ''; ?>" placeholder="Kosongkan jika tidak diganti" autocomplete="new-password">
                    <button type="button" class="btn-toggle-password" tabindex="-1">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <?php if(empty($field_errors['password'])) { ?>
                    <span class="form-hint">Kosongkan jika tidak ingin mengganti password.</span>
                <?php } else { ?>
                    <?php foreach($field_errors['password'] as $err) { ?>
                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- Konfirmasi Password Baru -->
            <div class="form-group">
                <label for="konfirmasi" class="form-label">Konfirmasi Password Baru</label>
                <div class="password-input-wrap">
                    <input type="password" id="konfirmasi" name="konfirmasi" class="form-input<?php echo !empty($field_errors['konfirmasi']) ? ' is-invalid' : ''; ?>" placeholder="Ulangi password baru" autocomplete="new-password">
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
                <button type="submit" name="simpan" class="btn-submit mt-0">Simpan</button>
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
