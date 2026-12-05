<?php
    // Pastikan hanya admin yang bisa mengakses halaman ini
    require_once("../../includes/auth_check.php");
    wajib_admin('../../');

    // Muat koneksi dan class Meja
    require_once("../../config/connection.php");
    require_once("../../class/Meja.php");

    $meja_model = new Meja($db_mahjong->getConnection());

    $prefix        = '../../';
    $halaman_aktif = 'meja';
    $judul_halaman = 'Manajemen Meja';

    $daftar_meja = [];
    $error_db    = '';

    // Ambil semua data meja beserta statusnya
    try {
        $daftar_meja = $meja_model->getAll();
    } catch(PDOException $e) {
        $error_db = 'Terjadi kesalahan, silakan coba lagi.';
    }

    include($prefix . 'includes/admin_header.php');
?>

    <!-- Header halaman -->
    <h1 class="adm-title">Manajemen Meja</h1>
    <p class="adm-subtitle">Kelola daftar meja mahjong, harga sewa per jam, dan status ketersediaannya.</p>

    <!-- Pesan error jika gagal membaca database -->
    <?php if($error_db !== '') { ?>
        <div class="auth-error-box">
            <span><?php echo htmlspecialchars($error_db, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php } ?>

    <div class="adm-card">
        <!-- Toolbar pencarian dan tombol tambah -->
        <div class="adm-toolbar">
            <input type="text" id="search" class="adm-search" placeholder="Cari ID meja, nama meja, harga, atau status...">
            <a href="tambah.php" class="adm-btn-add">
                <i class="fa-solid fa-plus"></i> Tambah Meja
            </a>
        </div>

        <!-- Tabel daftar meja -->
        <div class="adm-table-wrap">
            <table class="adm-table" id="table">
                <thead>
                    <tr>
                        <th class="adm-th">ID Meja</th>
                        <th class="adm-th">Nama Meja</th>
                        <th class="adm-th">Harga / Jam</th>
                        <th class="adm-th">Status</th>
                        <th class="adm-th">Ketersediaan</th>
                        <th class="adm-th">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($daftar_meja)) { ?>
                        <tr>
                            <td colspan="6" class="adm-td text-center text-gray-500">Belum ada data meja</td>
                        </tr>
                    <?php } else { ?>
                        <?php foreach($daftar_meja as $row) { ?>
                            <?php $sudah_inactive = ($row['id_status_meja'] === 'SM002'); ?>
                            <tr>
                                <td class="adm-td font-semibold"><?php echo htmlspecialchars($row['id_meja'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td"><?php echo htmlspecialchars($row['nama_meja'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="adm-td"><?php echo 'Rp ' . number_format((float) $row['harga'], 0, ',', '.'); ?></td>
                                <td class="adm-td">
                                    <?php if($row['id_status_meja'] === 'SM001') { ?>
                                        <span class="status-badge"><?php echo htmlspecialchars($row['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } elseif($row['id_status_meja'] === 'SM003') { ?>
                                        <span class="adm-badge-admin"><?php echo htmlspecialchars($row['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } else { ?>
                                        <span class="adm-badge-customer"><?php echo htmlspecialchars($row['status_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                </td>
                                <td class="adm-td">
                                    <?php if(!empty($row['bisa_dibooking'])) { ?>
                                        <span class="text-xs font-semibold text-burgundy">Bisa Dibook</span>
                                    <?php } else { ?>
                                        <span class="text-xs text-gray-500">Tidak Bisa Dibook</span>
                                    <?php } ?>
                                </td>
                                <td class="adm-td">
                                    <div class="flex items-center gap-2">
                                        <!-- Tombol edit via POST -->
                                        <form method="POST" action="edit.php">
                                            <button type="submit" name="edit_id" value="<?php echo htmlspecialchars($row['id_meja'], ENT_QUOTES, 'UTF-8'); ?>" class="adm-btn adm-btn-edit">Edit</button>
                                        </form>
                                        <!-- Tombol hapus (soft delete ke Inactive) disembunyikan jika sudah Inactive -->
                                        <?php if(!$sudah_inactive) { ?>
                                            <form method="POST" action="hapus.php">
                                                <button type="submit" name="delete_id" value="<?php echo htmlspecialchars($row['id_meja'], ENT_QUOTES, 'UTF-8'); ?>" class="adm-btn adm-btn-delete">Hapus</button>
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
    <script src="<?php echo $prefix; ?>assets/js/meja.js?v=<?php echo time(); ?>"></script>
</body>
</html>
