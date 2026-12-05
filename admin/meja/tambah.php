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
    $judul_halaman = 'Tambah Meja';

    $semua_status       = [];
    $field_errors       = [];
    $general_error      = '';
    $old_nama_meja      = '';
    $old_harga          = '';
    $old_id_status_meja = 'SM001';

    // Ambil daftar status meja dari master tabel status_meja
    try {
        $semua_status = $meja_model->getAllStatus();
    } catch(PDOException $e) {
        $general_error = 'Terjadi kesalahan, silakan coba lagi.';
    }

    // Proses tambah meja saat form dikirim
    if($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nama_meja      = trim($_POST['nama_meja']      ?? '');
        $harga          = trim($_POST['harga']          ?? '');
        $id_status_meja = trim($_POST['id_status_meja'] ?? '');

        $old_nama_meja      = $nama_meja;
        $old_harga          = $harga;
        $old_id_status_meja = $id_status_meja;

        // Validasi nama_meja (VARCHAR(20))
        if($nama_meja === '') {
            $field_errors['nama_meja'][] = 'Nama meja wajib diisi.';
        } elseif(mb_strlen($nama_meja) > 20) {
            $field_errors['nama_meja'][] = 'Nama meja maksimal 20 karakter.';
        }

        // Validasi harga (NUMERIC(12,2) > 0)
        if($harga === '') {
            $field_errors['harga'][] = 'Harga wajib diisi.';
        } elseif(!is_numeric($harga) || (float) $harga <= 0) {
            $field_errors['harga'][] = 'Harga harus berupa angka lebih dari 0.';
        }

        // Validasi pilihan status terhadap master tabel status_meja
        $status_valid = false;
        foreach($semua_status as $status_row) {
            if($status_row['id_status_meja'] === $id_status_meja) {
                $status_valid = true;
                break;
            }
        }
        if(!$status_valid) {
            $field_errors['id_status_meja'][] = 'Status meja wajib dipilih.';
        }

        // Simpan ke database jika semua validasi lolos
        if(empty($field_errors)) {
            try {
                $result = $meja_model->create($nama_meja, $harga, $id_status_meja);

                if($result['success']) {
                    $_SESSION['notif'] = 'Meja baru berhasil ditambahkan (ID: ' . $result['id_meja'] . ').';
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
    <h1 class="adm-title">Tambah Meja</h1>
    <p class="adm-subtitle">Tambahkan data meja mahjong baru ke sistem.</p>

    <div class="adm-form-card">
        <!-- Kotak pesan error dari database -->
        <?php if($general_error !== '') { ?>
            <div class="auth-error-box">
                <span><?php echo htmlspecialchars($general_error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php } ?>

        <!-- Form tambah meja -->
        <form method="post" action="" class="auth-form">
            <!-- Nama Meja -->
            <div class="form-group">
                <label for="nama_meja" class="form-label">Nama Meja</label>
                <input type="text" id="nama_meja" name="nama_meja" maxlength="20" class="form-input<?php echo !empty($field_errors['nama_meja']) ? ' is-invalid' : ''; ?>" placeholder="Contoh: Meja 1 atau VIP 01" required value="<?php echo htmlspecialchars($old_nama_meja, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if(empty($field_errors['nama_meja'])) { ?>
                    <span class="form-hint">Maksimal 20 karakter. ID meja dibuat otomatis (M001, M002, dst).</span>
                <?php } else { ?>
                    <?php foreach($field_errors['nama_meja'] as $err) { ?>
                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- Harga per Jam -->
            <div class="form-group">
                <label for="harga" class="form-label">Harga per Jam (Rp)</label>
                <input type="number" id="harga" name="harga" min="1" step="any" class="form-input<?php echo !empty($field_errors['harga']) ? ' is-invalid' : ''; ?>" placeholder="Contoh: 40000" required value="<?php echo htmlspecialchars($old_harga, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if(!empty($field_errors['harga'])) { ?>
                    <?php foreach($field_errors['harga'] as $err) { ?>
                        <span class="form-error"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- Status Meja -->
            <div class="form-group">
                <label for="id_status_meja" class="form-label">Status Meja</label>
                <select id="id_status_meja" name="id_status_meja" class="form-input<?php echo !empty($field_errors['id_status_meja']) ? ' is-invalid' : ''; ?>" required>
                    <?php foreach($semua_status as $status_row) { ?>
                        <option value="<?php echo htmlspecialchars($status_row['id_status_meja'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $old_id_status_meja === $status_row['id_status_meja'] ? ' selected' : ''; ?>>
                            <?php echo htmlspecialchars($status_row['status_meja'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if(empty($field_errors['id_status_meja'])) { ?>
                    <span class="form-hint">Hanya meja berstatus Active yang dapat dibooking customer.</span>
                <?php } else { ?>
                    <?php foreach($field_errors['id_status_meja'] as $err) { ?>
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
</body>
</html>
