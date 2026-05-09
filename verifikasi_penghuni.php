<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=penghuni';</script>";
    exit();
}

$stmt_utama = $conn->prepare("SELECT * FROM penghuni_laporan WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$result = $stmt_utama->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data ID $id_laporan tidak ditemukan!'); window.location='rekap_laporan?type=penghuni';</script>";
    exit();
}
$data = $result->fetch_assoc();

$detail = [];
$stmt_d = $conn->prepare("SELECT * FROM penghuni_detail WHERE laporan_id = ?");
$stmt_d->bind_param("i", $id_laporan);
$stmt_d->execute();
$res_d = $stmt_d->get_result();
while($row = $res_d->fetch_assoc()) {
    // Array Multi-Dimensi: blok -> list of rows
    $detail[$row['blok']][] = $row;
}

function getPejabat($conn, $role) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['nama_lengkap'] : '..........................';
}
$nama_kpr = getPejabat($conn, 'KPR');

$valid_roles = ['KPR' => 'status_kpr'];

if (isset($_POST['verifikasi_laporan'])) {
    $role_pilihan = $_POST['role_verifikator'];
    $pass_input = $_POST['passphrase']; 
    $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
    $user_id = $_SESSION['id'];

    $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $u_data = $stmt_user->get_result()->fetch_assoc();

    if (password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
        $sql_update = "UPDATE penghuni_laporan SET $role_pilihan = 'Terverifikasi', status_sah = 'Sah' WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        $stmt_upd->bind_param("i", $id_laporan);
        
        if ($stmt_upd->execute()) {
            echo "<script>alert('Laporan Penghuni Berhasil Disahkan!'); window.location='verifikasi_penghuni?id=$id_laporan';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Passphrase atau Password Salah!');</script>";
    }
}

$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "VERIFIKASI DIGITAL SAH\nLaporan: Warga Binaan\nJabatan: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_WBP_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

// HELPER CETAK TABEL DINAMIS
function renderTableBlok($blokName, $kamars_or_rows, $detail, $type = 'normal') {
    $html = "<div style='font-size:11px; font-weight:bold; margin-top:5px;'>". ($type == 'normal' ? "BLOK $blokName" : $blokName) ."</div>";
    $html .= "<table class='table-laporan'>";
    
    // Header Khusus
    if($type == 'dapur') {
        $html .= "<thead><tr><th width='30%'>DAPUR</th><th width='25%'>JUMLAH</th><th width='45%'>WBP YANG BERADA<br>DI LUAR</th></tr></thead><tbody>";
    } else if($type == 'klinik') {
        $html .= "<thead><tr><th width='15%'>No</th><th width='45%'>KLINIK</th><th width='40%'>JUMLAH</th></tr></thead><tbody>";
    } else {
        $html .= "<thead><tr><th width='15%'>NO</th><th width='25%'>KAMAR</th><th width='30%'>JUMLAH</th><th width='30%'>WBP YANG<br>BERADA DI LUAR</th></tr></thead><tbody>";
    }
    
    $totDalam = 0; $totLuar = 0; $no = 1;
    
    if ($type == 'normal') {
        // Blok Standar (Menggunakan Kamar Fixed I, II, III dst)
        // Cari data berdasarkan nama kamar
        foreach($kamars_or_rows as $k) {
            $dalam = 0; $luar = 0;
            if(isset($detail[$blokName])) {
                foreach($detail[$blokName] as $row) {
                    if($row['kamar'] == $k) { $dalam = $row['jumlah_dalam']; $luar = $row['jumlah_luar']; break; }
                }
            }
            $totDalam += $dalam; $totLuar += $luar;
            $html .= "<tr><td align='center'>".$no++."</td><td align='center'>$k</td><td align='center'><b>$dalam</b> Orang</td><td align='center'><b>$luar</b> Orang</td></tr>";
        }
    } else {
        // Blok Dinamis (Dapur & Klinik), render sesuai baris di database
        foreach($kamars_or_rows as $row) {
            $dalam = $row['jumlah_dalam'];
            $luar = $row['jumlah_luar'];
            $nama_kamar = $row['kamar'] ?: '-';
            $totDalam += $dalam; $totLuar += $luar;
            
            $html .= "<tr>";
            if($type == 'dapur') {
                $html .= "<td align='center'>$nama_kamar</td>"; 
                $html .= "<td align='center'><b>$dalam</b> Orang</td>";
                $html .= "<td align='center'><b>$luar</b> Orang</td>";
            } else if($type == 'klinik') {
                $html .= "<td align='center'>".$no++."</td>";
                $html .= "<td align='center'>$nama_kamar</td>";
                $html .= "<td align='center'><b>$dalam</b> Orang</td>";
            }
            $html .= "</tr>";
        }
    }
    
    // Baris Jumlah
    if($type == 'dapur') {
        $html .= "<tr class='bg-light fw-bold'><td align='center'>JUMLAH</td><td align='center'>$totDalam Orang</td><td align='center'>$totLuar Orang</td></tr>";
    } else if($type == 'normal') {
        $html .= "<tr class='bg-light fw-bold'><td colspan='2' align='center'>JUMLAH</td><td align='center'>$totDalam Orang</td><td align='center'>$totLuar Orang</td></tr>";
    }
    
    $html .= "</tbody></table>";
    return ['html' => $html, 'dalam' => $totDalam, 'luar' => $totLuar];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review WBP ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-align: center; margin-bottom: 20px; font-weight: bold; text-decoration: underline; font-size: 16px; }
        .info-header { font-size: 12px; margin-bottom: 15px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 10px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 4px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; }
        .stamp-box { height: 140px; padding: 5px; text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; }
        .rekap-box { border: 1px solid black; padding: 10px; font-size: 11px; }
        @media print { body { background: none; } .paper { margin: 0; width: 100%; box-shadow: none; padding: 10mm; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=penghuni" class="btn text-white" style="background-color: #1a237e;">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    <div class="kop-surat">DAFTAR JUMLAH PENGHUNI</div>
    
    <table class="table-borderless info-header w-100">
        <tr><td width="15%">Hari / Tanggal</td><td width="2%">:</td><td><?= strtoupper($data['hari']) ?>, <?= date('d F Y', strtotime($data['tanggal'])) ?></td></tr>
        <tr><td>Jam</td><td>:</td><td><?= htmlspecialchars($data['waktu_periksa']) ?></td></tr>
        <tr>
            <td class="align-top">Diperiksa</td><td class="align-top">:</td>
            <td>1. <?= htmlspecialchars($data['petugas_1']) ?><br>2. <?= htmlspecialchars($data['petugas_2'] ?: '-') ?></td>
        </tr>
    </table>

    <div class="row">
        <div class="col-6 pe-2">
            <?php 
            $resA = renderTableBlok('ANGGREK', ['I', 'II', 'III', 'IV', 'V'], $detail, 'normal'); echo $resA['html'];
            $resC = renderTableBlok('CEMPAKA', ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'], $detail, 'normal'); echo $resC['html'];
            $resE = renderTableBlok('EDELWEIS', ['I', 'II', 'III', 'SEL'], $detail, 'normal'); echo $resE['html'];
            
            // Tarik Data Dapur Dinamis
            $rows_dapur = isset($detail['DAPUR']) ? $detail['DAPUR'] : [['kamar'=>'-', 'jumlah_dalam'=>0, 'jumlah_luar'=>0]];
            $resDap = renderTableBlok('DAPUR', $rows_dapur, $detail, 'dapur'); echo $resDap['html'];
            ?>
            
            <div class="rekap-box mt-2">
                <b>JUMLAH WBP DI DALAM</b>
                <table class="table-borderless w-100 mt-1">
                    <tr><td width="40%">Blok Anggrek</td><td width="10%">:</td><td><b><?= $resA['dalam'] ?></b> Orang</td></tr>
                    <tr><td>Blok Bougenvil</td><td>:</td><td><b><?= isset($detail['BOUGENVILE']) ? array_sum(array_column($detail['BOUGENVILE'], 'jumlah_dalam')) : 0 ?></b> Orang</td></tr>
                    <tr><td>Blok Cempaka</td><td>:</td><td><b><?= $resC['dalam'] ?></b> Orang</td></tr>
                    <tr><td>Blok Dahlia</td><td>:</td><td><b><?= isset($detail['DAHLIA']) ? array_sum(array_column($detail['DAHLIA'], 'jumlah_dalam')) : 0 ?></b> Orang</td></tr>
                    <tr><td>Blok Edelweis</td><td>:</td><td><b><?= $resE['dalam'] ?></b> Orang</td></tr>
                    <tr><td>Dapur</td><td>:</td><td><b><?= $resDap['dalam'] ?></b> Orang</td></tr>
                    <tr><td>Klinik</td><td>:</td><td><b><?= isset($detail['KLINIK']) ? array_sum(array_column($detail['KLINIK'], 'jumlah_dalam')) : 0 ?></b> Orang</td></tr>
                    <tr class="fw-bold border-top"><td>JUMLAH TOTAL</td><td>:</td><td><?= $data['total_dalam'] ?> Orang</td></tr>
                </table>
            </div>
        </div>

        <div class="col-6 ps-2">
            <?php 
            $resB = renderTableBlok('BOUGENVILE', ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'], $detail, 'normal'); echo $resB['html'];
            $resD = renderTableBlok('DAHLIA', ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'], $detail, 'normal'); echo $resD['html'];
            
            // Tarik Data Klinik Dinamis
            $rows_klinik = isset($detail['KLINIK']) ? $detail['KLINIK'] : [['kamar'=>'-', 'jumlah_dalam'=>0, 'jumlah_luar'=>0]];
            $resKli = renderTableBlok('KLINIK', $rows_klinik, $detail, 'klinik'); echo $resKli['html'];
            ?>

            <div class="rekap-box mt-2 border-0 p-0">
                <table class="table-borderless w-100 mb-2">
                    <tr><td colspan="3"><b>WBP yang berada di luar</b></td></tr>
                    <tr><td width="30%">Blok A</td><td width="5%">:</td><td><b><?= $resA['luar'] ?></b> Orang</td></tr>
                    <tr><td>Blok B</td><td>:</td><td><b><?= $resB['luar'] ?></b> Orang</td></tr>
                    <tr><td>Blok C</td><td>:</td><td><b><?= $resC['luar'] ?></b> Orang</td></tr>
                    <tr><td>Blok D</td><td>:</td><td><b><?= $resD['luar'] ?></b> Orang</td></tr>
                    <tr><td>Blok E</td><td>:</td><td><b><?= $resE['luar'] ?></b> Orang</td></tr>
                    <tr class="fw-bold border-top"><td>JUMLAH</td><td>:</td><td><?= $data['total_luar'] ?> Orang</td></tr>
                </table>
                <table class="table-borderless w-100 mb-2">
                    <tr><td width="30%">Tahanan</td><td width="5%">:</td><td><b><?= $data['total_tahanan'] ?></b> Orang</td></tr>
                    <tr><td>Napi</td><td>:</td><td><b><?= $data['total_napi'] ?></b> Orang</td></tr>
                    <tr class="fw-bold border-top"><td>JUMLAH TOTAL</td><td>:</td><td><?= $data['total_semua'] ?> Orang</td></tr>
                </table>
                
                <b>KETERANGAN:</b>
                <div class="border-bottom border-danger text-danger mt-1" style="min-height: 40px;">
                    <?= nl2br(htmlspecialchars($data['keterangan_situasi'] ?: '-')) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4 justify-content-between">
        <div class="col-5 text-center">
            <div class="stamp-box border-0">
                <span class="d-block mb-1">&nbsp;</span>
                <b>Diteliti / diperiksa oleh<br>Ka. KPR</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($nama_kpr) ?></span></b>
            </div>
        </div>
        <div class="col-5 text-center">
            <div class="stamp-box border-0">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b><br>Yang Memeriksa</b>
                <div><i class="bi bi-qr-code" style="font-size: 3rem; color: #1a237e;"></i><br><span class="fw-bold" style="font-size: 9px; color: #1a237e;">DIGITAL SIGNED</span></div>
                <b><span class="text-decoration-underline"><?= strtoupper($data['petugas_1']) ?></span></b>
            </div>
        </div>
    </div>

    <?php 
    $my_role_key = $valid_roles[$_SESSION['role']] ?? null;
    if ($my_role_key && $data[$my_role_key] != 'Terverifikasi' && $data[$my_role_key] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2" style="color: #1a237e;">OTORISASI LAPORAN: <?= strtoupper($_SESSION['role']) ?></h6>
            <input type="hidden" name="role_verifikator" value="<?= $my_role_key ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control" style="border-color: #1a237e;" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn text-white fw-bold" style="background-color: #1a237e;">SAHKAN SEKARANG</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('btnVerifikasi')?.addEventListener('click', function() {
    let ps = document.getElementById('passphraseField').value;
    if(!ps) return Swal.fire('Error', 'Passphrase wajib diisi!', 'error');

    Swal.fire({
        title: 'Konfirmasi Sahkah Laporan?',
        text: 'Masukkan Password Akun Anda untuk Verifikasi Final:',
        input: 'password',
        showCancelButton: true,
        confirmButtonColor: '#1a237e',
        confirmButtonText: 'Sahkan Laporan',
        preConfirm: (password) => {
            if (!password) Swal.showValidationMessage('Password Akun wajib diisi!');
            return password;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.getElementById('formVerifikasiLaporan');
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = 'password_verifikasi_final'; i.value = result.value;
            f.appendChild(i); f.submit();
        }
    });
});
</script>
</body>
</html>