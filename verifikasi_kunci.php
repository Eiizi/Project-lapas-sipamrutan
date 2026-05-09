<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

// GEMBOK ID
$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=kunci';</script>";
    exit();
}

// 1. Ambil Data Header Kunci
$stmt = $conn->prepare("SELECT * FROM laporan_kunci WHERE id = ?");
$stmt->bind_param("i", $id_laporan);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data laporan tidak ditemukan!'); window.location='rekap_laporan?type=kunci';</script>";
    exit();
}
$data = $result->fetch_assoc();

// 2. Ambil Rincian Kunci dan Masukkan ke Array Associative
$detail_kunci = [];
$stmt_d = $conn->prepare("SELECT * FROM laporan_kunci_detail WHERE laporan_id = ?");
$stmt_d->bind_param("i", $id_laporan);
$stmt_d->execute();
$res_d = $stmt_d->get_result();
while ($row = $res_d->fetch_assoc()) {
    $detail_kunci[$row['nama_kunci']] = $row;
}

// 3. Fungsi Nama Pejabat Default
function getPejabat($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['nama_lengkap'] : 'PEJABAT BERWENANG';
}

// 4. SISTEM HYBRID: Tarik Nama Pejabat (Asli atau Default)
// LOGIKA TRIPLE CHECK (KUNCI)
$nama_kpr     = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
                (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? getPejabat($conn, 'KPR') : '==========================');

$nama_karutan = !empty($data['nama_pengesah_karutan']) ? $data['nama_pengesah_karutan'] : 
                (($data['status_karutan'] == 'Terverifikasi' || $data['status_karutan'] == 'Sah') ? getPejabat($conn, 'Karutan') : '==========================');

// 5. Mapping Role untuk Otorisasi (Hanya KPR dan Karutan yang Verifikasi)
$valid_roles = [
    'KPR'     => ['status' => 'status_kpr', 'nama_kolom' => 'nama_pengesah_kpr'],
    'Karutan' => ['status' => 'status_karutan', 'nama_kolom' => 'nama_pengesah_karutan']
];

// 6. Proses Verifikasi Digital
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
        
        $status_sah_baru = $data['status_sah'];
        if ($_SESSION['role'] == 'Karutan') { $status_sah_baru = 'Sah'; }

        $sql_update = "UPDATE laporan_kunci SET $kolom_status = 'Terverifikasi', $kolom_nama = ?, status_sah = ? WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        
        if (!$stmt_upd) die("<script>alert('Gagal menyiapkan query database.'); window.history.back();</script>");

        $stmt_upd->bind_param("ssi", $nama_user_login, $status_sah_baru, $id_laporan);
        
        if ($stmt_upd->execute()) {
            echo "<script>alert('Laporan Kunci Berhasil Disahkan!'); window.location='verifikasi_kunci?id=$id_laporan';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Passphrase atau Password Salah!');</script>";
    }
}

// 7. Generator QR Code
$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "SAH\nSerah Terima Kunci\nRole: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_KUNCI_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

// Daftar Kunci (Sesuai Form Input)
$daftar_kunci_kiri = [
    "Kunci Blok A", "Kunci Blok B", "Kunci Blok C", "Kunci Blok D", "Kunci Blok E",
    "Kunci Cell Strip", "Kunci Pos 1", "Kunci Pos 3", "Kunci Branggang 1", "Kunci Branggang 4",
    "Kunci Branggang Dapur", "Kunci Mesjid", "Kunci Gereja", "Kunci Kantin"
];
$daftar_kunci_kanan = [
    "Kunci Wartel", "Kunci Ruang Tamu", "Kunci Transpas", "Kunci Bengkel", "Kunci Pintu 3", 
    "Kunci Branggang Dapur (2)", "Kunci Graha Patimura", "Kunci Dapur", "Kunci Genset", 
    "Kunci Pos Karupam", "Kunci Klinik", "Kunci Registrasi"
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Kunci ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); position: relative; }
        .kop-surat { text-align: center; margin-bottom: 20px; font-weight: bold; font-size: 16px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 5px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; vertical-align: middle; }
        .stamp-box { border: 0px; padding: 5px; text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; height: 160px; }
        .section-title { font-size: 12px; font-weight: bold; margin-bottom: 5px; margin-top: 15px; }
        @media print { body { background: none; } .paper { margin: 0; width: 100%; box-shadow: none; padding: 10mm; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=kunci" class="btn btn-warning text-dark fw-bold">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    
    <div class="kop-surat">
        <div class="text-decoration-underline">LAPORAN SERAH TERIMA KUNCI</div>
        <div class="fw-normal mt-1" style="font-size: 14px;">
            HARI : <?= strtoupper($data['hari']) ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; TANGGAL : <?= date('d - m - Y', strtotime($data['tanggal'])) ?>
        </div>
    </div>

    <div class="section-title">I. DATA SERAH TERIMA</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th width="30%">KETERANGAN</th>
                <th width="70%">URAIAN</th>
            </tr>
        </thead>
        <tbody>
            <tr><td class="fw-bold ps-2">HARI / TANGGAL</td><td class="ps-2"><?= $data['hari'] ?>, <?= date('d - m - Y', strtotime($data['tanggal'])) ?></td></tr>
            <tr><td class="fw-bold ps-2">WAKTU</td><td class="ps-2"><?= $data['waktu'] ?></td></tr>
            <tr><td class="fw-bold ps-2">REGU PENGAMANAN</td><td class="ps-2">REGU <?= $data['regu'] ?></td></tr>
            <tr><td class="fw-bold ps-2">KA. KPR</td><td class="ps-2"><?= strtoupper($nama_kpr) ?></td></tr>
        </tbody>
    </table>

    <div class="section-title">II. RINCIAN KUNCI</div>
    <div class="row g-0">
        <div class="col-6" style="padding-right: 5px;">
            <table class="table-laporan">
                <thead>
                    <tr><th rowspan="2" width="10%">NO</th><th rowspan="2" width="40%">NAMA BARANG</th><th colspan="2">JUMLAH</th><th rowspan="2" width="15%">KET</th></tr>
                    <tr><th width="15%">AWAL</th><th width="20%">KONDISI</th></tr>
                    <tr style="font-size: 9px;"><th></th><th></th><th></th><th>Baik &nbsp; Rusak</th><th></th></tr>
                </thead>
                <tbody class="text-center">
                    <?php $no = 1; foreach($daftar_kunci_kiri as $kunci): 
                        $kondisi = isset($detail_kunci[$kunci]) ? $detail_kunci[$kunci]['kondisi'] : '';
                        $ket = isset($detail_kunci[$kunci]) ? htmlspecialchars($detail_kunci[$kunci]['keterangan']) : '';
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="text-start ps-1"><?= $kunci ?></td>
                        <td>&#10003;</td>
                        <td>
                            <?php if($kondisi == 'Baik'): ?>
                                &#10003; &nbsp;&nbsp; &nbsp;
                            <?php elseif($kondisi == 'Rusak'): ?>
                                &nbsp;&nbsp;&nbsp;&nbsp; &#10003;
                            <?php else: ?>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 9px;"><?= $ket ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="col-6" style="padding-left: 5px;">
            <table class="table-laporan">
                <thead>
                    <tr><th rowspan="2" width="10%">NO</th><th rowspan="2" width="40%">NAMA BARANG</th><th colspan="2">JUMLAH</th><th rowspan="2" width="15%">KET</th></tr>
                    <tr><th width="15%">AWAL</th><th width="20%">KONDISI</th></tr>
                    <tr style="font-size: 9px;"><th></th><th></th><th></th><th>Baik &nbsp; Rusak</th><th></th></tr>
                </thead>
                <tbody class="text-center">
                    <?php foreach($daftar_kunci_kanan as $kunci): 
                        $kondisi = isset($detail_kunci[$kunci]) ? $detail_kunci[$kunci]['kondisi'] : '';
                        $ket = isset($detail_kunci[$kunci]) ? htmlspecialchars($detail_kunci[$kunci]['keterangan']) : '';
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="text-start ps-1"><?= $kunci ?></td>
                        <td>&#10003;</td>
                        <td>
                            <?php if($kondisi == 'Baik'): ?>
                                &#10003; &nbsp;&nbsp; &nbsp;
                            <?php elseif($kondisi == 'Rusak'): ?>
                                &nbsp;&nbsp;&nbsp;&nbsp; &#10003;
                            <?php else: ?>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 9px;"><?= $ket ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
                    <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section-title">III. INFORMASI PENTING</div>
    <div class="border border-dark p-2" style="font-size: 13px; min-height: 50px;">
        <span class="text-danger fw-bold fst-italic">
            <?= nl2br(htmlspecialchars($data['informasi_penting'])) ?: '- Tidak ada catatan khusus -' ?>
        </span>
    </div>

    <div class="section-title mt-3">IV. PERNYATAAN</div>
    <p style="font-size: 13px; text-indent: 30px; text-align: justify; margin-bottom: 20px;">
        Pada hari <b><?= $data['hari'] ?></b> tanggal <b><?= date('d/m/Y', strtotime($data['tanggal'])) ?></b> telah dilaksanakan serah terima kunci dari Regu Pengamanan <b><?= $data['regu'] ?></b> kepada KA.KPR dalam kondisi sebagaimana tercantum, dan telah diperiksa dengan teliti.
    </p>

    <div class="row">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">&nbsp;</span>
                <b>Yang Menyerahkan :<br>Kepala Regu Pengamanan</b>
                <div>
                    <i class="bi bi-qr-code text-dark" style="font-size: 3rem;"></i><br>
                    <span class="fw-bold text-dark" style="font-size: 9px;">DIGITAL SIGNED</span>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($data['nama_penyerah']) ?></span></b>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b><br>Yang Menerima :<br>KA. KPR</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="65">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_kpr != '..........................' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_kpr) ?></span></b>
            </div>
        </div>
    </div>

    <div class="row mt-2 justify-content-center">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Diketahui / disahkan Oleh :<br>Kepala Rutan Kelas IIA Ambon</b>
                <div>
                    <?php $qr_karutan = get_verification_qr($data, 'Karutan', 'status_karutan', $tempDir); ?>
                    <?php if($qr_karutan): ?> <img src="<?= $qr_karutan ?>" width="65">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_karutan != '..........................' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_karutan) ?></span></b>
            </div>
        </div>
    </div>

    <?php 
    $my_role_map = $valid_roles[$_SESSION['role']] ?? null;
    if ($my_role_map && $data[$my_role_map['status']] != 'Terverifikasi' && $data[$my_role_map['status']] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2 text-warning" style="color: #d97706 !important;">OTORISASI PENGESAHAN: <?= strtoupper($_SESSION['role']) ?></h6>
            
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control border-warning" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn btn-warning fw-bold text-dark">SAHKAN KUNCI</button>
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
        title: 'Konfirmasi Pengesahan?',
        text: 'Masukkan Password Login Anda untuk memvalidasi identitas:',
        input: 'password',
        showCancelButton: true,
        confirmButtonColor: '#d97706',
        confirmButtonText: 'Sahkan Dokumen',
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