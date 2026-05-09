<?php
include 'cek_sesi.php';
if(isset($_POST['email'])){
    $em = $_POST['email'];
    $uid = $_SESSION['user_id'];
    if($conn->query("UPDATE users SET email = '$em' WHERE id = $uid")) echo "success";
}
?>