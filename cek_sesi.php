<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id'])) {
    header("Location: login");
    exit();
}

require_once 'config/koneksi.php';
$user_id = $_SESSION['id'];
$current_session = session_id();
$q_session = $conn->query("SELECT last_session_id FROM users WHERE id = '$user_id'");
$data_s = $q_session->fetch_assoc();

if ($data_s['last_session_id'] !== $current_session) {
    session_destroy();
    header("Location: login.?pesan=session_expired");
    exit();
}
?>