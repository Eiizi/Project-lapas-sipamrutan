<?php
session_start();
require_once 'config/koneksi.php';
if (isset($_SESSION['id'])) {
    $user_id = $_SESSION['id'];
    $nama = $_SESSION['nama'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $conn->query("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address) 
                  VALUES ('$user_id', '$nama', 'Logout dari Sistem', '$ip')");
}

$_SESSION = array();
session_destroy();
header("Location: login");
exit();