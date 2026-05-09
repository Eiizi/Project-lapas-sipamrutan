<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

if (isset($_POST['btn_sah'])) {
    $id = $_POST['id_laporan'];
    $password = $_POST['password_verif'];
    $user_id = $_SESSION['id'];
    $role = $_SESSION['role'];
    $nama_pejabat = $_SESSION['nama'];
    $sql_user = "SELECT password FROM users WHERE id = '$user_id'";
    $user = $conn->query($sql_user)->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        
        $column = "";
        if ($role == 'Komandan Jaga') {
            $column = "status_koma = 'Terverifikasi'";
        } elseif ($role == 'KPR') {
            $column = "status_kpr = 'Terverifikasi'";
        } elseif ($role == 'Karutan' || strtolower($role) == 'admin') {
            
            $column = "status_koma = 'Terverifikasi', status_kpr = 'Terverifikasi', status_karutan = 'Sah', status_sah = 'Sah', disahkan_oleh = '$nama_pejabat', tgl_sah = NOW()";
        }
        if (empty($column)) {
            echo "<script>alert('Role Anda tidak memiliki wewenang untuk mengesahkan!'); window.history.back();</script>";
            exit();
        }

        $query_update = "UPDATE laporan_kejadian SET $column WHERE id = '$id'";
        
        if ($conn->query($query_update)) {
            echo "<script>alert('Laporan Kejadian Berhasil Disahkan!'); window.location='daftar_verifikasi';</script>";
        } else {
            echo "<script>alert('Gagal update: " . $conn->error . "'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Password Salah!'); window.history.back();</script>";
    }
}