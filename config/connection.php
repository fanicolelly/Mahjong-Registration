<?php
    // Memuat class koneksi dari root, satu subfolder (admin/), atau dua subfolder (admin/user/)
    $path1 = "class/dbConnection.php";
    $path2 = "../class/dbConnection.php";
    $path3 = "../../class/dbConnection.php";
    if(file_exists($path1)) { require_once($path1); }
    elseif(file_exists($path2)) { require_once($path2); }
    else { require_once($path3); }
    $db_mahjong = new dbConnection('mahjong');
?>
