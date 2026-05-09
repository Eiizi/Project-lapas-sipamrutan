<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

if ($_SESSION['role'] !== 'Komandan Jaga') {
    echo "<script>alert('Akses Ditolak!'); window.location='index';</script>";
    exit();
}

if (isset($_POST['submit_tolak'])) {
    $id_mutasi = $_POST['id_mutasi'];
    $alasan    = mysqli_real_escape_string($conn, $_POST['catatan']);
    $regu_komandan = $_SESSION['regu'];
    
    $nama_penolak = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'];
    $catatan_final = "REVISI: $alasan (Ditolak oleh: $nama_penolak)";
    $query = "UPDATE buku_mutasi SET 
                status_sah = 'Ditolak', 
                status_koma = 'Ditolak',
                status_kpr = 'Belum', 
                status_karutan = 'Belum', 
                catatan_tolak = ? 
              WHERE id = ? AND regu = ?"; 

    $stmt = $conn->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param("sis", $catatan_final, $id_mutasi, $regu_komandan);

        if ($stmt->execute()) {
            echo "<script>
                    alert('Laporan berhasil dikembalikan ke Anggota Regu $regu_komandan.');
                    window.location='daftar_verifikasi';
                  </script>";
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    }
} else {
    header("Location: daftar_verifikasi");
    exit();
}