<?php
if (isset($_POST['sahkan_bulan'])) {
    $bulan = $_POST['bulan'];
    $tahun = $_POST['tahun'];
    $conn->query("UPDATE buku_mutasi SET status_sah='Sah' WHERE MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");
    echo "<div class='alert alert-info'>Seluruh Laporan Bulan $bulan/$tahun telah disahkan secara kolektif.</div>";
}
?>