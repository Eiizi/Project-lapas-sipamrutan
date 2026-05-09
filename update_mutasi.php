<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_laporan'])) {
    $id_laporan     = $_POST['id_laporan'];
    $isi_laporan    = $_POST['isi_laporan'];
    $regu_pengirim  = $_SESSION['regu'];
    $sql = "UPDATE buku_mutasi SET 
                isi_laporan = ?, 
                catatan_tolak = NULL, 
                status_koma = 'Belum', 
                status_pengesahan = 'Draft' 
            WHERE id = ? AND regu = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sis", $isi_laporan, $id_laporan, $regu_pengirim);

    if ($stmt->execute()) {
        echo "<script>
                alert('Laporan berhasil diperbaiki dan dikirim ulang ke Komandan Jaga.');
                window.location.href = 'index';
              </script>";
    } else {
        echo "Error: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();
}
?>