<?php
include 'cek_sesi.php';

if ($_SESSION['role'] !== 'pimpinan') {
    header("Location: index");
    exit();
}
$tahun_pilihan = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$data_kejadian = array_fill(1, 12, 0);
$q_kejadian = $conn->query("SELECT MONTH(tanggal) as bulan, COUNT(*) as total 
                            FROM laporan_kejadian 
                            WHERE YEAR(tanggal) = '$tahun_pilihan' 
                            GROUP BY MONTH(tanggal)");
while($row = $q_kejadian->fetch_assoc()) { $data_kejadian[$row['bulan']] = $row['total']; }

$data_sitaan = array_fill(1, 12, 0);
$q_sitaan = $conn->query("SELECT MONTH(p.tanggal) as bulan, SUM(b.jumlah) as total 
                          FROM barang_sitaan b
                          JOIN penggeledahan p ON b.penggeledahan_id = p.id
                          WHERE YEAR(p.tanggal) = '$tahun_pilihan' 
                          GROUP BY MONTH(p.tanggal)");
while($row = $q_sitaan->fetch_assoc()) { $data_sitaan[$row['bulan']] = $row['total']; }

$labels = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index"><i class="bi bi-arrow-left"></i> Analisis Kamtib Tahunan</a>
        <form class="d-flex" method="GET">
            <select name="tahun" class="form-select form-select-sm me-2">
                <?php for($t=2024; $t<=2026; $t++): ?>
                    <option value="<?= $t ?>" <?= ($t == $tahun_pilihan) ? 'selected' : '' ?>><?= $t ?></option>
                <?php endfor; ?>
            </select>
            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
        </form>
    </div>
</nav>
<div class="container d-flex justify-content-between align-items-center">
    <a class="navbar-brand fw-bold" href="index"><i class="bi bi-arrow-left"></i> Analisis Kamtib Tahunan</a>
    
    <div class="d-flex">
        <form class="d-flex me-2" method="GET">
            <select name="tahun" class="form-select form-select-sm me-1">
                <option value="2025">2025</option>
                <option value="2026" selected>2026</option>
            </select>
            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
        </form>
        
        <a href="export_statistik?tahun=<?= $tahun_pilihan ?>" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-excel"></i> Export ke Excel
        </a>
    </div>
</div>
<div class="container pb-5">
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="bi bi-bar-chart-line text-primary me-2"></i> Perbandingan Laporan & Sitaan Tahun <?= $tahun_pilihan ?>
                </div>
                <div class="card-body">
                    <div style="height: 400px;">
                        <canvas id="chartTahunan"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">Tabel Data Bulanan</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bulan</th>
                                <th class="text-center">Laporan Kejadian</th>
                                <th class="text-center">Jumlah Barang Sitaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($labels as $index => $nama_bulan): $m = $index + 1; ?>
                            <tr>
                                <td><?= $nama_bulan ?></td>
                                <td class="text-center"><?= $data_kejadian[$m] ?></td>
                                <td class="text-center"><?= $data_sitaan[$m] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('chartTahunan').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [
                {
                    label: 'Laporan Kejadian',
                    data: <?= json_encode(array_values($data_kejadian)) ?>,
                    backgroundColor: 'rgba(13, 110, 253, 0.7)',
                    borderColor: 'rgb(13, 110, 253)',
                    borderWidth: 1
                },
                {
                    label: 'Barang Sitaan',
                    data: <?= json_encode(array_values($data_sitaan)) ?>,
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgb(220, 53, 69)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: {
                legend: { position: 'top' }
            }
        }
    });
</script>

</body>
</html>