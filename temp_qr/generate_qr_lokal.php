<?php
// Sertakan library phpqrcode yang ada di folder proyek Anda
include "phpqrcode/qrlib.php";

function tampilkanQR($data, $filename) {
    // Tentukan folder penyimpanan (sesuai folder yang Anda punya)
    $path = "temp_qrcode/";
    
    // Buat folder jika belum ada
    if (!file_exists($path)) {
        mkdir($path, 0777, true);
    }
    
    $full_path = $path . $filename . ".png";
    
    // Hanya generate jika file gambar belum ada (untuk efisiensi)
    if (!file_exists($full_path)) {
        // Parameter: Data teks, Nama File, Level Koreksi (L), Ukuran Pixel (4)
        QRcode::png($data, $full_path, QR_ECLEVEL_L, 4);
    }
    
    return $full_path;
}
?>