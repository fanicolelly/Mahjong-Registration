<?php
/**
 * Class User
 * ----------
 * Mengelola tabel `users` dan pengecekan `role`:
 * - Register customer baru (dari register.php) -> otomatis role 'R002' (customer)
 * - Login customer (dari login.php) -> cek role harus 'customer'
 * - Login admin (dari admin/login.php) -> cek role harus 'admin'
 */
class User
{
    private $conn;

    // Terima objek koneksi PDO dari dbConnection->getConnection()
    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Membuat ID user otomatis: U001, U002, U003, dst.
     * Admin dan customer memakai urutan ID yang sama. Pembeda keduanya ada di kolom id_role.
     */
    private function generateId()
    {
        $stmt = $this->conn->query("SELECT id_user FROM users ORDER BY LENGTH(id_user) DESC, id_user DESC LIMIT 1");
        $lastId = $stmt->fetchColumn();

        $next = $lastId ? ((int) substr($lastId, 1)) + 1 : 1;
        return 'U' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Registrasi customer baru (dipakai di register.php).
     */
    public function register($nama, $email, $no_telp, $password)
    {
        $nama = trim($nama);
        $email = trim(strtolower($email));
        // Ambil angka saja (buang spasi, strip, dan tanda +) agar format nomor seragam.
        $no_telp = preg_replace('/\D/', '', $no_telp);

        if ($nama === '' || $email === '' || $no_telp === '' || $password === '') {
            return ['success' => false, 'message' => 'Semua field wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format email tidak valid.'];
        }

        // Cek apakah email atau no_telp sudah terdaftar
        $cek = $this->conn->prepare("SELECT id_user FROM users WHERE email = ? OR no_telp = ? LIMIT 1");
        $cek->execute([$email, $no_telp]);
        if ($cek->fetch()) {
            return ['success' => false, 'message' => 'Email atau nomor telepon sudah terdaftar.'];
        }

        // Hash password agar aman dan unik di database
        $id_user = $this->generateId();
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $id_role = 'R002'; // Master role: R002 = customer

        $sql = "INSERT INTO users (id_user, nama, email, no_telp, password, id_role)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_user, $nama, $email, $no_telp, $password_hash, $id_role]);

        return ['success' => true, 'message' => 'Registrasi berhasil! Silakan login.', 'id_user' => $id_user];
    }

    /**
     * Login dengan pengecekan role.
     * - Untuk login.php: panggil login($email, $password, 'customer')
     * - Untuk admin/login.php: panggil login($email, $password, 'admin')
     */
    public function login($email, $password, $roleHarus = null)
    {
        $email = trim(strtolower($email));

        if ($email === '' || $password === '') {
            return ['success' => false, 'message' => 'Email dan password wajib diisi.'];
        }

        // Ambil data user beserta nama rolenya dari tabel `role`
        $sql = "SELECT u.*, r.role
                FROM users u
                JOIN role r ON u.id_role = r.id_role
                WHERE u.email = ?
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Cek apakah email ada dan password cocok
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Email atau password salah.'];
        }

        // Cek kesesuaian role (customer vs admin)
        if ($roleHarus !== null && $user['role'] !== $roleHarus) {
            return ['success' => false, 'message' => 'Akun Anda bukan ' . $roleHarus . ', tidak bisa login di halaman ini.'];
        }

        // Cek status akun (SU001 = Active)
        if ($user['id_status_user'] !== 'SU001') {
            return ['success' => false, 'kode' => 'nonaktif', 'message' => 'Akun Anda dinonaktifkan. Silakan hubungi admin.'];
        }

        // Jangan simpan password ke session/return
        unset($user['password']);

        return ['success' => true, 'message' => 'Login berhasil.', 'data' => $user];
    }

    /**
     * Simpan data user ke $_SESSION (sesuai key yang dipakai di index.php).
     */
    public function setSession($user)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
    }

    /**
     * Hapus session saat logout.
     */
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();
    }

    /**
     * Ambil semua user beserta nama role dan statusnya, urut berdasarkan ID (tanpa kolom password).
     */
    public function getAll()
    {
        $sql = "SELECT u.id_user, u.nama, u.email, u.no_telp, u.created_at, u.id_role, r.role, u.id_status_user, s.status_user
                FROM users u
                JOIN role r ON u.id_role = r.id_role
                JOIN status_user s ON u.id_status_user = s.id_status_user
                ORDER BY LENGTH(u.id_user) ASC, u.id_user ASC";
        return $this->conn->query($sql)->fetchAll();
    }

    /**
     * Ambil satu data user beserta nama role dan statusnya berdasarkan id_user (tanpa kolom password).
     */
    public function getById($id_user)
    {
        $sql = "SELECT u.id_user, u.nama, u.email, u.no_telp, u.created_at, u.id_role, r.role, u.id_status_user, s.status_user
                FROM users u
                JOIN role r ON u.id_role = r.id_role
                JOIN status_user s ON u.id_status_user = s.id_status_user
                WHERE u.id_user = ?
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_user]);
        return $stmt->fetch();
    }

    /**
     * Ambil semua pilihan role dari tabel `role` untuk dropdown.
     */
    public function getAllRole()
    {
        return $this->conn->query("SELECT id_role, role FROM role ORDER BY id_role ASC")->fetchAll();
    }

    /**
     * Hitung jumlah akun admin yang berstatus aktif ('SU001').
     */
    private function countAdmin()
    {
        $sql = "SELECT COUNT(*)
                FROM users u
                JOIN role r ON u.id_role = r.id_role
                WHERE r.role = 'admin' AND u.id_status_user = 'SU001'";
        return (int) $this->conn->query($sql)->fetchColumn();
    }

    /**
     * Tambah user baru oleh admin (bisa memilih role admin atau customer).
     */
    public function create($nama, $email, $no_telp, $password, $id_role)
    {
        $nama = trim($nama);
        $email = trim(strtolower($email));
        $no_telp = preg_replace('/\D/', '', $no_telp);
        $id_role = trim($id_role);

        if ($nama === '' || $email === '' || $no_telp === '' || $password === '' || $id_role === '') {
            return ['success' => false, 'message' => 'Semua field wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email tidak valid.'];
        }

        // Pastikan id_role terdaftar di tabel role
        $cekRole = $this->conn->prepare("SELECT id_role FROM role WHERE id_role = ? LIMIT 1");
        $cekRole->execute([$id_role]);
        if (!$cekRole->fetch()) {
            return ['success' => false, 'message' => 'Role yang dipilih tidak valid.'];
        }

        // Cek apakah email atau no_telp sudah terdaftar
        $cek = $this->conn->prepare("SELECT id_user FROM users WHERE email = ? OR no_telp = ? LIMIT 1");
        $cek->execute([$email, $no_telp]);
        if ($cek->fetch()) {
            return ['success' => false, 'message' => 'Email atau nomor telepon sudah terdaftar.'];
        }

        $id_user = $this->generateId();
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (id_user, nama, email, no_telp, password, id_role)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id_user, $nama, $email, $no_telp, $password_hash, $id_role]);

        return ['success' => true, 'message' => 'User baru berhasil ditambahkan.', 'id_user' => $id_user];
    }

    /**
     * Ubah data user oleh admin. Password hanya diperbarui jika tidak kosong.
     */
    public function update($id_user, $nama, $email, $no_telp, $id_role, $password = null, $id_user_login = null)
    {
        $userLama = $this->getById($id_user);
        if (!$userLama) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        $nama = trim($nama);
        $email = trim(strtolower($email));
        $no_telp = preg_replace('/\D/', '', $no_telp);
        $id_role = trim($id_role);

        if ($nama === '' || $email === '' || $no_telp === '' || $id_role === '') {
            return ['success' => false, 'message' => 'Nama, email, nomor HP, dan role wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email tidak valid.'];
        }

        // Pastikan id_role terdaftar di tabel role dan ambil nama rolenya
        $cekRole = $this->conn->prepare("SELECT id_role, role FROM role WHERE id_role = ? LIMIT 1");
        $cekRole->execute([$id_role]);
        $roleBaru = $cekRole->fetch();
        if (!$roleBaru) {
            return ['success' => false, 'message' => 'Role yang dipilih tidak valid.'];
        }

        // Cegah admin mengubah role akunnya sendiri
        if ($id_user === $id_user_login && $id_role !== $userLama['id_role']) {
            return ['success' => false, 'message' => 'Anda tidak bisa mengubah role akun Anda sendiri.'];
        }

        // Pastikan minimal masih tersisa satu admin aktif
        if ($userLama['role'] === 'admin' && $userLama['id_status_user'] === 'SU001' && $roleBaru['role'] !== 'admin' && $this->countAdmin() <= 1) {
            return ['success' => false, 'message' => 'Minimal harus ada satu admin.'];
        }

        // Cek apakah email atau no_telp sudah dipakai oleh user lain
        $cek = $this->conn->prepare("SELECT id_user FROM users WHERE (email = ? OR no_telp = ?) AND id_user != ? LIMIT 1");
        $cek->execute([$email, $no_telp, $id_user]);
        if ($cek->fetch()) {
            return ['success' => false, 'message' => 'Email atau nomor telepon sudah terdaftar.'];
        }

        // Update dengan atau tanpa password baru
        if ($password !== null && $password !== '') {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET nama = ?, email = ?, no_telp = ?, id_role = ?, password = ? WHERE id_user = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$nama, $email, $no_telp, $id_role, $password_hash, $id_user]);
        } else {
            $sql = "UPDATE users SET nama = ?, email = ?, no_telp = ?, id_role = ? WHERE id_user = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$nama, $email, $no_telp, $id_role, $id_user]);
        }

        return ['success' => true, 'message' => 'Data user berhasil diperbarui.'];
    }

    /**
     * Nonaktifkan user oleh admin (soft delete ke status Inactive 'SU002').
     */
    public function nonaktifkan($id_user, $id_user_login)
    {
        $user = $this->getById($id_user);
        if (!$user) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        if ($id_user === $id_user_login) {
            return ['success' => false, 'message' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.'];
        }

        // Master status_user: 'SU002' = Inactive
        if ($user['id_status_user'] === 'SU002') {
            return ['success' => false, 'message' => 'User sudah berstatus Inactive.'];
        }

        if ($user['role'] === 'admin' && $this->countAdmin() <= 1) {
            return ['success' => false, 'message' => 'Minimal harus ada satu admin aktif.'];
        }

        // Ubah status user menjadi Inactive ('SU002') agar riwayat booking tetap tersimpan
        $stmt = $this->conn->prepare("UPDATE users SET id_status_user = 'SU002' WHERE id_user = ?");
        $stmt->execute([$id_user]);

        return ['success' => true, 'message' => 'User berhasil dinonaktifkan. Riwayat datanya tetap tersimpan.'];
    }

    /**
     * Aktifkan kembali user yang berstatus Inactive ke Active ('SU001').
     */
    public function aktifkan($id_user)
    {
        $user = $this->getById($id_user);
        if (!$user) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        // Master status_user: 'SU001' = Active
        if ($user['id_status_user'] === 'SU001') {
            return ['success' => false, 'message' => 'User sudah berstatus Active.'];
        }

        $stmt = $this->conn->prepare("UPDATE users SET id_status_user = 'SU001' WHERE id_user = ?");
        $stmt->execute([$id_user]);

        return ['success' => true, 'message' => 'User berhasil diaktifkan kembali.'];
    }

    /**
     * Perbarui data diri (nama, email, no_telp) milik user yang sedang login tanpa mengubah role atau password.
     */
    public function updateProfil($id_user, $nama, $email, $no_telp)
    {
        $userLama = $this->getById($id_user);
        if (!$userLama) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        $nama = trim($nama);
        $email = trim(strtolower($email));
        $no_telp = preg_replace('/\D/', '', $no_telp);

        if ($nama === '' || $email === '' || $no_telp === '') {
            return ['success' => false, 'message' => 'Nama, email, dan nomor HP wajib diisi.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email tidak valid.'];
        }

        // Cek apakah email atau no_telp sudah dipakai oleh user lain
        $cek = $this->conn->prepare("SELECT id_user FROM users WHERE (email = ? OR no_telp = ?) AND id_user != ? LIMIT 1");
        $cek->execute([$email, $no_telp, $id_user]);
        if ($cek->fetch()) {
            return ['success' => false, 'message' => 'Email atau nomor telepon sudah terdaftar.'];
        }

        $sql = "UPDATE users SET nama = ?, email = ?, no_telp = ? WHERE id_user = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$nama, $email, $no_telp, $id_user]);

        return ['success' => true, 'message' => 'Profil berhasil diperbarui.'];
    }

    /**
     * Ganti password akun milik user yang sedang login dengan verifikasi password lama.
     */
    public function gantiPassword($id_user, $password_lama, $password_baru)
    {
        $stmt = $this->conn->prepare("SELECT password FROM users WHERE id_user = ? LIMIT 1");
        $stmt->execute([$id_user]);
        $hash = $stmt->fetchColumn();

        if (!$hash) {
            return ['success' => false, 'message' => 'User tidak ditemukan.'];
        }

        if (!password_verify($password_lama, $hash)) {
            return ['success' => false, 'message' => 'Password lama salah.'];
        }

        if (password_verify($password_baru, $hash)) {
            return ['success' => false, 'message' => 'Password baru tidak boleh sama dengan password lama.'];
        }

        $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
        $update = $this->conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $update->execute([$password_hash, $id_user]);

        return ['success' => true, 'message' => 'Password berhasil diganti.'];
    }
}
