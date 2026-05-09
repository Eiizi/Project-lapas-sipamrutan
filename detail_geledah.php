<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
require_once 'temp_qr/generate_qr_lokal.php'; 

$id = $_GET['id'] ?? '';
$query = "SELECT * FROM penggeledahan WHERE id = '$id'";
$result = $conn->query($query);
$row = $result->fetch_assoc();

if (!$row) {
    echo "<script>alert('Data penggeledahan tidak ditemukan!'); window.location='rekap_geledah';</script>";
    exit();
}

$file_koma = "QR_GELEDAH_" . $id . "_koma";
$file_kpr  = "QR_GELEDAH_" . $id . "_kpr";
$file_karutan = "QR_GELEDAH_" . $id . "_karutan";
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
        body { background-color: #f8f9fa; font-family: 'Times New Roman', Times, serif; }
        .paper { background: white; padding: 50px; border: 1px solid #ccc; max-width: 900px; margin: 30px auto; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .kop-surat { border-bottom: 3px double #000; margin-bottom: 20px; text-align: center; }
        .ttd-box { text-align: center; font-size: 13px; }
        .qr-img { width: 115px; height: 115px; margin: 5px 0; border: 1px solid #f0f0f0; }
        @media print { .no-print { display: none; } .paper { border: none; box-shadow: none; margin: 0; width: 100%; max-width: 100%; } }
    </style>
</head>
<body>

<div class="container no-print mt-4 text-center">
    <a href="rekap_geledah" class="btn btn-secondary btn-sm rounded-pill px-3"><i class="bi bi-arrow-left"></i> Kembali</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-3"><i class="bi bi-printer"></i> Cetak Laporan</button>
</div>

<div class="paper">
    <div class="kop-surat pb-3">
        <h6 class="mb-0">KEMENTERIAN HUKUM DAN HAK ASASI MANUSIA RI</h6>
        <h6 class="mb-0">KANTOR WILAYAH MALUKU</h6>
        <h5 class="fw-bold">RUMAH TAHANAN NEGARA KELAS IIA AMBON</h5>
        <small>Jl. Laksdya Leo Wattimena, Ambon, Maluku</small>
    </div>

    <h5 class="text-center fw-bold text-uppercase mt-4 mb-4" style="text-decoration: underline;">LAPORAN HASIL PENGGELEDAHAN</h5>

    <table class="table table-sm table-borderless mt-3">
        <tr>
            <td width="25%">HARI / TANGGAL</td>
            <td width="2%">:</td>
            <td><?= date('l, d/m/Y', strtotime($row['tanggal'])) ?></td>
        </tr>
        <tr>
            <td>WAKTU</td>
            <td>:</td>
            <td><?= $row['waktu'] ?> WIT</td>
        </tr>
        <tr>
            <td>LOKASI / BLOK</td>
            <td>:</td>
            <td class="fw-bold"><?= strtoupper($row['lokasi_geledah']) ?></td>
        </tr>
        <tr>
            <td>JENIS GELEDAH</td>
            <td>:</td>
            <td><?= $row['jenis_geledah'] ?></td>
        </tr>
        <tr>
            <td>PETUGAS PELAKSANA</td>
            <td>:</td>
            <td><?= $row['nama_petugas'] ?></td>
        </tr>
        <tr><td colspan="3"><hr></td></tr>
        <tr>
            <td colspan="3">
                <p class="fw-bold mb-1">HASIL TEMUAN / KETERANGAN:</p>
                <div class="p-3 border rounded bg-light">
                    <?= !empty($row['keterangan']) ? nl2br($row['keterangan']) : '<em>Tidak ditemukan barang terlarang.</em>' ?>
                </div>
            </td>
        </tr>
    </table>

    <div class="row mt-5">
        <div class="col-4 ttd-box">
            <p class="fw-bold mb-0">KOMANDAN JAGA</p>
            <p class="small text-muted mb-1">(YANG MENERIMA)</p>
            <div style="min-height: 140px;">
                <?php if($row['status_koma'] == 'Terverifikasi'): ?>
                    <?php 
                        $txt_koma = "Hasil geledah lokasi " . $row['lokasi_geledah'] . " diverifikasi Komandan Jaga pada " . $row['tanggal'];
                        $img_koma = tampilkanQR($txt_koma, $file_koma);
                    ?>
                    <img src="<?= $img_koma ?>" class="qr-img">
                    <br><small class="text-primary fw-bold">DIGITAL SIGNED</small>
                <?php else: ?>
                    <p class="text-danger mt-5 small"><em>Belum Verifikasi</em></p>
                <?php endif; ?>
            </div>
            <p class="mt-2 fw-bold">MUHAMAD NASIR ASBI</p>
        </div>

        <div class="col-4 ttd-box">
            <p class="fw-bold mb-0">DIPERIKSA OLEH</p>
            <p class="small text-muted mb-1">KA. KPR</p>
            <div style="min-height: 140px;">
                <?php if($row['status_kpr'] == 'Terverifikasi'): ?>
                    <?php 
                        $txt_kpr = "Hasil geledah lokasi " . $row['lokasi_geledah'] . " diperiksa oleh Ka. KPR";
                        $img_kpr = tampilkanQR($txt_kpr, $file_kpr);
                    ?>
                    <img src="<?= $img_kpr ?>" class="qr-img">
                    <br><small class="text-primary fw-bold">DIGITAL SIGNED</small>
                <?php else: ?>
                    <p class="text-danger mt-5 small"><em>Belum Verifikasi</em></p>
                <?php endif; ?>
            </div>
            <p class="mt-2 fw-bold">SINTIA TEHUPELASURY</p>
        </div>

        <div class="col-4 ttd-box">
            <p class="fw-bold mb-0">MENGETAHUI</p>
            <p class="small text-muted mb-1">KEPALA RUTAN</p>
            <div style="min-height: 140px;">
                <?php if($row['status_sah'] == 'Selesai' || $row['status_karutan'] == 'Sah'): ?>
                    <?php 
                        $txt_final = "Laporan Penggeledahan DISAHKAN oleh Kepala Rutan Ambon. Pejabat: " . ($row['disahkan_oleh'] ?? 'Karutan');
                        $img_final = tampilkanQR($txt_final, $file_karutan);
                    ?>
                    <img src="<?= $img_final ?>" class="qr-img">
                    <br><small class="text-success fw-bold">TELAH DISAHKAN</small>
                <?php else: ?>
                    <p class="text-danger mt-5 small"><em>Belum Disahkan</em></p>
                <?php endif; ?>
            </div>
            <p class="mt-2 fw-bold"><?= !empty($row['disahkan_oleh']) ? $row['disahkan_oleh'] : 'MUHAMAD NASIR ASBI' ?></p>
        </div>
    </div>
</div>

</body>
</html>