<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-t');
$query = "SELECT m.*, u.nama_lengkap as pengesah 
          FROM buku_mutasi m 
          LEFT JOIN users u ON m.disahkan_oleh = u.id 
          WHERE m.status_sah = 'Sah' 
          AND m.tanggal BETWEEN '$tgl_mulai' AND '$tgl_selesai'
          ORDER BY m.tanggal DESC, m.tgl_sah DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --primary: #0d47a1; --accent: #ffc107; }
        body { background: #f4f7fa; font-family: 'Inter', sans-serif; }
        .card-archive { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .btn-pdf { background: #e74c3c; color: white; border-radius: 8px; transition: 0.3s; }
        .btn-pdf:hover { background: #c0392b; color: white; transform: scale(1.05); }
        .badge-verified { background: rgba(25, 135, 84, 0.1); color: #198754; border: 1px solid #198754; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark"><i class="bi bi-file-earmark-check-fill text-primary me-2"></i>Arsip Mutasi Terverifikasi</h3>
            <p class="text-muted small">Daftar laporan mutasi yang telah disahkan secara digital oleh Kepala Rutan/Pejabat Berwenang.</p>
        </div>
        <a href="index" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Kembali ke Dashboard</a>
    </div>

    <div class="card card-archive p-3 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Dari Tanggal</label>
                <input type="date" name="tgl_mulai" class="form-control" value="<?= $tgl_mulai ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Sampai Tanggal</label>
                <input type="date" name="tgl_selesai" class="form-control" value="<?= $tgl_selesai ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="bi bi-filter me-2"></i>TAMPILKAN DATA</button>
            </div>
        </form>
    </div>

    <div class="card card-archive overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">TANGGAL MUTASI</th>
                        <th>REGU JAGA</th>
                        <th>DISAHKAN PADA</th>
                        <th>PENGESAH</th>
                        <th class="text-center">DOKUMEN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark"><?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                            </td>
                            <td><span class="badge bg-secondary rounded-pill"><?= $row['petugas_nama'] ?? 'Umum' ?></span></td>
                            <td><small class="text-muted"><?= ($row['tgl_sah']) ? date('d/m/Y H:i', strtotime($row['tgl_sah'])) : '-' ?> WIT</small></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-patch-check-fill text-success me-2"></i>
                                    <span class="small fw-bold"><?= $row['pengesah'] ?></span>
                                </div>
                            </td>
                            <td class="text-center py-3">
                                <a href="cetak_mutasi?id=<?= $row['id'] ?>" target="_blank" class="btn btn-pdf btn-sm fw-bold px-3">
                                    <i class="bi bi-file-pdf-fill me-1"></i> PDF
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x fs-1 d-block mb-3"></i>
                                Belum ada laporan mutasi yang disahkan pada periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>