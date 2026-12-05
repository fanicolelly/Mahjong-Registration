<?php
    // SKRIP SEMENTARA: cetak query INSERT admin. HAPUS setelah dipakai, JANGAN di-commit.
    $id_user  = 'U001';
    $nama     = 'Admin';
    $email    = 'admin1@mahjonghouse.id';   // huruf kecil semua
    $no_telp  = '081200000001';            // angka saja, diawali 08
    $password = 'admin1234';       // ganti dengan passwordmu sendiri


    $hash = password_hash($password, PASSWORD_DEFAULT);


    echo '<pre>';
    echo "INSERT INTO users (id_user, nama, email, no_telp, password, id_role)\n";
    echo "VALUES ('$id_user', '$nama', '$email', '$no_telp', '$hash', 'R001');";
    echo '</pre>';
?>