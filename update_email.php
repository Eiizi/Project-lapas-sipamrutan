<?php
session_start();
require_once 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    
    if (!isset($_SESSION['id'])) {
        echo "error_session";
        exit();
    }

    $uid = $_SESSION['id'];
    $email_baru = mysqli_real_escape_string($conn, $_POST['email']);

    if (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
        echo "invalid_email";
        exit();
    }
    $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
    $stmt->bind_param("si", $email_baru, $uid);

    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error_db";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "invalid_request";
}
?>