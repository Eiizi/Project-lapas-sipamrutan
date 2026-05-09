<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
$role = $_SESSION['role'] ?? 'Petugas';
$nama_user = $_SESSION['nama'] ?? '';

// ==========================================
// 1. LOGIKA RBAC DIPERBARUI (Fungsi ala Admin)
// ==========================================
// Semua Pejabat bisa melihat seluruh laporan (seperti Admin) agar bisa memantau.
// Tapi staf biasa hanya melihat laporan buatan mereka sendiri.
$role_pejabat = ['Admin', 'Karutan', 'Ka. Rutan', 'KPR', 'Ka. KPR', 'Komandan Jaga', 'Kepala Regu Pengamanan'];

if (in_array($role, $role_pejabat)) {
    $role_filter = ""; // Filter kosong = Tampilkan SEMUA data
} else {
    $role_filter = " WHERE petugas_pelapor = '$nama_user'"; // Hanya milik sendiri
}

// Eksekusi Query
$sql = "SELECT * FROM laporan_kejadian $role_filter ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Rekap Laporan Kejadian - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        
        .page-header { background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%); color: white; padding: 40px 0 60px 0; border-radius: 0 0 30px 30px; margin-bottom: -40px; }
        .card-rekap { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white; }
        
        .table-custom thead th { background-color: #f8f9fa; color: #6c757d; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #e9ecef; padding: 18px 15px; }
        .table-custom tbody td { padding: 18px 15px; vertical-align: middle; border-bottom: 1px solid #f1f3f5; }
        .table-custom tbody tr { transition: 0.2s ease; }
        .table-custom tbody tr:hover { background-color: #f8f9fa; transform: scale(1.002); }
        
        /* Highlight khusus untuk dokumen yang butuh aksi user saat ini */
        .row-action-needed {
            background-color: rgba(255, 193, 7, 0.06) !important;
            border-left: 4px solid #ffc107 !important;
        }
        
        /* Animasi Tombol Verifikasi */
        @keyframes pulse-btn {
            0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
        }
        .btn-verify {
            animation: pulse-btn 2s infinite;
            font-weight: 700;
            letter-spacing: 0.5px;
            background-color: #ffc107;
            color: #000;
            border: none;
        }
        .btn-verify:hover { background-color: #ffca2c; transform: translateY(-2px); }

        .btn-detail { transition: all 0.2s; font-weight: 600; font-size: 0.8rem; border-radius: 8px;}
        .btn-detail:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2); }
        .btn-back-exec { background-color: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.4); backdrop-filter: blur(5px); transition: all 0.3s ease; }
        .btn-back-exec:hover { background-color: #ffffff; color: #0d47a1; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2); }
    </style>
</head>
<body>

<div class="page-header shadow-sm no-print">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-check me-2 text-warning"></i> Arsip Kejadian</h3>
            <p class="mb-0 opacity-75 small">Rekapitulasi seluruh laporan insiden.</p>
        </div>
        <a href="dashboard_pimpinan" class="btn btn-back-exec btn-sm rounded-pill px-4 fw-bold">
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
                            <th>Judul Insiden</th>
                            <th>Kategori</th>
                            <th>Pelapor</th>
                            <th>Disahkan Oleh</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        if($result->num_rows > 0):
                            while($row = $result->fetch_assoc()): 
                                
                                // LOGIKA WARNA BADGE KATEGORI
                                $kat = strtolower($row['kategori']);
                                if(strpos($kat, 'berat') !== false) {
                                    $badge_class = 'bg-danger bg-opacity-10 text-danger border border-danger-subtle';
                                } elseif(strpos($kat, 'sedang') !== false) {
                                    $badge_class = 'bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle';
                                } elseif(strpos($kat, 'ringan') !== false) {
                                    $badge_class = 'bg-success bg-opacity-10 text-success border border-success-subtle';
                                } else {
                                    $badge_class = 'bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle';
                                }

                                // ==========================================
                                // 2. SMART IDENTIFIER: Apakah ini giliran saya?
                                // ==========================================
                                $butuh_verifikasi_saya = false;
                                $st_koma = $row['status_koma'] ?? 'Belum';
                                $st_kpr = $row['status_kpr'] ?? 'Belum';
                                $st_karutan = $row['status_karutan'] ?? 'Belum';

                                if (in_array($role, ['Komandan Jaga', 'Kepala Regu Pengamanan']) && $st_koma == 'Belum') {
                                    $butuh_verifikasi_saya = true;
                                } else if (in_array($role, ['KPR', 'Ka. KPR']) && $st_koma == 'Terverifikasi' && $st_kpr == 'Belum') {
                                    $butuh_verifikasi_saya = true;
                                } else if (in_array($role, ['Karutan', 'Ka. Rutan']) && $st_kpr == 'Terverifikasi' && $st_karutan == 'Belum') {
                                    $butuh_verifikasi_saya = true;
                                }

                                // Tambahkan class CSS jika butuh verifikasi
                                $baris_class = $butuh_verifikasi_saya ? 'row-action-needed' : '';
                        ?>
                        <tr class="<?= $baris_class ?>">
                            <td class="ps-4 fw-bold text-muted"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold text-dark small"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($row['judul_kejadian']) ?></span>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $badge_class ?> px-3 py-2" style="font-weight: 600; letter-spacing: 0.5px;">
                                    <?= htmlspecialchars($row['kategori']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle d-flex justify-content-center align-items-center me-2 text-muted" style="width: 32px; height: 32px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <span class="small fw-semibold"><?= htmlspecialchars($row['petugas_pelapor']) ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($row['disahkan_oleh'])): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <div>
                                            <div class="text-success fw-bold small" style="line-height: 1.2;"><?= htmlspecialchars($row['disahkan_oleh']) ?></div>
                                            <small class="text-muted" style="font-size: 0.65rem;"><?= date('d/m/Y H:i', strtotime($row['tgl_sah'])) ?></small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-hourglass-split text-warning me-2"></i>
                                        <div>
                                            <div class="text-warning fw-bold small" style="line-height: 1.2;">Menunggu Verifikasi</div>
                                            <small class="text-muted" style="font-size: 0.65rem;">Dalam Antrean</small>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-flex justify-content-center align-items-center gap-2">
                                    <?php if($butuh_verifikasi_saya): ?>
                                        <!-- Jika giliran user ini, tampilkan tombol Verifikasi Berkedip -->
                                        <a href="detail_kejadian?id=<?= $row['id'] ?>" class="btn btn-verify btn-sm rounded-pill px-3 shadow-sm">
                                            <i class="bi bi-pen-fill me-1"></i> Verifikasi
                                        </a>
                                    <?php else: ?>
                                        <!-- Jika bukan gilirannya (sudah lewat atau belum sampai), tampilkan tombol Lihat biasa -->
                                        <a href="detail_kejadian?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm btn-detail rounded-pill px-3">
                                            <i class="bi bi-eye me-1"></i> Lihat
                                        </a>
                                    <?php endif; ?>

                                    <!-- TOMBOL HAPUS (HANYA MUNCUL JIKA ROLE = ADMIN) -->
                                    <?php if ($role === 'Admin'): ?>
                                        <a href="hapus_laporan.php?id=<?= $row['id'] ?>&type=kejadian" class="btn btn-danger btn-sm btn-detail rounded-pill px-3 shadow-sm" onclick="return confirm('PERINGATAN!\n\nApakah Anda yakin ingin menghapus laporan kejadian ini secara permanen?\nData yang dihapus tidak dapat dikembalikan.');" title="Hapus Laporan Kejadian">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-folder-x text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted fw-semibold">Belum ada laporan kejadian.</p>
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