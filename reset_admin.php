<?php
require_once 'config/koneksi.php';


$password_baru = '123456';


$password_enkripsi = password_hash($password_baru, PASSWORD_DEFAULT);


$sql = "UPDATE users SET password = '$password_enkripsi' WHERE username = 'admin'";

if ($conn->query($sql) === TRUE) {
    echo "<h3>Sukses!</h3>";
    echo "Password untuk akun <b>admin</b> berhasil direset.<br>";
    echo "Silakan coba login dengan data berikut:<br>";
    echo "Username: <b>admin</b><br>";
    echo "Password: <b>123456</b><br><br>";
    echo "<i>Penting: Hapus file reset_admin.php ini jika sudah berhasil login.</i>";
} else {
    echo "Error: " . $conn->error;
}
?>