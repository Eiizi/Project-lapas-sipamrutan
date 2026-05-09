<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

// 1. GEMBOK ID
$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=karupam';</script>";
    exit();
}

// 2. Ambil Data Utama Karupam
$stmt_utama = $conn->prepare("SELECT * FROM laporan_karupam WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$result = $stmt_utama->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data laporan tidak ditemukan!'); window.location='rekap_laporan?type=karupam';</script>";
    exit();
}
$data = $result->fetch_assoc();

// 3. Mapping Role Pengesah
$valid_roles = [
    'Komandan Jaga' => ['status' => 'status_penerima', 'nama_kolom' => 'nama_pengesah_penerima'],
    'KPR'           => ['status' => 'status_kpr', 'nama_kolom' => 'nama_pengesah_kpr'],
    'Karutan'       => ['status' => 'status_karutan', 'nama_kolom' => 'nama_pengesah_karutan']
];

// 4. PROSES VERIFIKASI DIGITAL
if (isset($_POST['verifikasi_laporan'])) {
    $my_role_map = $valid_roles[$_SESSION['role']];
    $kolom_status = $my_role_map['status'];
    $kolom_nama   = $my_role_map['nama_kolom'];

    $pass_input = $_POST['passphrase']; 
    $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
    $user_id = $_SESSION['id'];
    $nama_user_login = $_SESSION['nama']; 

    $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $u_data = $stmt_user->get_result()->fetch_assoc();

    if (password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
        
        $sql_update = "UPDATE laporan_karupam SET $kolom_status = 'Terverifikasi', $kolom_nama = ? WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        if (!$stmt_upd) die("<script>alert('Gagal query: " . addslashes($conn->error) . "'); window.history.back();</script>");

        $stmt_upd->bind_param("si", $nama_user_login, $id_laporan);
        
        if ($stmt_upd->execute()) {
            // Jika Karutan ACC, status keseluruhan SAH
            if ($_SESSION['role'] == 'Karutan') {
                $conn->query("UPDATE laporan_karupam SET status_sah = 'Sah' WHERE id = $id_laporan");
            }
            echo "<script>alert('Laporan Karupam Berhasil Disahkan!'); window.location='verifikasi_karupam?id=$id_laporan';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Passphrase atau Password Akun Salah!');</script>";
    }
}

// 5. Generator QR Code
$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "SAH\nKarupam\nJabatan: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_KARUPAM_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

// 6. Fungsi Helper NIP
function getNipByName($conn, $nama_lengkap) {
    $stmt = $conn->prepare("SELECT nip FROM users WHERE nama_lengkap = ? LIMIT 1");
    $stmt->bind_param("s", $nama_lengkap);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) { $row = $res->fetch_assoc(); return !empty($row['nip']) ? $row['nip'] : '-'; }
    return '-';
}

function getPejabatDetail($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap, nip FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) { $row = $res->fetch_assoc(); return ['nama' => $row['nama_lengkap'], 'nip' => !empty($row['nip']) ? $row['nip'] : '-']; }
    return ['nama' => 'PEJABAT BERWENANG', 'nip' => '-'];
}

// 7. TRIPLE CHECK LOGIC
// PENYUSUN (Penyerah)
$nama_penyerah = $data['nama_karupam'];

// PENERIMA (Komandan Jaga)
$nama_penerima = !empty($data['nama_pengesah_penerima']) ? $data['nama_pengesah_penerima'] : 
                 (($data['status_penerima'] == 'Terverifikasi' || $data['status_penerima'] == 'Sah') ? getPejabatDetail($conn, 'Komandan Jaga')['nama'] : '==========================');

// KPR
$kpr_det = getPejabatDetail($conn, 'KPR');
$nama_kpr = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
            (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? $kpr_det['nama'] : '==========================');
$nip_kpr = ($nama_kpr != '==========================') ? getNipByName($conn, $nama_kpr) : '........................';

// KARUTAN
$karutan_det = getPejabatDetail($conn, 'Karutan');
$nama_karutan = !empty($data['nama_pengesah_karutan']) ? $data['nama_pengesah_karutan'] : 
                (($data['status_karutan'] == 'Terverifikasi' || $data['status_karutan'] == 'Sah') ? $karutan_det['nama'] : '==========================');
$nip_karutan = ($nama_karutan != '==========================') ? getNipByName($conn, $nama_karutan) : '........................';

$total_tahan_aw = $data['awal_luar_tahan_pn'] + $data['awal_luar_tahan_pengalihan'] + $data['awal_luar_tahan_rekon'] + $data['awal_luar_tahan_rsu'] + $data['awal_luar_tahan_dls'];


$total_tahan_ak = $data['akhir_luar_tahan_rs'] + $data['akhir_luar_tahan_polda'] + $data['akhir_luar_tahan_polres'] + $data['akhir_luar_tahan_bnn'] + $data['akhir_luar_tahan_polsek'] + $data['akhir_luar_tahan_ditnar'] + $data['akhir_luar_tahan_sidang'];


$grand_total_ak = ($data['akhir_dalam_napi'] + $data['akhir_dalam_tahan'] + $data['akhir_dalam_titip']) + ($data['akhir_luar_napi'] + $total_tahan_ak);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Karupam ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 12mm 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-transform: uppercase; margin-bottom: 15px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 4px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; vertical-align: middle;}
        .section-title { font-weight: bold; text-decoration: underline; font-size: 13px; margin-top: 10px; margin-bottom: 5px; }
        .paragraf { font-size: 13px; text-align: justify; line-height: 1.5; margin-bottom: 10px; }
        .stamp-box { text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; height: 160px; }
        .page-break { page-break-after: always; margin-bottom: 20px; }
        @media print { body { background: none; } .paper { margin: 0; box-shadow: none; border: none; } .d-print-none { display: none !important; } .page-break { box-shadow: none; margin: 0; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=karupam" class="btn text-white fw-bold" style="background-color: #b71c1c;">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper page-break">
    <div class="kop-surat">
        <h5 class="fw-bold mb-1" style="text-decoration: underline; font-size: 16px;">PELAPORAN SERAH TERIMA REGU PENGAMANAN : <?= $data['regu_jaga'] ?></h5>
        <h6 class="mb-0 fw-normal" style="font-size: 14px;">HARI : <?= strtoupper($data['hari']) ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; TANGGAL : <?= date('d-m-Y', strtotime($data['tanggal'])) ?></h6>
    </div>

    <div class="section-title">I. AWAL MENJALANKAN TUGAS.</div>
    <div class="paragraf" style="text-indent: 30px;">
        Pada hari ini <b><?= $data['hari'] ?></b> tanggal <b><?= date('d-m-Y', strtotime($data['tanggal'])) ?></b> Mulai jam <b><?= date('H:i', strtotime($data['jam_mulai'])) ?> WIT</b>, kami Regu Pengamanan <b><?= strtoupper($data['regu_jaga']) ?></b> Telah menerima dan melaksanakan tugas Pengamanan Rutan Kelas IIA Ambon. Berikut barang inventaris dibawah pimpinan KEPALA REGU PENGAMANAN a.n : <b><?= strtoupper($data['nama_karupam']) ?></b> dengan hasil sebagaimana tertera di bawah ini :
    </div>

    <div class="section-title">II. DAFTAR PETUGAS PENGAMANAN DAN TEMPAT TUGAS.</div>
    <table class="table-laporan">
        <thead>
            <tr><th rowspan="2" width="5%">NO</th><th rowspan="2" width="25%">NAMA PETUGAS</th><th colspan="2">MASUK</th><th colspan="2">PULANG</th><th rowspan="2" width="25%">TEMPAT TUGAS</th><th rowspan="2" width="15%">KET</th></tr>
            <tr><th width="8%">JAM</th><th width="7%">PRF</th><th width="8%">JAM</th><th width="7%">PRF</th></tr>
        </thead>
        <tbody>
            <?php
            $stmt_p = $conn->prepare("SELECT * FROM karupam_personel WHERE laporan_id = ?");
            $stmt_p->bind_param("i", $id_laporan); $stmt_p->execute(); $res_p = $stmt_p->get_result();
            if ($res_p->num_rows > 0) {
                $no = 1; while($p = $res_p->fetch_assoc()) {
                    echo "<tr><td align='center'>".$no++."</td><td class='fw-bold ps-1'>".strtoupper($p['nama_petugas'])."</td><td align='center'>".($p['jam_masuk'] ? date('H:i', strtotime($p['jam_masuk'])) : '-')."</td><td align='center'>v</td><td align='center'>".($p['jam_pulang'] ? date('H:i', strtotime($p['jam_pulang'])) : '-')."</td><td align='center'>v</td><td align='center'>".strtoupper($p['tempat_tugas'])."</td><td align='center'>".$p['ket']."</td></tr>";
                }
            }
            ?>
        </tbody>
    </table>

    <div class="section-title">III. JUMLAH NARAPIDANA / TAHANAN (HASIL APEL).</div>
    <div class="row" style="font-size: 13px;">
        <div class="col-5">
            <b>A. DI DALAM RUTAN :</b>
            <table border="0" width="100%" class="mt-1">
                <tr><td width="5%">1.</td><td width="45%">Narapidana</td><td>: <b><?= $data['awal_dalam_napi'] ?></b> orang.</td></tr>
                <tr><td>2.</td><td>Tahanan</td><td>: <b><?= $data['awal_dalam_tahan'] ?></b> orang.</td></tr>
                <tr><td>3.</td><td>Titipan</td><td>: <b><?= $data['awal_dalam_titip'] ?></b> orang.</td></tr>
                <tr><td colspan="2" class="fw-bold mt-2 d-block">Jumlah</td><td class="fw-bold border-top border-dark">: <?= ($data['awal_dalam_napi'] + $data['awal_dalam_tahan'] + $data['awal_dalam_titip']) ?> orang.</td></tr>
            </table>
        </div>
        <div class="col-7">
            <b>B. DI LUAR RUTAN :</b>
            <table border="0" width="100%" class="mt-1">
                <tr><td width="5%">1.</td><td width="35%">Narapidana</td><td>: <b><?= $data['awal_luar_napi'] ?></b> orang.</td></tr>
                <tr><td>2.</td><td colspan="2" class="fw-bold" style="text-decoration: underline;">Tahanan :</td></tr>
                <tr><td></td><td class="ps-3">a. Sidang PN</td><td>: <?= $data['awal_luar_tahan_pn'] ?> orang.</td></tr>
                <tr><td></td><td class="ps-3">b. Pengalihan</td><td>: <?= $data['awal_luar_tahan_pengalihan'] ?> orang.</td></tr>
                <tr><td></td><td class="ps-3">c. Rekonstruksi</td><td>: <?= $data['awal_luar_tahan_rekon'] ?> orang.</td></tr>
                <tr><td></td><td class="ps-3">d. RSU</td><td>: <?= $data['awal_luar_tahan_rsu'] ?> orang.</td></tr>
                <tr><td></td><td class="ps-3">e. DLS</td><td>: <?= $data['awal_luar_tahan_dls'] ?> orang.</td></tr>
                <tr><td colspan="2" class="fw-bold ps-3 mt-1 d-block">Jumlah Tahanan Luar</td><td class="fw-bold border-top border-dark">: <?= $total_tahan_aw ?> orang.</td></tr>
            </table>
        </div>
    </div>

    <div class="section-title">IV. BARANG INVENTARIS PENGAMANAN YANG DITERIMA.</div>
    <div class="row">
        <div class="col-6 pe-1">
            <table class="table-laporan">
                <thead><tr><th rowspan="2" width="5%">NO</th><th rowspan="2">NAMA BARANG</th><th colspan="4">JUMLAH</th><th rowspan="2" width="15%">KET</th></tr>
                <tr><th width="10%">AWAL</th><th width="10%">Baik</th><th width="10%">Rusak</th><th width="10%">Tmb/Krg</th></tr></thead>
                <tbody>
                    <?php
                    $stmt_i = $conn->prepare("SELECT * FROM karupam_inventaris WHERE laporan_id = ? LIMIT 15");
                    $stmt_i->bind_param("i", $id_laporan); $stmt_i->execute(); $res_i = $stmt_i->get_result();
                    $no = 1; while($i = $res_i->fetch_assoc()) {
                        echo "<tr><td align='center'>".$no++."</td><td>".$i['nama_barang']."</td><td align='center'>".$i['awal']."</td><td align='center'>".($i['kondisi_baik']=='V'?'V':'-')."</td><td align='center'>".($i['kondisi_rusak']=='V'?'V':'-')."</td><td align='center'>".$i['tambah_kurang']."</td><td>".$i['ket']."</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <div class="col-6 ps-1">
            <table class="table-laporan">
                <thead><tr><th rowspan="2">NAMA BARANG</th><th colspan="4">JUMLAH</th><th rowspan="2" width="15%">KET</th></tr>
                <tr><th width="10%">AWAL</th><th width="10%">Baik</th><th width="10%">Rusak</th><th width="10%">Tmb/Krg</th></tr></thead>
                <tbody>
                    <?php
                    $stmt_i2 = $conn->prepare("SELECT * FROM karupam_inventaris WHERE laporan_id = ? LIMIT 15 OFFSET 15");
                    $stmt_i2->bind_param("i", $id_laporan); $stmt_i2->execute(); $res_i2 = $stmt_i2->get_result();
                    while($i2 = $res_i2->fetch_assoc()) {
                        echo "<tr><td>".$i2['nama_barang']."</td><td align='center'>".$i2['awal']."</td><td align='center'>".($i2['kondisi_baik']=='V'?'V':'-')."</td><td align='center'>".($i2['kondisi_rusak']=='V'?'V':'-')."</td><td align='center'>".$i2['tambah_kurang']."</td><td>".$i2['ket']."</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="paper">
    <div class="section-title">V. URAIAN KEGIATAN SELAMA TUGAS.</div>
    <table class="table-laporan">
        <thead><tr><th colspan="2" width="12%">JAM</th><th rowspan="2">URAIAN PELAKSANAAN TUGAS</th></tr><tr><th width="6%">M</th><th width="6%">K</th></tr></thead>
        <tbody>
            <?php
            $stmt_u = $conn->prepare("SELECT * FROM karupam_uraian WHERE laporan_id = ? ORDER BY id ASC");
            $stmt_u->bind_param("i", $id_laporan); $stmt_u->execute(); $res_u = $stmt_u->get_result();
            while($u = $res_u->fetch_assoc()) {
                echo "<tr><td align='center'>".($u['jam_masuk']?date('H:i',strtotime($u['jam_masuk'])):'')."</td><td align='center'>".($u['jam_keluar']?date('H:i',strtotime($u['jam_keluar'])):'')."</td><td class='ps-2'>".nl2br(htmlspecialchars($u['uraian']))."</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div class="border border-dark p-2 mb-3" style="font-size: 13px;">
        <b>INSTRUKSI KARUTAN :</b><br><?= nl2br(htmlspecialchars($data['instruksi_karutan'])) ?: '-' ?><br>
        <hr style="margin: 5px 0; border-color: black;">
        <b>INSTRUKSI Ka. KPR :</b><br><?= nl2br(htmlspecialchars($data['instruksi_kpr'])) ?: '-' ?><br>
        <hr style="margin: 5px 0; border-color: black;">
        <b>INFORMASI PENTING :</b><br><?= nl2br(htmlspecialchars($data['info_penting'])) ?: '-' ?>
    </div>

    <div class="section-title">AKHIR MENJALANKAN TUGAS.</div>
    <div class="paragraf">
        Pada hari ini <b><?= $data['akhir_hari'] ?></b> tanggal <b><?= date('d-m-Y', strtotime($data['akhir_tanggal'])) ?></b> jam <b><?= date('H:i', strtotime($data['akhir_jam'])) ?> WIT</b>, tugas dan tanggung jawab Pengamanan Rutan diserahkan kepada Regu Pengamanan <b><?= strtoupper($data['akhir_regu_penerima']) ?></b> dalam keadaan <b><?= strtoupper($data['akhir_keadaan']) ?></b> dan Barang Inventaris sebagaimana tertera pada angka IV diatas, serta isi Rutan sebagai berikut:
    </div>

    <div class="row" style="font-size: 13px;">
        <div class="col-4">
            <b>A. DI DALAM RUTAN :</b>
            <table border="0" width="100%" class="mt-1">
                <tr><td width="10%">1.</td><td width="60%">Narapidana</td><td>: <b><?= $data['akhir_dalam_napi'] ?></b> orang.</td></tr>
                <tr><td>2.</td><td>Tahanan</td><td>: <b><?= $data['akhir_dalam_tahan'] ?></b> orang.</td></tr>
                <tr><td>3.</td><td>Titipan</td><td>: <b><?= $data['akhir_dalam_titip'] ?></b> orang.</td></tr>
                <tr><td colspan="2" class="fw-bold mt-1 d-block">Jumlah</td><td class="fw-bold border-top border-dark">: <?= ($data['akhir_dalam_napi'] + $data['akhir_dalam_tahan'] + $data['akhir_dalam_titip']) ?> orang.</td></tr>
            </table>
        </div>
        <div class="col-8">
            <b>B. DI LUAR RUTAN :</b>
            <table border="0" width="100%" class="mt-1">
                <tr><td width="5%">1.</td><td width="25%">Narapidana</td><td>: <b><?= $data['akhir_luar_napi'] ?></b> org.</td><td width="5%">c.</td><td width="20%">POLRES</td><td>: <?= $data['akhir_luar_tahan_polres'] ?> org.</td><td width="5%">f.</td><td width="20%">DITNAR</td><td>: <?= $data['akhir_luar_tahan_ditnar'] ?> org.</td></tr>
                <tr><td>2.</td><td class="fw-bold" style="text-decoration: underline;">Tahanan :</td><td></td><td>d.</td><td>BNN</td><td>: <?= $data['akhir_luar_tahan_bnn'] ?> org.</td><td>g.</td><td>SIDANG</td><td>: <?= $data['akhir_luar_tahan_sidang'] ?> org.</td></tr>
                <tr><td></td><td class="ps-2">a. RS</td><td>: <?= $data['akhir_luar_tahan_rs'] ?> org.</td><td>e.</td><td>POLSEK</td><td>: <?= $data['akhir_luar_tahan_polsek'] ?> org.</td></tr>
                <tr><td></td><td class="ps-2">b. POLDA</td><td>: <?= $data['akhir_luar_tahan_polda'] ?> org.</td></tr>
                <tr><td colspan="2" class="fw-bold ps-2 mt-1 d-block">Jumlah Tahanan Luar</td><td class="fw-bold border-top border-dark">: <?= $total_tahan_ak ?> org.</td></tr>
            </table>
        </div>
    </div>
    
    <div class="fw-bold mt-2" style="font-size: 13px;">C. Jumlah Narapidana, Tahanan dan Titipan Di Dalam dan Di Luar Rutan : <?= $grand_total_ak ?> orang.</div>
    <div class="paragraf mt-1">Demikian Berita Acara Serah Terima Regu Pengamanan ini dibuat menurut keadaan sebenarnya dan dapat dipertanggungjawabkan.</div>

    <div class="row mt-4">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Yang Menerima :<br>Kepala Regu Pengamanan</b>
                <div>
                    <?php $qr_penerima = get_verification_qr($data, 'Komandan Jaga (Penerima)', 'status_penerima', $tempDir); ?>
                    <?php if($qr_penerima): ?> <img src="<?= $qr_penerima ?>" width="70">
                    <?php else: ?> <div class="text-muted py-3">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_penerima != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_penerima) ?></span></b>
            </div>
        </div>
        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['akhir_tanggal'])) ?></span>
                <b><br>Yang Menyerahkan :<br>Kepala Regu Pengamanan</b>
                <div>
                    <i class="bi bi-qr-code text-danger" style="font-size: 2.5rem;"></i><br><span class="text-danger fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($nama_penyerah) ?></span></b>
            </div>
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Diketahui / disahkan Oleh :<br>Kepala Rutan Kelas IIA Ambon</b>
                <div>
                    <?php $qr_karutan = get_verification_qr($data, 'Ka. Rutan', 'status_karutan', $tempDir); ?>
                    <?php if($qr_karutan): ?> <img src="<?= $qr_karutan ?>" width="70">
                    <?php else: ?> <div class="text-muted py-3">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><span class="<?= $nama_karutan != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_karutan) ?></span></b><br>
                    <span style="font-size: 11px;">NIP. <?= $nip_karutan ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Diperiksa Oleh :<br>Ka. KPR</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="70">
                    <?php else: ?> <div class="text-muted py-3">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><span class="<?= $nama_kpr != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_kpr) ?></span></b><br>
                    <span style="font-size: 11px;">NIP. <?= $nip_kpr ?></span>
                </div>
            </div>
        </div>
    </div>

    <?php 
    $my_role_map = $valid_roles[$_SESSION['role']] ?? null;
    if ($my_role_map && $data[$my_role_map['status']] != 'Terverifikasi' && $data[$my_role_map['status']] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center border-danger">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2 text-danger">OTORISASI PENGESAHAN: <?= strtoupper($_SESSION['role']) ?></h6>
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control border-danger" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn btn-danger fw-bold">SAHKAN SEKARANG</button>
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
        title: 'Konfirmasi Pengesahan?', text: 'Masukkan Password Akun Anda untuk validasi ganda:', input: 'password', showCancelButton: true, confirmButtonColor: '#b71c1c', confirmButtonText: 'Sahkan Laporan',
        preConfirm: (pwd) => { if (!pwd) Swal.showValidationMessage('Password Akun wajib diisi!'); return pwd; }
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.getElementById('formVerifikasiLaporan');
            const i = document.createElement('input'); i.type = 'hidden'; i.name = 'password_verifikasi_final'; i.value = result.value;
            f.appendChild(i); f.submit();
        }
    });
});
</script>
</body>
</html>