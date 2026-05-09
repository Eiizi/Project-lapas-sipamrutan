<?php
include 'cek_sesi.php';

// Ambil tahun dari parameter URL
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Memberitahu browser bahwa ini adalah file Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Kamtib_Ambon_$tahun.xls");

// Ambil data (Logika sama dengan statistik tahunan)
$data_kejadian = array_fill(1, 12, 0);
$q_kejadian = $conn->query("SELECT MONTH(tanggal) as bulan, COUNT(*) as total FROM laporan_kejadian WHERE YEAR(tanggal) = '$tahun' GROUP BY MONTH(tanggal)");
while($row = $q_kejadian->fetch_assoc()) { $data_kejadian[$row['bulan']] = $row['total']; }

$data_sitaan = array_fill(1, 12, 0);
$q_sitaan = $conn->query("SELECT MONTH(p.tanggal) as bulan, SUM(b.jumlah) as total FROM barang_sitaan b JOIN penggeledahan p ON b.penggeledahan_id = p.id WHERE YEAR(p.tanggal) = '$tahun' GROUP BY MONTH(p.tanggal)");
while($row = $q_sitaan->fetch_assoc()) { $data_sitaan[$row['bulan']] = $row['total']; }

$labels = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
?>

<table border="1">
    <tr>
        <th colspan="3" style="font-size: 14pt; font-weight: bold;">REKAPITULASI STATISTIK KEAMANAN DAN KETERTIBAN</th>
    </tr>
    <tr>
        <th colspan="3" style="font-size: 12pt;">RUTAN KELAS IIA AMBON - TAHUN <?= $tahun ?></th>
    </tr>
    <tr></tr> <tr style="background-color: #cccccc; font-weight: bold;">
        <th>BULAN</th>
        <th>LAPORAN KEJADIAN</th>
        <th>JUMLAH BARANG SITAAN</th>
    </tr>
    <?php foreach($labels as $index => $nama_bulan): $m = $index + 1; ?>
    <tr>
        <td><?= $nama_bulan ?></td>
        <td align="center"><?= $data_kejadian[$m] ?></td>
        <td align="center"><?= $data_sitaan[$m] ?></td>
    </tr>
    <?php endforeach; ?>
    <tr style="font-weight: bold; background-color: #eeeeee;">
        <td>TOTAL TAHUNAN</td>
        <td align="center"><?= array_sum($data_kejadian) ?></td>
        <td align="center"><?= array_sum($data_sitaan) ?></td>
    </tr>
</table>