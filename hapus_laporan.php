<?php
session_start();
require_once 'config/koneksi.php';

// 1. CEK LOGIN
if (!isset($_SESSION['id'])) {
    echo "<script>alert('Akses Ditolak: Anda belum login!'); window.location.href='login';</script>";
    exit();
}

// 2. CEK ROLE (Case-insensitive)
$role_user = strtolower($_SESSION['role'] ?? '');
if ($role_user !== 'admin') {
    echo "<script>alert('Akses Ditolak: Hanya akun dengan level Admin yang diizinkan menghapus data!'); window.history.back();</script>";
    exit();
}

// 3. TANGKAP PARAMETER
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? trim($_GET['type']) : '';

if ($id > 0 && $type !== '') {
    $table = '';
    
    // 4. MAPPING TIPE KE TABEL DATABASE
    switch ($type) {
        case 'p2u':         $table = 'buku_mutasi'; break;
        case 'kontrol':     $table = 'piket_kontrol'; break;
        case 'bantuan':     $table = 'anggota_bantuan'; break;
        case 'kpr':         $table = 'piket_kpr'; break;
        case 'pos_atas':    $table = 'pos_atas'; break;
        case 'penghuni':    $table = 'penghuni_laporan'; break;
        case 'kunci':       $table = 'laporan_kunci'; break;
        case 'pos_dalam':   $table = 'pos_dalam'; break;
        case 'pos_wasrik':  $table = 'pos_wasrik'; break;
        case 'karupam':     $table = 'laporan_karupam'; break;
        
        // JALUR KHUSUS
        case 'kejadian':    $table = 'laporan_kejadian'; break;
        case 'sitaan':      $table = 'barang_sitaan'; break; 
    }

    if ($table !== '') {
        // 5. EKSEKUSI DELETE
        $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            
            // CEK APAKAH BENAR-BENAR ADA BARIS YANG TERHAPUS
            if ($stmt->affected_rows > 0) {
                
                // 6. LOGIKA REDIRECT PINTAR (GPS SISTEM)
                if ($type === 'kejadian') {
                    $redirect_url = 'rekap_kejadian'; // Pulang ke Kejadian
                } elseif ($type === 'sitaan') {
                    $redirect_url = 'galeri_sitaan';  // Pulang ke Galeri Sitaan
                } else {
                    $redirect_url = "rekap_laporan?type=$type"; // Pulang ke Rekap Biasa
                }
                
                echo "<script>
                    alert('SUKSES: Satu data berhasil dihapus secara permanen!'); 
                    window.location.href='$redirect_url';
                </script>";
                
            } else {
                echo "<script>alert('PERINGATAN: Data dengan ID tersebut sudah tidak ditemukan.'); window.history.back();</script>";
            }
            
        } else {
            echo "<script>alert('ERROR DB: Gagal menghapus data. (" . $conn->error . ")'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('ERROR SISTEM: Tipe laporan ($type) tidak terdaftar!'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('ERROR SISTEM: ID atau Tipe laporan tidak valid!'); window.history.back();</script>";
}
?>