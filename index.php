<?php
include 'cek_sesi.php'; 
require_once 'config/koneksi.php';
$id_revisi = 0;

// Passphrase default untuk admin 
$passphrase_enkripsi = password_hash('12345678', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET passphrase_verif = '$passphrase_enkripsi' WHERE username = 'admin'");

$uid = $_SESSION['id']; 
$role = $_SESSION['role'];
$nama_user = $_SESSION['nama']; 
$regu_user = $_SESSION['regu'] ?? ''; 

$stmt = $conn->prepare("SELECT email, passphrase_verif FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$has_passphrase = !empty($user_data['passphrase_verif']);

$id_laporan = $_GET['id'] ?? null;
$mode_edit = false;

if ($id_laporan) {
    $regu_user = $_SESSION['regu'];
    $stmt = $conn->prepare("SELECT * FROM buku_mutasi WHERE id = ? AND regu = ?");
    $stmt->bind_param("is", $id_laporan, $regu_user);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data_lama = $result->fetch_assoc();
        if (!empty($data_lama['catatan_tolak'])) {
            $mode_edit = true;
        } else {
            echo "<script>alert('Laporan ini sudah terverifikasi dan tidak bisa diedit.'); window.location='index';</script>";
            exit;
        }
    }
}

// ==========================================
// SISTEM NOTIFIKASI BERJENJANG (ESTAFET)
// ==========================================
$notif_items = [];
$total_pending_verif = 0;

function cekPending($conn, $query) {
    $res = $conn->query($query);
    return $res ? ($res->fetch_assoc()['total'] ?? 0) : 0;
}

$role_petugas = ['Anggota Jaga', 'Petugas', 'Petugas P2U', 'Satgas P2U', 'P2U'];
$role_komandan = ['Komandan Jaga', 'Kepala Regu Pengamanan'];
$role_kpr = ['KPR', 'Ka. KPR', 'Kepala KPR'];
$role_karutan = ['Karutan', 'Ka. Rutan', 'Kepala Rutan'];

// 1. TAHAP PERTAMA: PETUGAS BIASA (HANYA FOKUS PENERIMAAN)
if (in_array($role, $role_petugas)) {
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi WHERE status_koma = 'Belum' AND petugas_nama != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Penerimaan Mutasi P2U', 'jml' => $c, 'link' => 'rekap_laporan?type=p2u', 'icon' => 'bi-person-vcard']; $total_pending_verif += $c; }
    
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_atas WHERE status_penerima = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Serah Terima Pos Atas', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_atas', 'icon' => 'bi-binoculars']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_dalam WHERE status_penerima = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Serah Terima Pos Dalam', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_dalam', 'icon' => 'bi-shield-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_wasrik WHERE status_penerima = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Serah Terima Pos Wasrik', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_wasrik', 'icon' => 'bi-shield-check']; $total_pending_verif += $c; }
}

// 2. TAHAP KEDUA: KOMANDAN REGU (MENGETAHUI SETELAH DITERIMA)
elseif (in_array($role, $role_komandan)) {
    // FIX BUG: Mutasi P2U dihapus dari notifikasi Komandan, karena Komandan tidak ikut tanda tangan Mutasi P2U.
    
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_atas WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Atas', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_atas', 'icon' => 'bi-binoculars']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_dalam WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Dalam', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_dalam', 'icon' => 'bi-shield-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM pos_wasrik WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_koma = 'Belum' AND petugas_penyerah != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Pos Wasrik', 'jml' => $c, 'link' => 'rekap_laporan?type=pos_wasrik', 'icon' => 'bi-shield-check']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_penerima = 'Belum' AND nama_karupam != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Penerimaan Karupam', 'jml' => $c, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM anggota_bantuan WHERE status_koma = 'Belum' AND petugas_entry != '$nama_user'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Bantuan', 'jml' => $c, 'link' => 'rekap_laporan?type=bantuan', 'icon' => 'bi-people']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_koma = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Insiden', 'jml' => $c, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c; }

    // FIX BUG: Link 404 Geledah diubah menjadi galeri_sitaan
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_koma = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mengetahui Geledah', 'jml' => $c, 'link' => 'galeri_sitaan', 'icon' => 'bi-search']; $total_pending_verif += $c; }
}

// 3. TAHAP KETIGA: KA. KPR (SETELAH KOMANDAN SELESAI)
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

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_penerima IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Lap. Karupam', 'jml' => $c, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pemeriksaan Insiden', 'jml' => $c, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_koma IN ('Terverifikasi', 'Sah') AND status_kpr = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pemeriksaan Geledah', 'jml' => $c, 'link' => 'galeri_sitaan', 'icon' => 'bi-search']; $total_pending_verif += $c; }
}

// 4. TAHAP KEEMPAT: KARUTAN (SETELAH KPR SELESAI)
elseif (in_array($role, $role_karutan)) {
    
    $c = cekPending($conn, "SELECT COUNT(*) as total FROM buku_mutasi WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Mutasi P2U', 'jml' => $c, 'link' => 'rekap_laporan?type=p2u', 'icon' => 'bi-person-vcard']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM piket_kontrol WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Piket Kontrol', 'jml' => $c, 'link' => 'rekap_laporan?type=kontrol', 'icon' => 'bi-building-lock']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_karupam WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pengesahan Karupam', 'jml' => $c, 'link' => 'rekap_laporan?type=karupam', 'icon' => 'bi-star-badge']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kejadian WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pengesahan Insiden', 'jml' => $c, 'link' => 'rekap_kejadian', 'icon' => 'bi-exclamation-triangle-fill']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM penggeledahan WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Pengesahan Geledah', 'jml' => $c, 'link' => 'galeri_sitaan', 'icon' => 'bi-search']; $total_pending_verif += $c; }

    $c = cekPending($conn, "SELECT COUNT(*) as total FROM laporan_kunci WHERE status_karutan = 'Belum'");
    if($c > 0) { $notif_items[] = ['nama' => 'Serah Terima Kunci', 'jml' => $c, 'link' => 'rekap_laporan?type=kunci', 'icon' => 'bi-key-fill']; $total_pending_verif += $c; }
}

$q_tolak_res = $conn->query("SELECT COUNT(*) as jml FROM buku_mutasi WHERE regu = '$regu_user' AND catatan_tolak IS NOT NULL AND catatan_tolak != ''");
$jml_ditolak = $q_tolak_res->fetch_assoc()['jml'] ?? 0;

$total_notif = $total_pending_verif + (isset($jml_ditolak) ? $jml_ditolak : 0);

// ==========================================
// PENGHITUNGAN DATA STATISTIK DASHBOARD
// ==========================================
$total_kejadian = $conn->query("SELECT COUNT(*) as total FROM laporan_kejadian")->fetch_assoc()['total'] ?? 0;

$res_sitaan     = $conn->query("SELECT SUM(jumlah) as total FROM barang_sitaan")->fetch_assoc();
$total_sitaan   = $res_sitaan['total'] ?? 0;

$q_regu         = $conn->query("SELECT COUNT(DISTINCT regu) as total FROM users WHERE regu IS NOT NULL AND regu != '' AND regu != '-'");
$total_regu     = $q_regu->fetch_assoc()['total'] ?? 4; 

$q_personel     = $conn->query("SELECT COUNT(*) as total FROM users WHERE role IN ('Petugas', 'Anggota Jaga', 'Komandan Jaga', 'Kepala Regu Pengamanan', 'Petugas P2U', 'Satgas P2U')");
$total_petugas  = $q_personel->fetch_assoc()['total'] ?? 0;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        :root { --primary: #0d47a1; --accent: #ffc107; --bg-body: #f4f7f6; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar { background: var(--primary) !important; border-bottom: 3px solid var(--accent); }
        .hero-section { background: linear-gradient(135deg, #0d47a1 0%, #1a237e 100%); color: white; padding: 60px 0 120px 0; border-radius: 0 0 50px 50px; }
        .stat-box { background: white; border-radius: 18px; padding: 1.25rem; transition: all 0.3s ease; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-top: -60px; min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; height: 100%; }
        .stat-box:hover { transform: translateY(-8px); }
        .icon-shape { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .menu-card { border: none; border-radius: 22px; background: white; padding: 35px 20px; transition: 0.3s; box-shadow: 0 6px 18px rgba(0,0,0,0.04); text-decoration: none; color: #333; display: block; text-align: center; }
        .menu-card:hover { background: var(--primary); color: white !important; }
        .bell-ring { animation: ring 2s infinite; color: var(--accent) !important; }
        @keyframes ring { 0% { transform: rotate(0); } 10% { transform: rotate(15deg); } 20% { transform: rotate(-15deg); } 30% { transform: rotate(0); } }
        
        .task-card { background: white; border: 1px solid #e9ecef; border-radius: 16px; padding: 15px; transition: 0.2s; display: flex; align-items: center; justify-content: space-between; }
        .task-card:hover { border-color: var(--primary); box-shadow: 0 5px 15px rgba(13, 71, 161, 0.1); transform: translateY(-3px); }
        .task-icon { width: 45px; height: 45px; border-radius: 50%; background: #f0f4f8; color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-lock-fill me-2"></i> SIPAMRUTAN <span class="text-warning">PLUS</span></a>
        
        <div class="d-flex align-items-center">
            <div class="dropdown me-3">
                <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-bell-fill fs-4 <?= ($total_notif > 0) ? 'bell-ring' : 'text-white-50'; ?>"></i>
                    <?php if($total_notif > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                            <?= $total_notif ?>
                        </span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 rounded-4" style="width: 280px; max-height: 400px; overflow-y: auto;">
                    <li class="dropdown-header fw-bold border-bottom py-3 text-uppercase">Notifikasi <?= $role ?></li>
                    <?php if($total_notif == 0): ?>
                        <li class="p-4 text-center text-muted small">Semua laporan bersih</li>
                    <?php else: ?>
                        <?php if($jml_ditolak > 0): ?>
                            <li><a class="dropdown-item py-2 text-danger fw-bold" href="buku_mutasi?id=<?= $id_revisi ?>"><i class="bi bi-x-circle me-2"></i>Laporan Direvisi <span class="badge bg-danger float-end"><?= $jml_ditolak ?></span></a></li>
                        <?php endif; ?>
                        
                        <?php foreach($notif_items as $item): ?>
                            <li><a class="dropdown-item py-2" href="<?= $item['link'] ?>"><i class="bi <?= $item['icon'] ?> me-2 text-primary"></i> <?= $item['nama'] ?> <span class="badge bg-primary float-end"><?= $item['jml'] ?></span></a></li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="dropdown">
                <a class="nav-link d-flex align-items-center text-white dropdown-toggle" href="#" data-bs-toggle="dropdown">
                    <div class="text-end me-2 d-none d-md-block">
                        <strong class="d-block" style="font-size: 0.85rem;"><?= $_SESSION['nama'] ?></strong>
                        <small class="text-white-50 text-capitalize" style="font-size: 0.7rem;"><?= $role ?></small>
                    </div>
                    <div class="profile-img-container shadow-sm border border-2 border-white-50 rounded-circle overflow-hidden d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #e2e8f0;">
                        <?php 
                        $ada_foto = false;
                        if (!empty($_SESSION['foto'])) {
                            $path_lengkap = "img_profiles/" . $_SESSION['foto'];
                            if (file_exists($path_lengkap) && is_file($path_lengkap)) {
                                $ada_foto = true;
                                echo '<img src="' . $path_lengkap . '?v=' . time() . '" alt="Profil" class="w-100 h-100 object-fit-cover">';
                            }
                        }
                        if (!$ada_foto) echo '<i class="bi bi-person-fill text-secondary fs-3"></i>';
                        ?>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 animate__animated animate__fadeIn">
                    <li><a class="dropdown-item py-2" href="profil"><i class="bi bi-person-gear me-2 text-primary"></i>Pengaturan Profil & NIP</a></li>
                    <li><a class="dropdown-item py-2" href="lupa_passphrase"><i class="bi bi-person-lock me-2 text-primary"></i>Riset Passphrase</a></li>
                    <li><hr class="dropdown-divider opacity-10"></li>
                    <li><a class="dropdown-item text-danger py-2" href="javascript:void(0)" onclick="konfirmasiLogout()"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="hero-section text-center">
    <div class="container animate__animated animate__fadeIn">
        <h1 class="display-6 fw-bold">Pusat Kendali Operasional</h1>
        <p class="opacity-75">Sistem Pengamanan Terintegrasi Rutan Ambon</p>
    </div>
</div>

<div class="container">
    <div class="row g-3 mb-5 px-2">
        <div class="col-6 col-md-3">
            <div class="stat-box animate__animated animate__fadeInUp">
                <div><div class="icon-shape bg-primary bg-opacity-10 text-primary"><i class="bi bi-megaphone-fill fs-5"></i></div><span class="stat-label fw-bold mt-2 d-block">Kejadian</span></div>
                <h3 class="stat-number mb-0"><?= $total_kejadian ?></h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-box animate__animated animate__fadeInUp" style="animation-delay: 0.1s;">
                <div><div class="icon-shape bg-danger bg-opacity-10 text-danger"><i class="bi bi-box-seam-fill fs-5"></i></div><span class="stat-label fw-bold mt-2 d-block">Sitaan</span></div>
                <h3 class="stat-number mb-0"><?= $total_sitaan ?></h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-box animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                <div><div class="icon-shape bg-success bg-opacity-10 text-success"><i class="bi bi-shield-shaded fs-5"></i></div><span class="stat-label fw-bold mt-2 d-block">Regu Jaga</span></div>
                <h3 class="stat-number mb-0"><?= $total_regu ?> <small class="fs-6 fw-normal text-muted">Regu</small></h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-box animate__animated animate__fadeInUp" style="animation-delay: 0.3s;">
                <div><div class="icon-shape bg-info bg-opacity-10 text-info"><i class="bi bi-people-fill fs-5"></i></div><span class="stat-label fw-bold mt-2 d-block">Personel</span></div>
                <h3 class="stat-number mb-0"><?= $total_petugas ?> <small class="fs-6 fw-normal text-muted">Orang</small></h3>
            </div>
        </div>
    </div>

    <?php
    $notif_tolak = $conn->query("SELECT id, tanggal, catatan_tolak FROM buku_mutasi WHERE regu = '$regu_user' AND catatan_tolak IS NOT NULL AND catatan_tolak != '' ORDER BY id DESC LIMIT 1");
    if ($notif_tolak->num_rows > 0): 
    $dt = $notif_tolak->fetch_assoc();
    ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 d-flex align-items-center mb-4">
        <div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3"><i class="bi bi-exclamation-triangle-fill fs-3 text-danger"></i></div>
        <div class="flex-grow-1">
            <div class="fw-bold text-danger">Laporan Perlu Perbaikan!</div>
            <p class="mb-0 small text-dark">Laporan <b><?= date('d/m/Y', strtotime($dt['tanggal'])) ?></b> ditolak: <span class="fst-italic text-muted">"<?= htmlspecialchars($dt['catatan_tolak']) ?>"</span></p>
        </div>
        <a href="buku_mutasi?id=<?= $dt['id'] ?>" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold shadow-sm">Perbaiki</a>
    </div>
    <?php endif; ?>

    <?php if ($total_pending_verif > 0): ?>
    <div class="card border-0 shadow-sm rounded-4 mb-5 overflow-hidden">
        <div class="card-header bg-white border-bottom pb-3 pt-4 px-4 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-clipboard2-check me-2"></i>Dokumen Menunggu Verifikasi Anda</h6>
            <span class="badge bg-danger rounded-pill"><?= $total_pending_verif ?> Dokumen</span>
        </div>
        <div class="card-body bg-light p-4">
            <div class="row g-3">
                <?php foreach($notif_items as $item): ?>
                <div class="col-md-4 col-sm-6">
                    <a href="<?= $item['link'] ?>" class="text-decoration-none">
                        <div class="task-card">
                            <div class="d-flex align-items-center">
                                <div class="task-icon me-3"><i class="bi <?= $item['icon'] ?>"></i></div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0"><?= $item['nama'] ?></h6>
                                    <small class="text-muted">Butuh Validasi</small>
                                </div>
                            </div>
                            <span class="badge bg-primary rounded-pill px-3 fs-6"><?= $item['jml'] ?></span>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if(!$has_passphrase): ?>
    <div class="alert alert-dark border-0 shadow-sm rounded-4 p-3 mb-5 d-flex align-items-center bg-dark text-white">
        <i class="bi bi-shield-exclamation fs-2 me-3 text-warning"></i>
        <div class="flex-grow-1">
            <h6 class="fw-bold mb-0">Passphrase Belum Terdaftar!</h6>
            <small class="opacity-75">Silakan atur Passphrase Anda di menu Profil untuk fitur Tanda Tangan Digital.</small>
        </div>
        <a href="daftar_passphrase" class="btn btn-warning rounded-pill fw-bold">Atur Sekarang</a>
    </div>
    <?php endif; ?>

    <h5 class="fw-bold mb-4 text-secondary">LAYANAN OPERASIONAL</h5>
    <div class="row g-4 mb-5 text-center">
        <div class="col-6 col-lg-3">
            <a href="menu_mutasi" class="menu-card"><i class="bi bi-journal-text text-primary fs-2 d-block mb-2"></i><h6 class="fw-bold">BUKU LAPORAN</h6></a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="laporan_kejadian" class="menu-card"><i class="bi bi-exclamation-triangle-fill text-danger fs-2 d-block mb-2"></i><h6 class="fw-bold">KEJADIAN RUTAN</h6></a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="penggeledahan" class="menu-card"><i class="bi bi-search text-warning fs-2 d-block mb-2"></i><h6 class="fw-bold">PENGGELEDAHAN</h6></a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="galeri_sitaan" class="menu-card"><i class="bi bi-images text-info fs-2 d-block mb-2"></i><h6 class="fw-bold">LIST SITAAN</h6></a>
        </div>
    </div>

    <?php if(isset($role) && in_array(strtolower($role), ['admin', 'kpr', 'ka. kpr', 'karutan'])): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5" style="border-left: 5px solid var(--accent) !important;">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="fw-bold mb-1"><i class="bi bi-command me-2 text-primary"></i>Panel Eksekutif</h5>
                <p class="text-muted mb-0 small">Monitoring real-time dan manajemen otoritas pengguna sistem.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="dashboard_pimpinan" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">MONITORING</a>
                <?php if(strtolower($role) == 'admin'): ?>
                <a href="registrasi_petugas" class="btn btn-outline-dark btn-sm rounded-pill px-4 fw-bold mt-2 mt-md-0">TAMBAH PETUGAS</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <footer class="text-center mt-5 py-4 text-muted border-top">
        <p class="small mb-0"><b>SIPAMRUTAN PLUS</b> &bull; Rutan Kelas IIA Ambon</p>
        <small class="opacity-50"><?= date('l, d F Y | H:i'); ?> WIT</small>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function konfirmasiLogout() {
    Swal.fire({
        title: 'Yakin ingin keluar?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#0d47a1', confirmButtonText: 'Ya, Keluar!', cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = 'logout';
    })
}
</script>
</body>
</html>