<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Muat koneksi dan class User
    require_once("../../config/connection.php");
    require_once("../../class/User.php");

    $user_model = new User($db_mahjong->getConnection());

    $prefix        = '../../';
    $halaman_aktif = 'user';
    $judul_halaman = 'Manajemen User';

    $daftar_user = [];
    $error_db    = '';

    // Ambil semua data user
    try {
        $daftar_user = $user_model->getAll();
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan, silakan coba lagi.';
    }

    include($prefix . 'includes/admin_header.php');
?>

    <!-- Header halaman -->
    <h1 class="adm-title">Manajemen User</h1>
    <p class="adm-subtitle">Kelola akun admin dan customer yang terdaftar di Mahjong House.</p>

    <!-- Pesan error jika gagal membaca database -->
    <?php if($error_db !== '') { ?>
        <div class="auth-error-box">
            <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php } ?>

    <div class="adm-card">
        <!-- Toolbar pencarian dan tombol tambah -->
        <div class="adm-toolbar">
            <input type="text" id="search" class="adm-search" placeholder="Cari nama, email, no HP, role, atau status...">
            <a href="tambah.php" class="adm-btn-add">
                <i class="fa-solid fa-plus"></i> Tambah User
            </a>
        </div>

        <!-- Tabel daftar user -->
        <div class="adm-table-wrap">
            <table class="adm-table" id="table">
                <thead>
                    <tr>
                        <th class="adm-th">ID</th>
                        <th class="adm-th">Nama</th>
                        <th class="adm-th">Email</th>
                        <th class="adm-th">No HP</th>
                        <th class="adm-th">Role</th>
                        <th class="adm-th">Status</th>
                        <th class="adm-th">Terdaftar</th>
                        <th class="adm-th">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($daftar_user)) { ?>
                        <tr>
                            <td colspan="8" class="adm-td text-center text-gray-500">Belum ada data user</td>
                        </tr>
                    <?php } else { ?>
                        <?php foreach($daftar_user as $row) { ?>
                            <?php $adalah_diri_sendiri = ($row['id_user'] === ($_SESSION['user_id'] ?? '')); ?>
                            <tr>
                                <td class="adm-td font-semibold"><?php echo htmlspecialchars($row['id_user'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td">
                                    <?php echo htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if($adalah_diri_sendiri) { ?>
                                        <span class="text-xs font-semibold text-mahjong-red">(Anda)</span>
                                    <?php } ?>
                                </td>
                                <td class="adm-td"><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td"><?php echo htmlspecialchars($row['no_telp'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td">
                                    <?php if($row['role'] === 'admin') { ?>
                                        <span class="adm-badge-admin">Admin</span>
                                    <?php } else { ?>
                                        <span class="adm-badge-customer">Customer</span>
                                    <?php } ?>
                                </td>
                                <td class="adm-td">
                                    <?php if($row['id_status_user'] === 'SU001') { ?>
                                        <span class="status-badge"><?php echo htmlspecialchars($row['status_user'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } else { ?>
                                        <span class="adm-badge-inactive"><?php echo htmlspecialchars($row['status_user'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                </td>
                                <td class="adm-td"><?php echo htmlspecialchars(date('d-m-Y', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td">
                                    <div class="flex items-center gap-2">
                                        <!-- Tombol edit via POST -->
                                        <form method="POST" action="edit.php">
                                            <button type="submit" name="edit_id" value="<?php echo htmlspecialchars($row['id_user'], ENT_QUOTES, 'UTF-8'); ?>" class="adm-btn adm-btn-edit">Edit</button>
                                        </form>
                                        <!-- Tombol nonaktifkan/aktifkan via POST (disembunyikan untuk akun sendiri) -->
                                        <?php if(!$adalah_diri_sendiri) { ?>
                                            <form method="POST" action="status.php">
                                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($row['id_user'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php if($row['id_status_user'] === 'SU001') { ?>
                                                    <button type="submit" name="aksi" value="nonaktifkan" class="adm-btn adm-btn-delete" onclick="return confirm('Nonaktifkan user ini? User tidak bisa login, tetapi riwayat datanya tetap tersimpan.')">Nonaktifkan</button>
                                                <?php } else { ?>
                                                    <button type="submit" name="aksi" value="aktifkan" class="adm-btn adm-btn-activate" onclick="return confirm('Aktifkan kembali user ini?')">Aktifkan</button>
                                                <?php } ?>
                                            </form>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } ?>
                </tbody>
            </table>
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
