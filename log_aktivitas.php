<?php
include 'cek_sesi.php';

if (strtolower($_SESSION['role']) !== 'admin' ) {
    echo "<script>alert('Akses Ditolak!'); window.location='index';</script>";
    exit();
}
$limit = 25;
$page = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$offset = ($page > 1) ? ($page * $limit) - $limit : 0;
$search_nama = isset($_GET['search_nama']) ? mysqli_real_escape_string($conn, $_GET['search_nama']) : '';
$filter_tgl  = isset($_GET['filter_tgl']) ? $_GET['filter_tgl'] : '';
$where_clause = " WHERE 1=1";
if ($search_nama != '') {
    $where_clause .= " AND nama_user LIKE '%$search_nama%'";
}
if ($filter_tgl != '') {
    $where_clause .= " AND DATE(waktu) = '$filter_tgl'";
}
$total_data_query = $conn->query("SELECT COUNT(*) AS total FROM log_aktivitas $where_clause");
$total_data = $total_data_query->fetch_assoc()['total'];
$total_halaman = ceil($total_data / $limit);
$sql = "SELECT * FROM log_aktivitas $where_clause ORDER BY waktu DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
function getBadgeColor($activity) {
    $activity = strtolower($activity);
    if (strpos($activity, 'hapus') !== false) return 'bg-danger';
    if (strpos($activity, 'ubah') !== false || strpos($activity, 'update') !== false || strpos($activity, 'reset') !== false) return 'bg-warning text-dark';
    if (strpos($activity, 'input') !== false || strpos($activity, 'tambah') !== false) return 'bg-success';
    if (strpos($activity, 'login') !== false || strpos($activity, 'otp') !== false) return 'bg-info text-dark';
    return 'bg-secondary';
}
function getDeviceIcon($device) {
    $device = strtolower($device);
    if (strpos($device, 'windows') !== false) return 'bi-windows text-primary';
    if (strpos($device, 'android') !== false) return 'bi-android2 text-success';
    if (strpos($device, 'ios') !== false || strpos($device, 'macos') !== false) return 'bi-apple text-dark';
    return 'bi-display text-muted';
}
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
        :root { --dark-audit: #1a1c23; --primary-blue: #3b82f6; }
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .navbar-audit { background: var(--dark-audit); border-bottom: 3px solid var(--primary-blue); }
        .card-log { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .table thead th { background-color: #f1f5f9; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: #475569; padding: 15px; }
        .ip-address { font-family: 'monospace'; background: #e2e8f0; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; }
        .pagination .page-link { border-radius: 6px; margin: 0 2px; color: var(--dark-audit); font-size: 0.8rem; }
        .pagination .page-item.active .page-link { background-color: var(--primary-blue); border-color: var(--primary-blue); color: white; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>

<nav class="navbar navbar-audit navbar-dark mb-4 no-print">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard_pimpinan">
            <i class="bi bi-shield-shaded me-2 text-primary"></i> AUDIT LOG
        </a>
        <a href="dashboard_pimpinan" class="btn btn-sm btn-outline-light rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
</nav>

<div class="container-fluid px-md-5 pb-5">
    <div class="row mb-4 align-items-center">
        <div class="col-sm-8 text-center text-sm-start">
            <h3 class="fw-bold mb-1">Rekam Jejak Aktivitas</h3>
            <p class="text-muted small">Menampilkan riwayat transaksi dan pengiriman OTP sistem secara real-time.</p>
        </div>
        <div class="col-sm-4 text-center text-sm-end no-print">
            <button onclick="window.print()" class="btn btn-white border btn-sm px-4 rounded-pill shadow-sm bg-white">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <div class="card card-log border-0 shadow-sm mb-4 no-print">
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted">Cari Nama Petugas</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search_nama" class="form-control border-start-0" placeholder="Ketik nama..." value="<?= htmlspecialchars($search_nama) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Filter Tanggal</label>
                    <input type="date" name="filter_tgl" class="form-control form-control-sm" value="<?= $filter_tgl ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill">Terapkan</button>
                    <a href="log_aktivitas" class="btn btn-light btn-sm w-100 rounded-pill border text-muted">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-log">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Waktu & Tanggal</th>
                            <th>Nama Petugas</th>
                            <th>Aktivitas</th>
                            <th>IP & Perangkat</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark small"><?= date('H:i:s', strtotime($row['waktu'])) ?> WIT</div>
                                    <div class="text-muted" style="font-size: 0.65rem;"><?= date('d F Y', strtotime($row['waktu'])) ?></div>
                                </td>
                                    <td><span class="fw-semibold text-dark small"><?= htmlspecialchars($row['nama_user'] ?? 'Sistem') ?></span></td>                                <td>
                                    <span class="badge <?= getBadgeColor($row['aktivitas']) ?> rounded-pill px-2 py-1 fw-medium" style="font-size: 0.65rem;">
                                        <?= strtoupper($row['aktivitas']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="ip-address w-fit mb-1" style="width: fit-content;"><?= $row['ip_address'] ?></span>
                                        <span class="text-muted text-truncate" style="font-size: 0.7rem; max-width: 180px;">
                                            <i class="bi <?= getDeviceIcon($row['device'] ?? '') ?> me-1"></i>
                                            <?= htmlspecialchars($row['device'] ?? 'Unknown') ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="text-center pe-4 text-success"><i class="bi bi-check-circle-fill"></i></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted small">Tidak ada riwayat aktivitas yang ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_data > $limit): ?>
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center p-3 border-top no-print gap-3">
                <div class="small text-muted text-center text-sm-start">
                    Menampilkan <b><?= ($offset + 1) ?></b> - <b><?= min($offset + $limit, $total_data) ?></b> dari <b><?= $total_data ?></b> data
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?halaman=<?= $page - 1 ?>&search_nama=<?= $search_nama ?>&filter_tgl=<?= $filter_tgl ?>"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        <?php 
                        $start = max(1, $page - 2); $end = min($total_halaman, $page + 2);
                        for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                <a class="page-link" href="?halaman=<?= $i ?>&search_nama=<?= $search_nama ?>&filter_tgl=<?= $filter_tgl ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_halaman) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?halaman=<?= $page + 1 ?>&search_nama=<?= $search_nama ?>&filter_tgl=<?= $filter_tgl ?>"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>