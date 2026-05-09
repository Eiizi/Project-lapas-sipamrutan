<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json');

if (isset($_POST['names']) && is_array($_POST['names'])) {
    $names = $_POST['names'];
    $data = [];
    foreach ($names as $name) {
        $name_clean = mysqli_real_escape_string($conn, $name);
        $query = $conn->query("SELECT nama_lengkap, nip, jabatan FROM users WHERE nama_lengkap = '$name_clean' LIMIT 1");
        
        if ($row = $query->fetch_assoc()) {
            $data[] = [
                'nama_lengkap' => $row['nama_lengkap'],
                'nip'          => $row['nip'],
                'jabatan'      => $row['jabatan']
            ];
        }
    }

    echo json_encode($data);
} else {
    echo json_encode([]);
}