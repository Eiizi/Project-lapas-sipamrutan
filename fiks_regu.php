<?php
require_once 'config/koneksi.php';

// 1. Berikan Regu default untuk petugas lapangan yang masih kosong
$sql1 = "UPDATE users SET regu = 'Regu I' 
         WHERE regu IS NULL AND role IN ('Anggota Jaga', 'Komandan Jaga')";

// 2. Berikan tanda strip (-) untuk pimpinan/staf agar tidak tertulis "TIDAK TERDAFTAR"
$sql2 = "UPDATE users SET regu = '-' 
         WHERE regu IS NULL AND role IN ('KPR', 'Karutan', 'pimpinan', 'admin')";

if ($conn->query($sql1) && $conn->query($sql2)) {
    echo "Sukses! Data regu telah disinkronkan.";
} else {
    echo "Error: " . $conn->error;
}
?>