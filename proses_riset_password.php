<?php
session_start();
require_once 'config/koneksi.php';
if ($_SESSION['role'] !== 'KPR' && $_SESSION['role'] !== 'Karutan') {
    die("Akses ditolak!");
}

$id = $_GET['id'];
$password_default = password_hash('123456', PASSWORD_DEFAULT);
$query = "UPDATE users SET 
          password = '$password_default', 
          is_first_login = 1 
          WHERE id = '$id'";

if (mysqli_query($conn, $query)) {
    echo "<script>alert('Password berhasil di-reset ke: 123456'); window.location='admin_manage';</script>";
} else {
    echo "Error: " . mysqli_error($conn);
}
?>