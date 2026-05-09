<?php
session_start();
require_once 'config/koneksi.php';

$hash = $_GET['v']; 

$sql = "SELECT * FROM buku_mutasi WHERE passphrase_verif = '$hash'";
$result = $conn->query($sql);
$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 text-center">
        <?php if($data): ?>
            <div class="card shadow border-0">
                <div class="card-body">
                    <i class="bi bi-patch-check-fill text-success" style="font-size: 4rem;"></i>
                    <h2 class="text-success">DOKUMEN ASLI</h2>
                    <hr>
                    <table class="table text-start">
                        <tr><th>Petugas</th><td>: <?= $data['petugas_nama'] ?></td></tr>
                        <tr><th>Tanggal</th><td>: <?= date('d/m/Y', strtotime($data['tanggal'])) ?></td></tr>
                        <tr><th>Status</th><td>: <span class="badge bg-success">Tersertifikasi Elektronik</span></td></tr>
                    </table>
                    <p class="text-muted small">Diverifikasi oleh Sistem SIPAMRUTAN PLUS Rutan Ambon</p>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <h4>DOKUMEN TIDAK VALID!</h4>
                <p>Data tidak ditemukan dalam sistem kami.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>