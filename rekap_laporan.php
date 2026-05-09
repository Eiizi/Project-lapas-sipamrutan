<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['id'])) {
    header("Location: login");
    exit();
}

$role = $_SESSION['role'] ?? 'Petugas';
$nama_user = $_SESSION['nama'] ?? '';
$regu_user = $_SESSION['regu'] ?? '';

// IDENTIFIKASI LEVEL AKSES
$is_pimpinan = in_array($role, ['Karutan', 'Ka. Rutan', 'Kepala Rutan', 'KPR', 'Ka. KPR', 'Kepala KPR', 'Admin']);
$is_komandan = ($role == 'Komandan Jaga' || $role == 'Kepala Regu Pengamanan');
// GABUNG SEMUA ROLE PENJAGA AGAR BISA SALING VERIFIKASI (TERMASUK P2U)
$role_guards = ['Anggota Jaga', 'Petugas', 'Komandan Jaga', 'Kepala Regu Pengamanan', 'Petugas P2U', 'Satgas P2U', 'P2U'];
$is_guards = in_array($role, $role_guards);

$search = $_GET['search'] ?? '';
$filter_regu = $_GET['regu'] ?? '';
$type = $_GET['type'] ?? 'p2u'; 

$params = [];
$types = "";

// LOGIKA FILTER DATA BERDASARKAN ROLE (RADAR BARU)
$role_filter = "";

if (!$is_pimpinan) {
    if ($type == 'p2u') {
        // Tampilkan laporan regu sendiri ATAU laporan regu lain yang BELUM diverifikasi (bukan milik sendiri)
        $role_filter = " AND (regu = '$regu_user' OR (status_koma = 'Belum' AND petugas_nama != '$nama_user'))"; 
    } else if ($type == 'bantuan') {
        $role_filter = " AND (petugas_entry = '$nama_user' OR (status_koma = 'Belum' AND petugas_entry != '$nama_user'))";
    } else if (in_array($type, ['pos_atas', 'pos_dalam', 'pos_wasrik'])) { 
        $role_filter = " AND (petugas_penyerah = '$nama_user' OR ((status_penerima = 'Belum' OR status_koma = 'Belum') AND petugas_penyerah != '$nama_user'))";
    } else if ($type == 'karupam') {
       $role_filter = " AND (regu_jaga = '$regu_user' OR akhir_regu_penerima LIKE '%$regu_user%' OR (status_penerima = 'Belum' AND nama_karupam != '$nama_user'))";
    } else if ($type == 'kunci') {
        if ($is_komandan) $role_filter = " AND regu = '$regu_user'";
        else $role_filter = " AND 1=0";
    } else if ($type == 'penghuni') {
        if (!$is_komandan) $role_filter = " AND 1=0";
    } else if (in_array($type, ['kontrol', 'kpr'])) {
        $role_filter = " AND 1=0"; 
    }
}

// LOGIKA QUERY BERDASARKAN TIPE
if ($type == 'p2u') {
    $query_str = "SELECT * FROM buku_mutasi WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_nama LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    if (!empty($filter_regu)) { $query_str .= " AND regu = ?"; $params[] = $filter_regu; $types .= "s"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'kontrol') {
    $query_str = "SELECT * FROM piket_kontrol WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_entry LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'bantuan') {
    $query_str = "SELECT * FROM anggota_bantuan WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_entry LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'kpr') {
    $query_str = "SELECT * FROM piket_kpr WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_entry LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'pos_atas') {
    $query_str = "SELECT * FROM pos_atas WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (nama_pos LIKE ? OR petugas_penyerah LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'penghuni') {
    $query_str = "SELECT * FROM penghuni_laporan WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_1 LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'kunci') {
    $query_str = "SELECT * FROM laporan_kunci WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (nama_penyerah LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'pos_dalam') {
    $query_str = "SELECT * FROM pos_dalam WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_penyerah LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'pos_wasrik') { 
    $query_str = "SELECT * FROM pos_wasrik WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (petugas_penyerah LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else if ($type == 'karupam') {
    $query_str = "SELECT * FROM laporan_karupam WHERE 1=1" . $role_filter;
    if (!empty($search)) { $query_str .= " AND (nama_karupam LIKE ? OR id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= "ss"; }
    $query_str .= " ORDER BY tanggal DESC, id DESC";

} else {
    $query_str = "SELECT 1 WHERE 1=0"; 
}

$stmt = $conn->prepare($query_str);
if (!$stmt) {
    die("<div style='margin:50px;' class='alert alert-danger shadow'><b><i class='bi bi-bug-fill'></i> ERROR DATABASE:</b> " . $conn->error . "<hr><b>QUERY:</b> " . $query_str . "</div>");
}
if (!empty($types)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Arsip Laporan Pengamanan - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .page-header { background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%); color: white; padding: 30px 0; border-radius: 0 0 20px 20px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .btn-back-exec { background-color: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.4); backdrop-filter: blur(5px); transition: all 0.3s ease; }
        .btn-back-exec:hover { background-color: #ffffff; color: #0d47a1; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2); }
        
        .sidebar-menu .list-group-item { border: none; border-radius: 12px; margin-bottom: 6px; padding: 12px 18px; color: #495057; font-weight: 600; transition: all 0.2s ease; background-color: transparent; }
        .sidebar-menu .list-group-item i { color: #6c757d; transition: all 0.2s ease; width: 25px; display: inline-block; }
        .sidebar-menu .list-group-item:hover { background-color: #e8eaf6; color: #1a237e; transform: translateX(4px); }
        .sidebar-menu .list-group-item:hover i { color: #1a237e; }
        .sidebar-menu .list-group-item.active { background-color: #1a237e; color: #ffffff; box-shadow: 0 6px 12px rgba(26, 35, 126, 0.25); }
        .sidebar-menu .list-group-item.active i { color: #ffca28 !important; }

        .card-custom { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .filter-section { background-color: #ffffff; border-bottom: 1px solid #e9ecef; border-radius: 15px 15px 0 0; }
        .table-custom thead th { background-color: #f8f9fa; color: #6c757d; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #e9ecef; padding: 18px 15px; }
        .table-custom tbody td { padding: 18px 15px; vertical-align: middle; border-bottom: 1px solid #f1f3f5; }
        .table-custom tbody tr { transition: 0.2s ease; }
        .table-custom tbody tr:hover { background-color: #f8f9fa; }
        .status-badge { width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.75rem; border-radius: 50%; }
        .btn-action { transition: all 0.2s; font-weight: 600; border-radius: 8px;}
        .btn-action:hover { transform: translateY(-2px); }
        .sticky-sidebar { position: sticky; top: 20px; z-index: 10; }
        .main-content { min-height: 75vh; }
    </style>
</head>
<body>

<div class="page-header d-print-none">
    <div class="container-fluid px-4">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="bg-white p-2 rounded-3 shadow-sm me-3"><i class="bi bi-archive-fill text-primary fs-4"></i></div>
                <div>
                    <h4 class="fw-bold mb-0">Arsip Laporan Pengamanan</h4>
                    <p class="mb-0 opacity-75 small">Rekapitulasi dokumen operasional Rutan Kelas IIA Ambon.</p>
                </div>
            </div>
            <a href="index" class="btn btn-back-exec rounded-pill px-4 fw-bold"><i class="bi bi-arrow-left me-2"></i> Kembali ke Dashboard</a>
        </div>
    </div>
</div>

<div class="container-fluid px-4 pb-5">
    <div class="row">
        <div class="col-lg-3 col-md-4 mb-4 sticky-sidebar">
            <div class="card card-custom h-100">
                <div class="card-body p-3">
                    <h6 class="fw-bold text-muted mb-3 px-3 mt-2" style="font-size: 0.8rem; letter-spacing: 1px;">KATEGORI LAPORAN</h6>
                    <div class="list-group list-group-flush sidebar-menu">
                        
                        <?php if ($is_pimpinan || $is_guards): ?>
                            <a href="?type=p2u" class="list-group-item list-group-item-action <?= $type == 'p2u' ? 'active' : '' ?>"><i class="bi bi-person-vcard-fill fs-5 align-middle me-2"></i> 1. Mutasi P2U</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan): ?>
                            <a href="?type=kontrol" class="list-group-item list-group-item-action <?= $type == 'kontrol' ? 'active' : '' ?>"><i class="bi bi-building-fill-lock fs-5 align-middle me-2"></i> 2. Piket Kontrol</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan || $is_guards): ?>
                            <a href="?type=bantuan" class="list-group-item list-group-item-action <?= $type == 'bantuan' ? 'active' : '' ?>"><i class="bi bi-people-fill fs-5 align-middle me-2"></i> 3. Anggota Bantuan</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan): ?>
                            <a href="?type=kpr" class="list-group-item list-group-item-action <?= $type == 'kpr' ? 'active' : '' ?>"><i class="bi bi-journal-check fs-5 align-middle me-2"></i> 4. Staff KPR</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan || $is_guards): ?>
                            <a href="?type=pos_atas" class="list-group-item list-group-item-action <?= $type == 'pos_atas' ? 'active' : '' ?>"><i class="bi bi-binoculars-fill fs-5 align-middle me-2"></i> 5. Pos Atas</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan || $is_komandan): ?>
                            <a href="?type=penghuni" class="list-group-item list-group-item-action <?= $type == 'penghuni' ? 'active' : '' ?>"><i class="bi bi-bar-chart-steps fs-5 align-middle me-2"></i> 6. Jumlah Penghuni</a>
                            <a href="?type=kunci" class="list-group-item list-group-item-action <?= $type == 'kunci' ? 'active' : '' ?>"><i class="bi bi-key-fill fs-5 align-middle me-2"></i> 7. Serah Terima Kunci</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan || $is_guards): ?>
                            <a href="?type=pos_dalam" class="list-group-item list-group-item-action <?= $type == 'pos_dalam' ? 'active' : '' ?>"><i class="bi bi-shield-lock-fill fs-5 align-middle me-2"></i> 8. Pos Dalam</a>
                            <a href="?type=pos_wasrik" class="list-group-item list-group-item-action <?= $type == 'pos_wasrik' ? 'active' : '' ?>"><i class="bi bi-shield-check fs-5 align-middle me-2"></i> 9. Wasrik</a>
                        <?php endif; ?>

                        <?php if ($is_pimpinan || $is_guards): ?>
                            <a href="?type=karupam" class="list-group-item list-group-item-action <?= $type == 'karupam' ? 'active' : '' ?>"><i class="bi bi-award-fill fs-5 align-middle me-2"></i> 10. Lap. Karupam</a>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-9 col-md-8">
            <div class="card card-custom main-content">
                <div class="card-body p-4 filter-section">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <div class="col-md-5">
                            <label class="small fw-bold text-muted mb-2">CARI DATA</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="Ketik nama atau ID..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <?php if($type == 'p2u' && $is_pimpinan): ?>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted mb-2">FILTER REGU</label>
                            <select name="regu" class="form-select form-select-sm">
                                <option value="">Semua Regu</option>
                                <option value="Regu I" <?= $filter_regu == 'Regu I' ? 'selected' : '' ?>>Regu I</option>
                                <option value="Regu II" <?= $filter_regu == 'Regu II' ? 'selected' : '' ?>>Regu II</option>
                                <option value="Regu III" <?= $filter_regu == 'Regu III' ? 'selected' : '' ?>>Regu III</option>
                                <option value="Regu IV" <?= $filter_regu == 'Regu IV' ? 'selected' : '' ?>>Regu IV</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold rounded-pill shadow-sm">Terapkan Filter</button>
                            <a href="rekap_laporan?type=<?= $type ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm"><i class="bi bi-arrow-clockwise"></i></a>
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <?php if(in_array($type, ['p2u', 'kontrol', 'bantuan', 'kpr', 'pos_atas', 'penghuni', 'kunci', 'pos_dalam', 'pos_wasrik', 'karupam'])): ?>
                        <div class="table-responsive">
                            <table class="table table-custom mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">No</th>
                                        <th>Tanggal & Info Laporan</th>
                                        <th>Petugas Entry</th>
                                        <th class="text-center">Status Verifikasi</th>
                                        <th class="text-center pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    if ($result && $result->num_rows > 0): 
                                        while($row = $result->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-muted"><?= $no++ ?></td>
                                            <td>
                                                <div class="fw-bold text-dark small"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                                <span class="badge bg-light text-dark border mt-1">
                                                    <?php if($type == 'p2u'): ?> <i class="bi bi-shield-shaded me-1 text-primary"></i> <?= htmlspecialchars($row['regu']) ?> 
                                                    <?php elseif($type == 'kontrol'): ?> <i class="bi bi-clock-history me-1 text-danger"></i> Kontrol Pejabat
                                                    <?php elseif($type == 'bantuan'): ?> <i class="bi bi-people-fill me-1 text-success"></i> Anggota Bantuan
                                                    <?php elseif($type == 'kpr'): ?> <i class="bi bi-journal-check me-1" style="color: #6a1b9a;"></i> Staf KPR
                                                    <?php elseif($type == 'pos_atas'): ?> <i class="bi bi-binoculars-fill me-1" style="color: #00897b;"></i> <?= htmlspecialchars($row['nama_pos'] ?? 'POS ATAS') ?>
                                                    <?php elseif($type == 'penghuni'): ?> <i class="bi bi-bar-chart-steps me-1" style="color: #1a237e;"></i> Total: <?= $row['total_semua'] ?> WBP
                                                    <?php elseif($type == 'kunci'): ?> <i class="bi bi-key-fill me-1" style="color: #f59e0b;"></i> Regu <?= htmlspecialchars($row['regu']) ?>
                                                    <?php elseif($type == 'pos_dalam'): ?> <i class="bi bi-shield-lock-fill me-1" style="color: #1a237e;"></i> Pos Dalam
                                                    <?php elseif($type == 'pos_wasrik'): ?> <i class="bi bi-shield-check me-1" style="color: #4e342e;"></i> Pos Wasrik
                                                    <?php elseif($type == 'karupam'): ?> <i class="bi bi-award-fill me-1" style="color: #b71c1c;"></i> Regu <?= htmlspecialchars($row['regu_jaga']) ?>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php 
                                                    // WARNA DAN ICON
                                                    $icon_color = 'text-secondary'; $bg_custom = ''; $icon_type = 'bi-journal'; $prefix = 'LPRN';
                                                    if($type=='p2u') { $icon_color = 'text-primary'; $icon_type = 'bi-person-badge'; $prefix = 'P2U'; }
                                                    if($type=='kontrol') { $icon_color = 'text-danger'; $icon_type = 'bi-star-fill'; $prefix = 'KNT'; }
                                                    if($type=='bantuan') { $icon_color = 'text-success'; $icon_type = 'bi-people'; $prefix = 'BANTUAN'; }
                                                    if($type=='kpr') { $icon_color = 'text-white'; $bg_custom = 'background-color: #6a1b9a !important;'; $icon_type = 'bi-journal'; $prefix = 'KPR'; }
                                                    if($type=='pos_atas') { $icon_color = 'text-white'; $bg_custom = 'background-color: #00897b !important;'; $icon_type = 'bi-binoculars'; $prefix = 'POS'; }
                                                    if($type=='penghuni') { $icon_color = 'text-white'; $bg_custom = 'background-color: #1a237e !important;'; $icon_type = 'bi-list-ol'; $prefix = 'WBP'; }
                                                    if($type=='kunci') { $icon_color = 'text-white'; $bg_custom = 'background-color: #f59e0b !important;'; $icon_type = 'bi-key'; $prefix = 'KUNCI'; }
                                                    if($type=='pos_dalam') { $icon_color = 'text-white'; $bg_custom = 'background-color: #1a237e !important;'; $icon_type = 'bi-shield-lock'; $prefix = 'POSDLM'; }
                                                    if($type=='pos_wasrik') { $icon_color = 'text-white'; $bg_custom = 'background-color: #4e342e !important;'; $icon_type = 'bi-shield-check'; $prefix = 'WSRK'; }
                                                    if($type=='karupam') { $icon_color = 'text-white'; $bg_custom = 'background-color: #b71c1c !important;'; $icon_type = 'bi-award-fill'; $prefix = 'KRPM'; }

                                                    $display_name = $row['petugas_entry'] ?? '';
                                                    if ($type == 'p2u') $display_name = $row['petugas_nama'];
                                                    if ($type == 'pos_atas' || $type == 'pos_dalam' || $type == 'pos_wasrik') $display_name = $row['petugas_penyerah'];
                                                    if ($type == 'penghuni') $display_name = $row['petugas_1'];
                                                    if ($type == 'kunci') $display_name = $row['nama_penyerah'];
                                                    if ($type == 'karupam') $display_name = $row['nama_karupam'];
                                                    ?>
                                                    <div class="bg-light border rounded-circle d-flex justify-content-center align-items-center me-3 <?= $icon_color ?>" style="width: 38px; height: 38px; <?= $bg_custom ?>">
                                                        <i class="bi <?= $icon_type ?> fs-6"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold small text-dark"><?= htmlspecialchars($display_name) ?></div>
                                                        <small class="text-muted" style="font-size: 0.7rem;">ID: #<?= $prefix ?>-<?= $row['id'] ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-2">
                                                    <?php if(in_array($type, ['pos_atas', 'pos_dalam', 'pos_wasrik'])): ?>
                                                        <?php $badge_terima = ($row['status_penerima'] == 'Terverifikasi' || $row['status_penerima'] == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle'; ?>
                                                        <div class="status-badge <?= $badge_terima ?> shadow-sm" title="Anggota Jaga (Penerima)" data-bs-toggle="tooltip">A</div>
                                                    <?php endif; ?>

                                                    <?php if(in_array($type, ['p2u', 'bantuan', 'pos_atas', 'pos_dalam', 'pos_wasrik', 'karupam'])): ?>
                                                        <?php 
                                                        $status_k = ($type == 'karupam') ? $row['status_penerima'] : $row['status_koma'];
                                                        $badge_koma = ($status_k == 'Terverifikasi' || $status_k == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle'; 
                                                        ?>
                                                        <div class="status-badge <?= $badge_koma ?> shadow-sm" title="Komandan Jaga" data-bs-toggle="tooltip">K</div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if(in_array($type, ['p2u', 'kontrol', 'bantuan', 'kpr', 'pos_atas', 'penghuni', 'pos_dalam', 'pos_wasrik', 'karupam'])): ?>
                                                        <?php $badge_kpr = ($row['status_kpr'] == 'Terverifikasi' || $row['status_kpr'] == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle'; ?>
                                                        <div class="status-badge <?= $badge_kpr ?> shadow-sm" title="KA. KPR" data-bs-toggle="tooltip">P</div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if(in_array($type, ['p2u', 'kontrol', 'karupam'])): ?>
                                                        <?php $badge_karutan = ($row['status_karutan'] == 'Sah' || $row['status_karutan'] == 'Terverifikasi') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle'; ?>
                                                        <div class="status-badge <?= $badge_karutan ?> shadow-sm" title="Karutan" data-bs-toggle="tooltip">R</div>
                                                    <?php endif; ?>

                                                    <!-- KHUSUS LOGIKA 3 BULATAN KUNCI (K, P, R) -->
                                                    <?php if($type == 'kunci'): ?>
                                                        <?php 
                                                        $s_koma = $row['status_koma'] ?? $row['status_penyerah'] ?? 'Belum';
                                                        $s_kpr  = $row['status_kpr'] ?? 'Belum';
                                                        $s_krt  = $row['status_karutan'] ?? 'Belum';

                                                        $b_koma = ($s_koma == 'Terverifikasi' || $s_koma == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle';
                                                        $b_kpr  = ($s_kpr == 'Terverifikasi' || $s_kpr == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle';
                                                        $b_krt  = ($s_krt == 'Terverifikasi' || $s_krt == 'Sah') ? 'bg-success text-white' : 'bg-warning bg-opacity-25 text-warning-emphasis border border-warning-subtle';
                                                        ?>
                                                        <div class="status-badge <?= $b_koma ?> shadow-sm" title="Karupam (Penyerah): <?= $s_koma ?>" data-bs-toggle="tooltip">K</div>
                                                        <div class="status-badge <?= $b_kpr ?> shadow-sm" title="Ka. KPR (Penerima): <?= $s_kpr ?>" data-bs-toggle="tooltip">P</div>
                                                        <div class="status-badge <?= $b_krt ?> shadow-sm" title="Karutan (Mengetahui): <?= $s_krt ?>" data-bs-toggle="tooltip">R</div>
                                                    <?php endif; ?>
                                                    
                                                </div>
                                            </td>
                                            <td class="text-center pe-4">
                                                <div class="btn-group shadow-sm">
                                                    <?php 
                                                    // FILE REVIEW
                                                    $file_verif = 'verifikasi_laporan';
                                                    if($type=='pos_atas') $file_verif = 'verifikasi_pos_atas';
                                                    if($type=='penghuni') $file_verif = 'verifikasi_penghuni';
                                                    if($type=='kunci') $file_verif = 'verifikasi_kunci';
                                                    if($type=='kpr') $file_verif = 'verifikasi_kpr';
                                                    if($type=='bantuan') $file_verif = 'verifikasi_bantuan';
                                                    if($type=='kontrol') $file_verif = 'verifikasi_kontrol';
                                                    if($type=='pos_dalam') $file_verif = 'verifikasi_pos_dalam';
                                                    if($type=='pos_wasrik') $file_verif = 'verifikasi_pos_wasrik';
                                                    if($type=='karupam') $file_verif = 'verifikasi_karupam';
                                                    
                                                    // STYLE TOMBOL REVIEW
                                                    $style_btn = "";
                                                    if($type=='pos_atas') $style_btn = "color:#00897b; border-color:#00897b;";
                                                    else if($type=='kpr') $style_btn = "color:#6a1b9a; border-color:#6a1b9a;";
                                                    else if($type=='penghuni') $style_btn = "color:#1a237e; border-color:#1a237e;";
                                                    else if($type=='kunci') $style_btn = "color:#f59e0b; border-color:#f59e0b;";
                                                    else if($type=='pos_dalam') $style_btn = "color:#1a237e; border-color:#1a237e;";
                                                    else if($type=='pos_wasrik') $style_btn = "color:#4e342e; border-color:#4e342e;";
                                                    else if($type=='karupam') $style_btn = "color:#b71c1c; border-color:#b71c1c;";
                                                    
                                                    $class_btn = "btn-outline-primary"; 
                                                    if($type=='kontrol') $class_btn = "btn-outline-danger";
                                                    if($type=='bantuan') $class_btn = "btn-outline-success";
                                                    if(in_array($type, ['pos_atas', 'kpr', 'penghuni', 'kunci', 'pos_dalam', 'pos_wasrik', 'karupam'])) $class_btn = "";
                                                    ?>
                                                    <a href="<?= $file_verif ?>?id=<?= $row['id'] ?>" class="btn btn-sm btn-action px-3 <?= $class_btn ?>" style="<?= $style_btn ?>"><i class="bi bi-eye-fill me-1"></i> Review</a>
                                                    <button onclick="printPDF('<?= $file_verif ?>?id=<?= $row['id'] ?>')" class="btn btn-sm btn-dark btn-action"><i class="bi bi-printer"></i></button>

                                                    <!-- TOMBOL HAPUS (HANYA MUNCUL JIKA ROLE = ADMIN) -->
                                                    <?php if ($_SESSION['role'] === 'Admin'): ?>
                                                        <a href="hapus_laporan.php?id=<?= $row['id'] ?>&type=<?= $type ?>" class="btn btn-sm btn-danger btn-action ms-1" onclick="return confirm('PERINGATAN!\n\nApakah Anda yakin ingin menghapus laporan ini secara permanen?\nData yang dihapus tidak dapat dikembalikan.');" title="Hapus Laporan">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5">
                                                <div class="d-inline-flex flex-column align-items-center">
                                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;"><i class="bi bi-folder-x text-muted" style="font-size: 2.5rem;"></i></div>
                                                    <h5 class="fw-bold text-dark">Data Tidak Ditemukan / Bersih</h5>
                                                    <p class="text-muted small mb-0">Tidak ada laporan yang tersedia untuk kategori ini.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 mt-4">
                            <i class="bi bi-cone-striped text-warning mb-3" style="font-size: 4rem;"></i>
                            <h4 class="fw-bold text-dark">Akses Ditolak</h4>
                            <p class="text-muted">Anda tidak memiliki hak akses untuk melihat arsip modul ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) { return new bootstrap.Tooltip(tooltipTriggerEl) })
function printPDF(url) { var printWin = window.open(url, '_blank'); printWin.onload = function() { printWin.print(); }; }
</script>
</body>
</html>