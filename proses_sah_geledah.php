<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

if (isset($_POST['btn_sah_geledah'])) {
    $id = $_POST['id_geledah'];
    $password = $_POST['password_verif'];
    $user_id = $_SESSION['id'];
    $role = $_SESSION['role'];
    $sql_user = "SELECT password FROM users WHERE id = '$user_id'";
    $user_data = $conn->query($sql_user)->fetch_assoc();

    if (password_verify($password, $user_data['password'])) {
     $update_query = "";
        $nama_pejabat = $_SESSION['nama']; 
        
        if ($role == 'Komandan Jaga') {
            $update_query = "UPDATE penggeledahan SET status_koma = 'Terverifikasi' WHERE id = '$id'";
        } elseif ($role == 'KPR') {
            $update_query = "UPDATE penggeledahan SET status_kpr = 'Terverifikasi' WHERE id = '$id'";
        } elseif ($role == 'Karutan' || strtolower($role) == 'admin') {
           
            $update_query = "UPDATE penggeledahan SET 
                             status_koma = 'Terverifikasi',
                             status_kpr = 'Terverifikasi',
                             status_karutan = 'Sah', 
                             status_sah = 'Sah', 
                             disahkan_oleh = '$nama_pejabat', 
                             tgl_sah = NOW() 
                             WHERE id = '$id'";
        }

        if (empty($update_query)) {
            echo "<script>alert('Role Anda tidak memiliki wewenang untuk mengesahkan!'); window.history.back();</script>";
            exit();
        }

        if ($conn->query($update_query)) {
            echo "<script>alert('Laporan Penggeledahan Berhasil Disahkan!'); window.location='daftar_verifikasi';</script>";
        } else {
            $error_asli = addslashes($conn->error);
            echo "<script>alert('Error Asli MySQL: $error_asli'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Password Salah! Otorisasi Ditolak.'); window.history.back();</script>";
    }
} else {
    header("Location: daftar_verifikasi");
}