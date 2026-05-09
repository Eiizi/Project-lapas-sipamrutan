<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['regu'])) {
    $user_regu = $_SESSION['regu'];
    $stmt = $conn->prepare("UPDATE draft_mutasi SET last_user = NULL, lock_until = NULL WHERE regu = ?");
    $stmt->bind_param("s", $user_regu);
    $stmt->execute();
}

header("Location: index"); 
exit();