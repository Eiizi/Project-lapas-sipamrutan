<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

$id = $_GET['id'];
$role = $_SESSION['role'];

$query = "SELECT * FROM laporan_kejadian WHERE id = '$id'";
$data = $conn->query($query)->fetch_assoc();

if (!$data) {
    echo "<script>alert('Laporan tidak ditemukan!'); window.location='daftar_verifikasi';</script>";
    exit();
}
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
        .paper { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .kop-surat { border-bottom: 3px double #000; margin-bottom: 20px; }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between mb-3">
                <a href="daftar_verifikasi" class="btn btn-secondary rounded-pill"><i class="bi bi-arrow-left"></i> Kembali</a>
                <h5 class="fw-bold">Status: <span class="badge bg-warning text-dark">Menunggu Verifikasi <?= $role ?></span></h5>
            </div>

            <div class="paper">
                <div class="kop-surat text-center pb-3">
                    <h5 class="mb-0 fw-bold">KEMENTERIAN HUKUM DAN HAM RI</h5>
                    <h6 class="mb-0">KANTOR WILAYAH MALUKU</h6>
                    <h5 class="fw-bold">RUTAN KELAS IIA AMBON</h5>
                </div>

                <h4 class="text-center fw-bold text-uppercase mb-4">LAPORAN ATENSI KEJADIAN</h4>

                <table class="table table-borderless">
                    <tr>
                        <td width="30%">JUDUL KEJADIAN</td>
                        <td width="5%">:</td>
                        <td class="fw-bold"><?= strtoupper($data['judul_kejadian']) ?></td>
                    </tr>
                    <tr>
                        <td>TANGGAL KEJADIAN</td>
                        <td>:</td>
                        <td><?= date('d F Y', strtotime($data['tanggal'])) ?></td>
                    </tr>
                    <tr>
                        <td>KATEGORI/TINGKAT</td>
                        <td>:</td>
                        <td><span class="badge bg-danger"><?= $data['kategori'] ?></span></td>
                    </tr>
                    <tr>
                        <td colspan="3"><hr></td>
                    </tr>
                    <tr>
                        <td colspan="3">
                            <label class="fw-bold mb-2">URAIAN KRONOLOGI:</label>
                            <p class="text-justify" style="line-height: 1.6;"><?= nl2br($data['kronologi']) ?></p>
                        </td>
                    </tr>
                </table>

                <div class="alert alert-info mt-4">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-shield-lock-fill fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold">Konfirmasi Pengesahan</h6>
                            <small>Gunakan Password Akun Anda untuk menandatangani laporan ini secara digital.</small>
                        </div>
                    </div>
                    <form action="proses_sah_kejadian" method="POST" class="mt-3">
                        <input type="hidden" name="id_laporan" value="<?= $id ?>">
                        <div class="input-group">
                            <input type="password" name="password_verif" class="form-control" placeholder="Masukkan Password Anda..." required>
                            <button type="submit" name="btn_sah" class="btn btn-primary fw-bold">SAHKAN SEKARANG</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>