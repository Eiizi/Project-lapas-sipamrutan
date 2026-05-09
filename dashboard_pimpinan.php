<?php
session_start();
require_once 'config/koneksi.php';

// Verifikasi Role (Ditambahkan variasi role agar tidak terkunci)
$valid_roles = ['admin', 'komandan jaga', 'kepala regu pengamanan', 'kpr', 'ka. kpr', 'kepala kpr', 'karutan', 'ka. rutan', 'kepala rutan'];
if (!isset($_SESSION['role']) || !in_array(strtolower($_SESSION['role']), $valid_roles)) {
    echo "<script>alert('Akses Ditolak! Hanya untuk Pimpinan dan Komandan.'); window.location='index';</script>";
    exit();
}

$role = $_SESSION['role'];
$nama_user = $_SESSION['nama'] ?? 'User';
$regu_pimpinan = $_SESSION['regu'] ?? '';

// ==========================================
// LOGIKA CERDAS: NOTIFIKASI BERJENJANG (ESTAFET)
// ==========================================
$notif_items = [];
$total_pending_verif = 0;

function cekPending($conn, $query) {
    $res = $conn->query($query);
    return $res ? ($res->fetch_assoc()['total'] ?? 0) : 0;
}

$role_komandan = ['Komandan Jaga', 'Kepala Regu Pengamanan'];
$role_kpr = ['KPR', 'Ka. KPR', 'Kepala KPR'];
$role_karutan = ['Karutan', 'Ka. Rutan', 'Kepala Rutan', 'Admin']; // Admin digabung ke akses tertinggi

// 1. TAHAP KOMANDAN REGU (MENGETAHUI SETELAH DITERIMA)
if (in_array($role, $role_komandan)) {
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi WHERE status_koma = 'Belum' AND petugas_nama != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mutasi P2U', 'jml' => $c, 'link' => 'rekap_laporan?type=p2u', 'icon' => 'bi-person-vcard']; $total_pending_verif += $c; }
    
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_atas WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Atas', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_atas', 'icon' => 'bi-binoculars']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_dalam WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Dalam', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_dalam', 'icon' => 'bi-shield-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_wasrik WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Wasrik', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_wasrik', 'icon' => 'bi-shield-check']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND nama_karupam != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Penerimaan Karupam', 'jml' => $c, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM anggota_bantuan WHERE status_koma = 'Belum' AND petugas_entry != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Bantuan', 'jml' => $c, 'link' => 'rekap_laporan?type=bantuan', 'icon' => 'bi-people']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_koma = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Verifikasi Insiden', 'jml' => $c, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_koma = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Verifikasi Geledah', 'jml' => $c, 'link' => 'rekap_penggeledahan', 'icon' => 'bi-search']; $total_pending_verif += $c; }
}

// 2. TAHAP KA. KPR (SETELAH KOMANDAN SELESAI)
elseif (in_array($role, $role_kpr)) {
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mutasi P2U', 'jml' => $c, 'link' => 'rekap_laporan?type=p2u', 'icon' => 'bi-person-vcard']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM piket_kontrol WHERE status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Piket Kontrol', 'jml' => $c, 'link' => 'rekap_laporan?type=kontrol', 'icon' => 'bi-building-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM anggota_bantuan WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Anggota Bantuan', 'jml' => $c, 'link' => 'rekap_laporan?type=bantuan', 'icon' => 'bi-people']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM piket_kpr WHERE status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Staf KPR', 'jml' => $c, 'link' => 'rekap_laporan?type=kpr', 'icon' => 'bi-journal-check']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_atas WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pos Atas', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_atas', 'icon' => 'bi-binoculars']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penghuni_laporan WHERE status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Warga Binaan', 'jml' => $c, 'link' => 'rekap_laporan?type=penghuni', 'icon' => 'bi-bar-chart-steps']; $total_pending_verif += $c; }
    
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kunci WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Serah Terima Kunci', 'jml' => $c, 'link' => 'rekap_laporan?type=kunci', 'icon' => 'bi-key-fill']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_dalam WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pos Dalam', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_dalam', 'icon' => 'bi-shield-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_wasrik WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pos Wasrik', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_wasrik', 'icon' => 'bi-shield-check']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Lap. Karupam', 'jml' => $c, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pemeriksaan Insiden', 'jml' => $c, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pemeriksaan Geledah', 'jml' => $c, 'link' => 'galeri_sitaan', 'icon' => 'bi-search']; $total_pending_verif += $c; }
}

// 3. TAHAP KARUTAN (SETELAH KPR SELESAI)
elseif (in_array($role, $role_karutan)) {
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mutasi P2U', 'jml' => $c, 'link' => 'rekap_laporan?type=p2u', 'icon' => 'bi-person-vcard']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM piket_kontrol WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Piket Kontrol', 'jml' => $c, 'link' => 'rekap_laporan?type=kontrol', 'icon' => 'bi-building-lock']; $total_pending_verif += $c; }

    $c_krpm_krt = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c_krpm_krt > 0) { $notif_items[] = ['nama' => 'Pengesahan Karupam', 'jml' => $c_krpm_krt, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c_krpm_krt; }

    $c_kejadian_krt = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c_kejadian_krt > 0) { $notif_items[] = ['nama' => 'Pengesahan Insiden', 'jml' => $c_kejadian_krt, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c_kejadian_krt; }

    $c_geledah_krt = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c_geledah_krt > 0) { $notif_items[] = ['nama' => 'Pengesahan Geledah', 'jml' => $c_geledah_krt, 'link' => 'galeri_sitaan', 'icon' => 'bi-search']; $total_pending_verif += $c_geledah_krt; }

    $c_kunci_krt = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kunci WHERE status_kpr IN ('Terverifikasi', 'Sah') AND status_karutan = 'Belum'");
    if($c_kunci_krt > 0) { $notif_items[] = ['nama' => 'Serah Terima Kunci', 'jml' => $c_kunci_krt, 'link' => 'rekap_laporan?type=kunci', 'icon' => 'bi-key-fill']; $total_pending_verif += $c_kunci_krt; }
}

$q_kejadian_pending = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_sah = 'Belum'");
$q_geledah_pending  = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_sah = 'Belum'");

$total_notif = $total_pending_verif + $q_kejadian_pending + $q_geledah_pending;

// Data Grafik Tahunan
$tahun_ini = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$grafik_kejadian = [];
for ($m = 1; $m <= 12; $m++) {
    $res = $conn->query("SELECT COUNT(*) as total FROM laporan_kejadian WHERE MONTH(tanggal) = $m AND YEAR(tanggal) = $tahun_ini")->fetch_assoc();
    $grafik_kejadian[] = (int)$res['total'];
}

// ==========================================
// PENGHITUNGAN STATISTIK (ALL-TIME MATCH INDEX.PHP)
// ==========================================
$total_kejadian = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian");
$total_mutasi   = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi");
$total_geledah  = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAM EXECUTIVE - Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --executive-blue: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%);
            --accent-gold: #f59e0b;
            --bg-soft: #f4f7f6;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        body { background-color: var(--bg-soft); font-family: 'Plus Jakarta Sans', sans-serif; color: #334155; }
        .navbar-executive { background: var(--executive-blue) !important; border-bottom: 4px solid var(--accent-gold); padding: 0.8rem 0; }
        .card-stat { border: none; border-radius: 20px; background: white; transition: transform 0.2s ease, box-shadow 0.2s ease; box-shadow: var(--card-shadow); }
        .card-stat:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
        .icon-shape { width: 55px; height: 55px; border-radius: 16px; display: flex; align-items: center; justify-content: center; }
        .btn-quick { border: 1px solid #e2e8f0; background: white; color: #475569; padding: 12px; border-radius: 12px; font-weight: 700; font-size: 0.8rem; transition: 0.2s; text-decoration: none; display: flex; flex-direction: column; align-items: center; gap: 5px; }
        .btn-quick i { font-size: 1.5rem; }
        .btn-quick:hover { background: #f8fafc; border-color: #cbd5e1; color: #0d47a1; transform: translateY(-2px); }
        .bell-active { animation: pulse-red 2s infinite; color: var(--accent-gold) !important; }
        @keyframes pulse-red { 0% { transform: scale(1); } 50% { transform: scale(1.1); } 100% { transform: scale(1); } }
        .inventory-item { border-radius: 12px; background: #fff; border: 1px solid #f1f5f9; padding: 12px; margin-bottom: 10px; display: flex; align-items: center; gap: 12px; transition: 0.2s; }
        .inventory-item:hover { border-color: #e2e8f0; background: #f8fafc; }
        
        /* CSS Untuk Notif Banner Executive */
        .exec-notif-card { background: white; border-radius: 16px; padding: 15px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; transition: 0.2s; text-decoration: none; }
        .exec-notif-card:hover { border-color: #0d47a1; box-shadow: 0 5px 15px rgba(13,71,161,0.1); transform: translateY(-2px); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-executive sticky-top shadow-sm mb-4">
    <div class="container">
        <a href="index" class="btn btn-outline-light btn-sm rounded-circle me-3" title="Ke Beranda Utama"><i class="bi bi-house-door-fill"></i></a>
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-fill-check text-warning me-1"></i> <span class="text-warning">SIPAM</span> EXECUTIVE</a>

        <div class="ms-auto d-flex align-items-center gap-3">
            <div class="dropdown">
                <a class="position-relative text-decoration-none" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-bell-fill fs-4 <?= ($total_notif > 0) ? 'bell-active' : 'text-white-50'; ?>"></i>
                    <?php if($total_notif > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-circle bg-danger border border-light" style="padding: 0.35em;"><span class="visually-hidden">notif</span></span>
                    <?php endif; ?>
                </a>
                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-3 mt-3" style="width: 320px; max-height: 400px; overflow-y: auto;">
                    <h6 class="dropdown-header px-0 fw-bold text-dark text-uppercase">ANTREAN VALIDASI</h6>
                    <div class="d-grid gap-2 mt-2">
                        <?php if($total_notif == 0): ?>
                            <div class="text-center text-muted small py-3">Semua laporan telah disahkan.</div>
                        <?php else: ?>
                            <?php foreach($notif_items as $item): ?>
                                <a href="<?= $item['link'] ?>" class="btn btn-light btn-sm d-flex justify-content-between text-start align-items-center rounded-3 border">
                                    <span class="fw-semibold text-dark"><i class="bi <?= $item['icon'] ?> me-2 text-primary"></i><?= $item['nama'] ?></span>
                                    <span class="badge bg-primary rounded-pill"><?= $item['jml'] ?></span>
                                </a>
                            <?php endforeach; ?>

                            <?php if($q_kejadian_pending > 0): ?>
                                <a href="rekap_kejadian" class="btn btn-light btn-sm d-flex justify-content-between text-start align-items-center rounded-3 border">
                                    <span class="fw-semibold text-dark"><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Kejadian Umum</span>
                                    <span class="badge bg-danger rounded-pill"><?= $q_kejadian_pending ?></span>
                                </a>
                            <?php endif; ?>

                            <?php if($q_geledah_pending > 0): ?>
                                <a href="galeri_sitaan" class="btn btn-light btn-sm d-flex justify-content-between text-start align-items-center rounded-3 border">
                                    <span class="fw-semibold text-dark"><i class="bi bi-search me-2 text-warning"></i>Geledah / Sitaan</span>
                                    <span class="badge bg-warning text-dark rounded-pill"><?= $q_geledah_pending ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="dropdown">
                <a class="d-flex align-items-center text-decoration-none dropdown-toggle" href="#" data-bs-toggle="dropdown" style="color: white;">
                    <div class="text-white text-end me-2 d-none d-md-block">
                        <div class="small fw-bold lh-1"><?= $nama_user ?></div>
                        <small class="text-warning opacity-75" style="font-size: 10px;"><?= strtoupper($role) ?></small>
                    </div>
                    <div class="bg-warning rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px;"><i class="bi bi-person-fill text-dark fs-5"></i></div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 rounded-4" style="width: 280px; max-height: 400px; overflow-y: auto;">
                    <li class="dropdown-header fw-bold border-bottom py-3 text-uppercase">Antrean Validasi</li>
                    
                    <?php if($total_notif == 0): ?>
                        <li class="p-4 text-center text-muted small">Semua antrean bersih</li>
                    <?php else: ?>
                        <?php foreach($notif_items as $item): ?>
                            <li><a class="dropdown-item py-2" href="<?= $item['link'] ?>"><i class="bi <?= $item['icon'] ?> me-2 text-primary"></i> <?= $item['nama'] ?> <span class="badge bg-primary float-end"><?= $item['jml'] ?></span></a></li>
                        <?php endforeach; ?>
                        <?php if($q_kejadian_pending > 0): ?>
                            <li><a class="dropdown-item py-2" href="rekap_kejadian"><i class="bi bi-exclamation-triangle me-2 text-danger"></i> Kejadian Umum <span class="badge bg-danger float-end"><?= $q_kejadian_pending ?></span></a></li>
                        <?php endif; ?>
                        <?php if($q_geledah_pending > 0): ?>
                            <li><a class="dropdown-item py-2" href="galeri_sitaan"><i class="bi bi-search me-2 text-warning"></i> Geledah / Sitaan <span class="badge bg-warning text-dark float-end"><?= $q_geledah_pending ?></span></a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container pb-5">
    
    <?php if ($total_pending_verif > 0): ?>
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="border-left: 5px solid var(--accent-gold) !important;">
        <div class="card-header bg-white border-bottom pb-2 pt-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-ui-checks me-2 text-primary"></i>Dokumen Menunggu Pengesahan</h6>
            <span class="badge bg-danger rounded-pill"><?= $total_pending_verif ?> Dokumen</span>
        </div>
        <div class="card-body bg-light p-3">
            <div class="row g-2">
                <?php foreach($notif_items as $item): ?>
                <div class="col-md-4 col-sm-6">
                    <a href="<?= $item['link'] ?>" class="exec-notif-card shadow-sm">
                        <div class="d-flex align-items-center">
                            <div class="bg-white border rounded-circle d-flex align-items-center justify-content-center me-3 text-primary" style="width: 40px; height: 40px;"><i class="bi <?= $item['icon'] ?> fs-5"></i></div>
                            <div><h6 class="fw-bold text-dark mb-0 fs-6"><?= $item['nama'] ?></h6><small class="text-muted" style="font-size: 0.7rem;">Butuh Validasi</small></div>
                        </div>
                        <span class="badge bg-primary rounded-pill px-3"><?= $item['jml'] ?></span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card card-stat p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-shape bg-success bg-opacity-10 text-success"><i class="bi bi-journal-check fs-3"></i></div>
                    <div><div class="small text-muted fw-bold text-uppercase">Total Mutasi</div><div class="h3 fw-bold mb-0 text-dark"><?= $total_mutasi ?> <span class="fs-6 fw-normal text-muted">Lap</span></div></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card card-stat p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-shape bg-danger bg-opacity-10 text-danger"><i class="bi bi-megaphone-fill fs-3"></i></div>
                    <div><div class="small text-muted fw-bold text-uppercase">Total Insiden</div><div class="h3 fw-bold mb-0 text-dark"><?= $total_kejadian ?> <span class="fs-6 fw-normal text-muted">Kasus</span></div></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card card-stat p-3 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-shape bg-warning bg-opacity-25 text-warning-emphasis"><i class="bi bi-search fs-3"></i></div>
                    <div><div class="small text-muted fw-bold text-uppercase">Total Sidak</div><div class="h3 fw-bold mb-0 text-dark"><?= $total_geledah ?> <span class="fs-6 fw-normal text-muted">Giat</span></div></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card card-stat p-3 h-100 border border-primary border-opacity-25" style="background-color: #f8fafc;">
                <div class="small text-primary fw-bold mb-2 text-center text-uppercase">Akses Arsip Cepat</div>
                <div class="d-flex gap-2 mb-2">
                    <a href="rekap_laporan" class="btn-quick flex-fill shadow-sm"><i class="bi bi-journal-text text-success"></i> Arsip</a>
                    <a href="rekap_kejadian" class="btn-quick flex-fill shadow-sm"><i class="bi bi-exclamation-octagon text-danger"></i> Kejadian</a>
                </div>
                <a href="admin_manage" class="btn btn-dark btn-sm w-100 fw-bold rounded-3 py-2 shadow-sm"><i class="bi bi-gear-fill me-2"></i> CONTROL PANEL</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Grafik Insiden Keamanan</h5>
                    
                    <div class="d-flex gap-2">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown">Tahun: <?= $tahun_ini ?></button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                                <?php 
                                $tahun_sekarang = date('Y');
                                for($y = $tahun_sekarang - 2; $y <= $tahun_sekarang + 2; $y++): 
                                ?>
                                <li><a class="dropdown-item fw-semibold <?= ($y == $tahun_ini) ? 'bg-primary text-white' : '' ?>" href="?tahun=<?= $y ?>"><?= $y ?></a></li>
                                <?php endfor; ?>
                            </ul>
                        </div>
                        
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-primary border rounded-pill px-3 fw-bold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-download me-1"></i> Export
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                                <li><a class="dropdown-item fw-semibold" href="#" onclick="exportChart('png')"><i class="bi bi-filetype-png me-2 text-primary"></i>Download sbg PNG</a></li>
                                <li><a class="dropdown-item fw-semibold" href="#" onclick="exportChart('jpg')"><i class="bi bi-filetype-jpg me-2 text-success"></i>Download sbg JPG</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div style="height: 350px; position: relative;" id="chartContainer">
                    <canvas id="chartKejadian" style="background-color: white;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h5 class="fw-bold mb-4 d-flex align-items-center text-dark"><i class="bi bi-tools me-2 text-danger"></i> Inventaris Rusak</h5>
                <div class="inventory-container">
                    <?php
                    $inv_rusak = $conn->query("SELECT mb.nama_barang FROM mutasi_inventaris mi 
                                               JOIN master_inventaris mb ON mi.barang_id = mb.id 
                                               WHERE mi.status = 'Rusak' GROUP BY mb.id LIMIT 5");
                    if($inv_rusak->num_rows > 0):
                        while($r = $inv_rusak->fetch_assoc()): ?>
                            <div class="inventory-item">
                                <div class="bg-danger bg-opacity-10 text-danger rounded-circle p-1 d-flex"><i class="bi bi-x-circle-fill"></i></div>
                                <span class="fw-semibold small text-dark"><?= $r['nama_barang'] ?></span>
                            </div>
                        <?php endwhile; ?>
                        <a href="inventaris_list" class="btn btn-light border w-100 btn-sm rounded-3 mt-3 fw-bold text-primary shadow-sm">Lihat Selengkapnya</a>
                    <?php else: ?>
                        <div class="text-center py-5 mt-4">
                            <div class="h1 text-success bg-success bg-opacity-10 rounded-circle d-inline-flex p-3 mb-3"><i class="bi bi-shield-check"></i></div>
                            <h6 class="fw-bold text-dark">Kondisi Aman</h6>
                            <p class="text-muted small px-3">Semua peralatan penjagaan dalam kondisi baik.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Mencegah background transparan saat di-export ke JPG
const pluginBackground = {
    id: 'customCanvasBackgroundColor',
    beforeDraw: (chart, args, options) => {
        const {ctx} = chart;
        ctx.save();
        ctx.globalCompositeOperation = 'destination-over';
        ctx.fillStyle = options.color || 'white';
        ctx.fillRect(0, 0, chart.width, chart.height);
        ctx.restore();
    }
};

const ctxK = document.getElementById('chartKejadian').getContext('2d');
const gradient = ctxK.createLinearGradient(0, 0, 0, 400);
gradient.addColorStop(0, 'rgba(13, 71, 161, 0.5)'); 
gradient.addColorStop(1, 'rgba(13, 71, 161, 0)');

const chartInstance = new Chart(ctxK, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        datasets: [{
            label: 'Total Insiden',
            data: <?= json_encode($grafik_kejadian) ?>,
            borderColor: '#0d47a1',
            backgroundColor: gradient,
            borderWidth: 4,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#ffffff',
            pointBorderColor: '#0d47a1',
            pointBorderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false },
            customCanvasBackgroundColor: { color: 'white' },
            tooltip: {
                backgroundColor: 'rgba(30, 41, 59, 0.9)',
                titleFont: { family: 'Plus Jakarta Sans', size: 13 },
                bodyFont: { family: 'Plus Jakarta Sans', size: 14, weight: 'bold' },
                padding: 12,
                cornerRadius: 8
            }
        },
        scales: {
            y: { beginAtZero: true, grid: { borderDash: [5, 5], color: '#e2e8f0' }, ticks: { stepSize: 1, color: '#64748b' } },
            x: { grid: { display: false }, ticks: { color: '#64748b' } }
        }
    },
    plugins: [pluginBackground]
});

// Script Export Gambar
function exportChart(type) {
    const link = document.createElement('a');
    link.download = 'Grafik_Insiden_Keamanan_<?= $tahun_ini ?>.' + type;
    
    // Konversi canvas menjadi Base64
    if(type === 'jpg') {
        link.href = chartInstance.canvas.toDataURL('image/jpeg', 1.0);
    } else {
        link.href = chartInstance.canvas.toDataURL('image/png');
    }
    
    link.click();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>