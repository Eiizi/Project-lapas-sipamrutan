<?php
session_start();
require_once 'config/koneksi.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['regu_sync'])) {
    $regu = $_POST['regu_sync'];
    $nama_user = $_SESSION['nama'] ?? 'Unknown';
    $data_to_save = $_POST;
    unset($data_to_save['passphrase']); 
    unset($data_to_save['password_verifikasi_final']);
    unset($data_to_save['regu_sync']);
    $json_data = json_encode($data_to_save);
    
    if ($json_data === false) {
        http_response_code(500);
        echo "Error: JSON Encoding failed";
        exit();
    }

    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $sql = "INSERT INTO draft_mutasi (regu, last_user, lock_until, data_json) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            last_user = VALUES(last_user), 
            lock_until = VALUES(lock_until), 
            data_json = VALUES(data_json),
            updated_at = CURRENT_TIMESTAMP";

    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ssss", $regu, $nama_user, $lock_expiry, $json_data);
        
        if($stmt->execute()) {
            echo "Success";
        } else {
            http_response_code(500);
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        http_response_code(500);
        echo "Error: Prepare statement failed";
    }
} else {
    http_response_code(403);
    echo "Forbidden: Invalid Request";
}
?>