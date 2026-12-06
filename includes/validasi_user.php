<?php
    // Fungsi validasi password baru dan konfirmasi password
    function validasi_password($password, $konfirmasi) {
        $min_password = 8;
        $max_password = 72;

        $field_errors = [];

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

        return $field_errors;
    }

    // Fungsi validasi input form tambah/edit user
    function validasi_user($nama, $email, $no_hp, $password, $konfirmasi, $password_wajib) {
        $min_hp_digit = 10;
        $max_hp_digit = 13;

        $field_errors = [];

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

        // Validasi password (jika wajib atau jika diisi saat edit)
        if($password_wajib || $password !== '') {
            $password_errors = validasi_password($password, $konfirmasi);
            foreach($password_errors as $key => $msgs) {
                $field_errors[$key] = $msgs;
            }
        }

        return $field_errors;
    }
?>