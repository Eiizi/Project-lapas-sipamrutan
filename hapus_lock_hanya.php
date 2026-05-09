<?php
session_start();
require_once 'config/koneksi.php';

$regu = $_SESSION['regu'];
$conn->query("UPDATE draft_mutasi SET last_user = NULL, lock_until = NULL WHERE regu = '$regu'");

header("Location: index");
exit();