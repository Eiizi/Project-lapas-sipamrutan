<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['id'];
$regu_pimpinan = $_SESSION['regu'] ?? '';
if (!in_array($role, ['Komandan Jaga', 'KPR', 'Karutan','Admin'])) {
    echo "<script>alert('Akses ditolak!'); window.location='index';</script>";
    exit();
}

$where_clause = "";

if ($role == 'Komandan Jaga') {
    $where_clause = "WHERE status_koma = 'Belum' AND status_sah != 'Ditolak'";
} elseif ($role == 'KPR') {
    $where_clause = "WHERE status_koma = 'Terverifikasi' AND status_kpr = 'Belum' AND status_sah != 'Ditolak'";
} elseif ($role == 'Karutan') {
    $where_clause = "WHERE status_kpr = 'Terverifikasi' AND status_karutan = 'Belum' AND status_sah != 'Ditolak'";
}
$sql = "
    SELECT id, tanggal, 'Buku Mutasi' as tipe_laporan, petugas_nama as pelapor, regu, hari as perihal, 'verifikasi_laporan' as link_verif, status_koma, status_kpr, status_karutan 
    FROM buku_mutasi 
    $where_clause " . ($role == 'Komandan Jaga' ? " AND regu = '$regu_pimpinan'" : "") . "
    
    UNION ALL
    
    /* Perubahan di sini: Menggunakan 'tanggal' sebagai alias jika nama kolom asli berbeda */
    SELECT id, tanggal, 'Laporan Kejadian' as tipe_laporan, petugas_pelapor as pelapor, '-' as regu, judul_kejadian as perihal, 'verifikasi_kejadian' as link_verif, status_koma, status_kpr, status_karutan 
    FROM laporan_kejadian 
    $where_clause
    
    UNION ALL
    
    SELECT id, tanggal, 'Penggeledahan' as tipe_laporan, nama_petugas as pelapor, '-' as regu, lokasi_geledah as perihal, 'verifikasi_geledah' as link_verif, status_koma, status_kpr, status_karutan 
    FROM penggeledahan 
    $where_clause
    
    ORDER BY tanggal DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .card-verif { border: none; border-radius: 15px; transition: 0.3s; background: white; border-left: 5px solid #0d6efd; }
        .card-verif:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.08) !important; }
        .badge-tipe { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1px; padding: 5px 10px; border-radius: 50px; }
        .tipe-mutasi { background: #e7f1ff; color: #0d6efd; }
        .tipe-kejadian { background: #fff0f0; color: #dc3545; }
        .tipe-geledah { background: #fff9e6; color: #ffc107; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Pusat Verifikasi Laporan</h4>
            <p class="text-muted mb-0">Role: <strong><?= $role ?></strong></p>
        </div>
        <a href="index" class="btn btn-dark rounded-pill px-4">Dashboard</a>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
        <div class="row g-3">
            <?php while($row = $result->fetch_assoc()): 
                // Tentukan class badge berdasarkan tipe
                $class_tipe = "tipe-mutasi";
                if($row['tipe_laporan'] == 'Laporan Kejadian') $class_tipe = "tipe-kejadian";
                if($row['tipe_laporan'] == 'Penggeledahan') $class_tipe = "tipe-geledah";
            ?>
                <div class="col-12">
                    <div class="card card-verif shadow-sm">
                        <div class="card-body py-3">
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center border-end">
                                    <small class="text-muted d-block small">Tanggal</small>
                                    <span class="fw-bold"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></span>
                                </div>
                                
                                <div class="col-md-4 ps-4">
                                    <span class="badge badge-tipe <?= $class_tipe ?> mb-1"><?= $row['tipe_laporan'] ?></span>
                                    <h6 class="fw-bold mb-0"><?= $row['perihal'] ?></h6>
                                    <small class="text-muted">Oleh: <?= $row['pelapor'] ?> <?= $row['regu'] != '-' ? "(Regu ".$row['regu'].")" : "" ?></small>
                                </div>

                                <div class="col-md-3">
                                    <div class="d-flex flex-column gap-1" style="font-size: 0.8rem;">
                                        <span>Koma: <i class="bi <?= $row['status_koma'] == 'Terverifikasi' ? 'bi-check-circle-fill text-success' : 'bi-clock text-warning' ?>"></i></span>
                                        <span>KPR: <i class="bi <?= $row['status_kpr'] == 'Terverifikasi' ? 'bi-check-circle-fill text-success' : 'bi-clock text-warning' ?>"></i></span>
                                        <span>Karutan: <i class="bi <?= $row['status_karutan'] == 'Sah' ? 'bi-check-circle-fill text-success' : 'bi-clock text-warning' ?>"></i></span>
                                    </div>
                                </div>

                                <div class="col-md-3 text-end">
                                    <a href="<?= $row['link_verif'] ?>?id=<?= $row['id'] ?>" class="btn btn-primary rounded-pill btn-sm px-4">
                                        Periksa <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 bg-white rounded-4 shadow-sm border">
            <i class="bi bi-check-all text-success display-1"></i>
            <h5 class="mt-3 fw-bold">Tidak Ada Antrean</h5>
            <p class="text-muted">Semua laporan dari semua unit telah diverifikasi.</p>
        </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>