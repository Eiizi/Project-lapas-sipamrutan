<?php
session_start();
if (!isset($_SESSION['id']) || !isset($_SESSION['nama'])) {
    header("Location: login");
    exit();
}
$user_regu = $_SESSION['regu'] ?? '-';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Portal Laporan Pengamanan - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --core-blue: #1a237e; --core-gold: #c6a700; --bg-body: #f4f7fa; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar-p2u { background: var(--core-blue); border-bottom: 5px solid var(--core-gold); color: white; }
        
        .hero-banner { background: linear-gradient(135deg, #0d47a1 0%, #1a237e 100%); color: white; padding: 40px 0 60px 0; border-radius: 0 0 30px 30px; margin-bottom: -30px;}
        
        .menu-card { 
            border: none; border-radius: 22px; background: white; padding: 30px 20px; 
            transition: 0.3s; box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
            text-decoration: none; color: #333; display: block; text-align: center; height: 100%;
        }
        
        /* Efek Hover Standar (Biru) */
        .menu-card:hover { background: var(--core-blue); color: white !important; transform: translateY(-5px); }
        .menu-card:hover .icon-box { color: var(--core-gold) !important; }
        .icon-box { font-size: 3.5rem; display: block; margin-bottom: 15px; transition: 0.3s;}

        /* Efek Hover Khusus Karupam (Merah Marun) */
        .karupam-card:hover { background: #b71c1c !important; color: white !important; transform: translateY(-5px); box-shadow: 0 10px 25px rgba(183, 28, 28, 0.25); }
        .karupam-card:hover .icon-box { color: #f57f17 !important; }
    </style>
</head>
<body>

<nav class="navbar-p2u py-3 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="index" class="btn btn-light btn-sm text-dark fw-bold me-3 shadow-sm" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Dashboard Utama
            </a>
            <span class="fw-bold"><i class="bi bi-shield-lock-fill me-2"></i> PORTAL LAPORAN PENGAMANAN</span>
        </div>
        <div class="badge bg-light text-dark p-2 fs-6 border">REGU: <?= $user_regu ?></div>
    </div>
</nav>

<div class="hero-banner shadow text-center">
    <div class="container">
        <h2 class="fw-bold">Pilih Jenis Laporan</h2>
        <p class="opacity-75">Silakan pilih formulir laporan elektronik yang ingin Anda isi sesuai dengan pos dan tugas Anda.</p>
    </div>
</div>

<div class="container pb-5" style="position: relative; z-index: 10;">
    <div class="row g-4 justify-content-center">
        
        <div class="col-12 col-md-6 col-lg-4">
            <a href="buku_mutasi" class="menu-card border border-primary border-opacity-25" style="box-shadow: 0 10px 25px rgba(13, 71, 161, 0.15);">
                <i class="bi bi-person-vcard-fill icon-box text-primary"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima P2U</h6>
                <p class="small text-muted mb-0">Laporan mutasi penjagaan Satgas Pintu Utama.</p>
            </a>
        </div>
        
        <div class="col-12 col-md-6 col-lg-4">
            <a href="piket_kontrol" class="menu-card">
                <i class="bi bi-building-fill-lock icon-box text-danger"></i>
                <h6 class="fw-bold text-uppercase">Piket Kontrol Pejabat</h6>
                <p class="small text-muted mb-0">Formulir laporan giat kontrol oleh pejabat.</p>
            </a>
        </div>
        
        <div class="col-12 col-md-6 col-lg-4">
            <a href="anggota_bantuan" class="menu-card">
                <i class="bi bi-people-fill icon-box text-success"></i>
                <h6 class="fw-bold text-uppercase">Anggota Bantuan</h6>
                <p class="small text-muted mb-0">Laporan pelaksanaan tugas anggota bantuan.</p>
            </a>
        </div>
        
        <div class="col-12 col-md-6 col-lg-4">
            <a href="piket_kpr" class="menu-card">
                <i class="bi bi-journal-check icon-box text-info"></i>
                <h6 class="fw-bold text-uppercase">Piket Staff KPR</h6>
                <p class="small text-muted mb-0">Buku laporan tugas harian Staff KPR.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="pos_atas" class="menu-card">
                <i class="bi bi-binoculars-fill icon-box text-warning"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima Pos Atas</h6>
                <p class="small text-muted mb-0">Laporan penjagaan menara Pos 1, 2, 3, dan 4.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="penghuni" class="menu-card">
                <i class="bi bi-bar-chart-steps icon-box text-secondary"></i>
                <h6 class="fw-bold text-uppercase">Daftar Jumlah Penghuni</h6>
                <p class="small text-muted mb-0">Rekapitulasi total WBP dan tahanan rutan.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="laporan_kunci" class="menu-card">
                <i class="bi bi-key-fill icon-box text-dark"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima Kunci</h6>
                <p class="small text-muted mb-0">Inventarisasi dan serah terima kunci blok.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="pos_dalam" class="menu-card">
                <i class="bi bi-shield-shaded icon-box" style="color: #6f42c1;"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima Pos Dalam</h6>
                <p class="small text-muted mb-0">Laporan penjagaan area blok hunian dalam.</p>
            </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4">
            <a href="pos_wasrik" class="menu-card">
                <i class="bi bi-sign-stop-fill icon-box text-danger"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima Pos Wasrik</h6>
                <p class="small text-muted mb-0">Laporan Pengawasan dan Pemeriksaan (Wasrik).</p>
            </a>
        </div>  

        <div class="col-12 col-md-6 col-lg-4">
            <a href="input_karupam" class="menu-card border border-primary border-opacity-25" style="box-shadow: 0 10px 25px rgba(13, 71, 161, 0.15);">
                <i class="bi bi-award-fill icon-box text-danger"></i>
                <h6 class="fw-bold text-uppercase">Serah Terima Karupam</h6>
                <p class="small text-muted mb-0">Laporan induk pelaksanaan tugas Regu Pengamanan.</p>
            </a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>