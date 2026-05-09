<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

// Ambil Role User dan ubah ke huruf kecil untuk validasi Admin
$role_user = strtolower($_SESSION['role'] ?? '');

// SQL Asli Anda (ditambah p.id untuk link ke detail penggeledahan)
$sql = "SELECT p.id as id_geledah, p.tanggal, p.lokasi_geledah, p.nama_wbp, b.id as id_barang, b.nama_barang, b.jumlah, b.foto_barang, b.keterangan_barang 
        FROM barang_sitaan b 
        JOIN penggeledahan p ON b.penggeledahan_id = p.id 
        ORDER BY p.tanggal DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Galeri Sitaan - SIPAMRUTAN PLUS</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root { --primary-color: #0f172a; --accent-color: #ef4444; }
        body { background-color: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b; }

        /* Header Asli Anda yang Cantik */
        .gallery-header {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.9)), 
                        url('https://images.unsplash.com/photo-1555854817-5b2260d1bd64?q=80&w=2000');
            background-size: cover; background-position: center; padding: 80px 0 60px;
            border-bottom: 5px solid var(--accent-color); position: relative;
        }
        .back-link { transition: all 0.3s ease; color: rgba(255, 255, 255, 0.7) !important; font-weight: 500; }
        .back-link:hover { color: #fff !important; transform: translateX(-5px); }
        .stat-card { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(5px); padding: 15px 25px; border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.2); }

        /* Style Tabel Profesional */
        .card-table { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); overflow: hidden; background: white; }
        .table-custom thead th { background-color: #f1f5f9; color: #475569; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; padding: 18px 20px; border-bottom: none; }
        .table-custom tbody td { padding: 18px 20px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        .img-thumbnail-sitaan { width: 60px; height: 60px; object-fit: cover; border-radius: 12px; cursor: pointer; transition: 0.3s; border: 2px solid #f1f5f9; }
        .img-thumbnail-sitaan:hover { transform: scale(1.1); box-shadow: 0 5px 15px rgba(0,0,0,0.2); border-color: var(--accent-color); }
        
        /* Modal Customization */
        .modal-content { border-radius: 30px; border: none; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(15px); }
        .modal-img-full { width: 100%; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.2); }
    </style>
</head>
<body>

<header class="gallery-header shadow-sm">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-7 text-center text-md-start">
                <a href="index" class="back-link text-decoration-none small d-inline-flex align-items-center mb-3">
                    <i class="bi bi-arrow-left-circle-fill fs-5 me-2"></i> Dashboard Utama
                </a>
                <h1 class="fw-bold text-white mb-1">REGISTER<span class="text-danger">SITAAN</span></h1>
                <p class="text-white-50 mb-0">Arsip Digital & Detail Barang Bukti Sitaan Penggeledahan</p>
            </div>
            <div class="col-md-5 text-center text-md-end mt-4 mt-md-0">
                <div class="stat-card d-inline-block">
                    <span class="d-block small text-white-50 fw-semibold">TOTAL BARANG BUKTI</span>
                    <h2 class="fw-bold text-white mb-0"><?= $result ? $result->num_rows : 0 ?> <small class="fs-6">Items</small></h2>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="container mt-n4 pb-5" style="position: relative; z-index: 10;">
    <div class="card card-table">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="15%">Info Geledah</th>
                        <th width="25%">Barang Sitaan</th>
                        <th width="30%">Keterangan</th>
                        <th width="10%" class="text-center">Foto</th>
                        <th width="15%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): $no=1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-bold text-muted"><?= $no++ ?></td>
                        <td>
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-calendar-event text-danger me-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                            <div class="small text-muted"><i class="bi bi-geo-alt-fill text-primary me-1"></i> <?= htmlspecialchars($row['lokasi_geledah']) ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-danger fs-6 mb-1"><?= strtoupper(htmlspecialchars($row['nama_barang'])) ?></div>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill"><i class="bi bi-person-fill me-1"></i> Pemilik: <?= htmlspecialchars($row['nama_wbp']) ?></span>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill ms-1"><?= $row['jumlah'] ?> Unit</span>
                        </td>
                        <td>
                            <p class="small text-muted mb-0" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($row['keterangan_barang'] ?: 'Tidak ada keterangan tambahan.') ?>
                            </p>
                        </td>
                        <td class="text-center">
                            <?php 
                            $path = "uploads/" . $row['foto_barang'];
                            if(!empty($row['foto_barang']) && file_exists($path)): 
                            ?>
                                <img src="<?= $path ?>" class="img-thumbnail-sitaan" onclick="openLightbox('<?= $path ?>', '<?= htmlspecialchars($row['nama_barang']) ?>')">
                            <?php else: ?>
                                <div class="bg-light rounded p-2 text-muted small"><i class="bi bi-image"></i> No Img</div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2">
                                <a href="verifikasi_penggeledahan?id=<?= $row['id_geledah'] ?>" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold shadow-sm">
                                    <i class="bi bi-file-earmark-text me-1"></i> Laporan
                                </a>
                                
                                <!-- TOMBOL HAPUS HANYA UNTUK ADMIN -->
                                <?php if ($role_user === 'admin'): ?>
                                    <a href="hapus_laporan.php?id=<?= $row['id_barang'] ?>&type=sitaan" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold shadow-sm" onclick="return confirm('PERINGATAN!\n\nApakah Anda yakin ingin menghapus arsip barang sitaan ini?\nData tidak dapat dikembalikan.');" title="Hapus Barang Sitaan">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="bi bi-database-x display-4 text-muted opacity-25"></i>
                            <h5 class="text-muted mt-3 fw-bold">Data Sitaan Kosong</h5>
                            <p class="small">Belum ada barang bukti yang disita dari hasil penggeledahan.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark" id="modalTitle">Detail Bukti</h5>
                    <p class="small text-muted mb-0">Dokumentasi Digital SIPAMRUTAN</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <img src="" id="modalImg" class="modal-img-full shadow">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openLightbox(src, title) {
        document.getElementById('modalImg').src = src;
        document.getElementById('modalTitle').innerText = title;
        new bootstrap.Modal(document.getElementById('lightboxModal')).show();
    }
</script>
</body>
</html>