<?php
    // Memuat class koneksi
    if(file_exists("class/dbConnection.php")) {
        require_once("class/dbConnection.php");
    } else {
        require_once("../class/dbConnection.php");
    }
    $db_mahjong = new dbConnection('mahjong');
?>
