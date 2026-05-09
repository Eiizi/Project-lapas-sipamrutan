<?php
error_reporting(0); 
session_start();
require_once 'config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'pesan' => 'Sesi Berakhir, Silakan Login Ulang']);
    exit;
}

$user_id = $_SESSION['id'];
$jenis_laporan = $_POST['jenis_laporan'] ?? 'mutasi_p2u';

// Bersihkan data yang bukan inputan form
unset($_POST['jenis_laporan']);
unset($_POST['regu_sync']);

// Bungkus semua form menjadi JSON
$data_json = json_encode($_POST);

// Masukkan ke Database
$query = "INSERT INTO draft_laporan (user_id, jenis_laporan, data_json) 
          VALUES (?, ?, ?) 
          ON DUPLICATE KEY UPDATE data_json = VALUES(data_json), last_updated = CURRENT_TIMESTAMP";

$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode(['status' => 'error', 'pesan' => 'Tabel draft_laporan belum ada!']);
    exit;
}

$stmt->bind_param("iss", $user_id, $jenis_laporan, $data_json);

if ($stmt->execute()) {
    echo json_encode(['status' => 'sukses', 'pesan' => 'Berhasil disimpan']);
} else {
    echo json_encode(['status' => 'error', 'pesan' => 'Error MySQL: ' . $stmt->error]);
}
?>