<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

// BUG FIX: Mengubah 'Selesai' menjadi 'Sah' agar sesuai dengan database
$sql = "SELECT * FROM penggeledahan WHERE status_sah = 'Sah' ORDER BY tanggal DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Rekap Penggeledahan - SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        
        /* Desain Header Eksekutif Konsisten */
        .page-header { 
            background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%); 
            color: white; 
            padding: 40px 0 60px 0; 
            border-radius: 0 0 30px 30px; 
            margin-bottom: -40px; 
        }

        /* Desain Tombol Kembali Eksekutif */
        .btn-back-exec {
            background-color: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        .btn-back-exec:hover {
            background-color: #ffffff;
            color: #0d47a1;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }
        
        .card-rekap { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        /* Tabel Minimalis */
        .table-custom thead th { 
            background-color: #ffffff; 
            color: #6c757d; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            border-bottom: 2px solid #e9ecef; 
            padding: 18px 15px; 
        }
        .table-custom tbody td { padding: 18px 15px; vertical-align: middle; border-bottom: 1px solid #f1f3f5; }
        .table-custom tbody tr { transition: 0.2s ease; }
        .table-custom tbody tr:hover { background-color: #f8f9fa; transform: scale(1.002); }
        
        .btn-detail { transition: all 0.2s; font-weight: 600; font-size: 0.8rem; border-radius: 8px;}
        .btn-detail:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2); }
    </style>
</head>
<body>

<div class="page-header shadow-sm no-print mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-search me-2 text-warning"></i> Arsip Penggeledahan</h3>
            <p class="mb-0 opacity-75 small">Rekapitulasi seluruh laporan hasil penggeledahan blok dan kamar hunian.</p>
        </div>
        <a href="dashboard_pimpinan" class="btn btn-back-exec btn-sm rounded-pill px-4 fw-bold shadow-sm">
            <i class="bi bi-arrow-left me-2"></i> Kembali ke Executive
        </a>
    </div>
</div>

<div class="container pb-5">
    <div class="card card-rekap">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Tanggal</th>
                            <th>Lokasi</th>
                            <th>Jenis Geledah</th>
                            <th>Petugas Pelaksana</th>
                            <th>Keterangan / Temuan</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()): 
                                
                                // Penyesuaian warna badge berdasarkan jenis penggeledahan
                                $jenis = strtolower($row['jenis_geledah']);
                                if (strpos($jenis, 'insidentil') !== false) {
                                    $badge_jenis = 'bg-danger bg-opacity-10 text-danger border border-danger-subtle';
                                } else {
                                    $badge_jenis = 'bg-primary bg-opacity-10 text-primary border border-primary-subtle';
                                }
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold text-muted"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold text-dark small"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= htmlspecialchars($row['lokasi_geledah']) ?></span>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $badge_jenis ?> px-3 py-2" style="font-weight: 600; letter-spacing: 0.5px;">
                                    <?= htmlspecialchars($row['jenis_geledah']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-light border rounded-circle d-flex justify-content-center align-items-center me-2 text-primary" style="width: 32px; height: 32px;">
                                        <i class="bi bi-person-badge-fill"></i>
                                    </div>
                                    <span class="small fw-semibold"><?= htmlspecialchars($row['nama_petugas']) ?></span>
                                </div>
                            </td>
                            <td>
                                <small class="text-muted d-inline-block text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($row['keterangan']) ?>">
                                    <?= htmlspecialchars($row['keterangan'] ?: '-') ?>
                                </small>
                            </td>
                            <td class="text-center pe-4">
                                <a href="detail_geledah?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm btn-detail px-3">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="d-inline-flex flex-column align-items-center">
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                        <i class="bi bi-search text-muted" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h5 class="fw-bold text-dark">Tidak Ada Data</h5>
                                    <p class="text-muted small mb-0">Belum ada laporan penggeledahan yang disahkan.</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>