<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

// PERBAIKAN: Tangkap ID dengan aman dari URL (GET) maupun Form (POST)
$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=bantuan';</script>";
    exit();
}

// 1. Ambil Data Utama Bantuan
$stmt_utama = $conn->prepare("SELECT * FROM anggota_bantuan WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$result = $stmt_utama->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data ID $id_laporan tidak ditemukan!'); window.location='rekap_laporan?type=bantuan';</script>";
    exit();
}
$data = $result->fetch_assoc();

// Fungsi Ambil Nama Pejabat
function getPejabat($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['nama_lengkap'] : 'PEJABAT BERWENANG';
}

// LOGIKA TRIPLE CHECK (BANTUAN)
$nama_komandan = !empty($data['nama_pengesah_koma']) ? $data['nama_pengesah_koma'] : 
                 (($data['status_koma'] == 'Terverifikasi' || $data['status_koma'] == 'Sah') ? getPejabat($conn, 'Komandan Jaga') : '==========================');

$nama_kpr      = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
                 (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? getPejabat($conn, 'KPR') : '==========================');

// HANYA KOMANDAN JAGA DAN KPR (Sesuai form HAL 3)
$valid_roles = [
    'Komandan Jaga' => 'status_koma',
    'KPR'           => 'status_kpr'
];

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
        
        $sql_update = "UPDATE anggota_bantuan SET $role_pilihan = 'Terverifikasi' WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        
        if (!$stmt_upd) {
            die("<script>alert('Gagal menyiapkan query: " . addslashes($conn->error) . "'); window.history.back();</script>");
        }

        $stmt_upd->bind_param("i", $id_laporan);
        
        if ($stmt_upd->execute()) {
            // Jika KPR acc, maka status akhir menjadi Sah
            if ($role_pilihan == 'status_kpr') {
                $conn->query("UPDATE anggota_bantuan SET status_sah = 'Sah' WHERE id = $id_laporan");
            }
            
            // Redirect kembalikan dengan ID yang benar
            echo "<script>alert('Laporan Anggota Bantuan Berhasil Disahkan!'); window.location='verifikasi_bantuan?id=" . $id_laporan . "';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Passphrase atau Password Akun Salah!');</script>";
    }
}

$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "VERIFIKASI DIGITAL SAH\nLaporan: Anggota Bantuan\nJabatan: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_BANTUAN_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Bantuan ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-align: center; margin-bottom: 20px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 6px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; }
        .stamp-box { height: 160px; padding: 5px; text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; }
        @media print { body { background: none; } .paper { margin: 0; width: 100%; box-shadow: none; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=bantuan" class="btn btn-success">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    
    <div class="kop-surat">
        <h5 class="fw-bold mb-1">LAPORAN ANGGOTA BANTUAN</h5>
        <h6 class="mb-0">HARI : <?= strtoupper($data['hari']) ?> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; TANGGAL : <?= date('d F Y', strtotime($data['tanggal'])) ?></h6>
    </div>

    <div class="mb-2" style="font-size: 14px;">
        <b>I. </b> Piket hadir melaksanakan tugas sekaligus menyaksikan Serah Terima Tugas Pengamanan dari Regu Pengamanan : <b><?= htmlspecialchars($data['regu_dari']) ?></b> Kepada Regu Pengamanan : <b><?= htmlspecialchars($data['regu_ke']) ?></b>.
    </div>

    <table class="table-laporan mt-3">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="30%">NAMA</th>
                <th width="25%">NIP</th>
                <th width="20%">Pangkat/Gol</th>
                <th width="10%">Paraf</th>
                <th width="10%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no_p = 1;
            $jml_anggota = 0; $jml_hadir = 0; $jml_absen = 0;
            $ket_absen = [];

            $stmt_p = $conn->prepare("SELECT * FROM anggota_bantuan_personel WHERE bantuan_id = ?");
            $stmt_p->bind_param("i", $id_laporan);
            $stmt_p->execute();
            $res_p = $stmt_p->get_result();

            if ($res_p->num_rows > 0) {
                while($p = $res_p->fetch_assoc()) {
                    $jml_anggota++;
                    if($p['kehadiran'] == 'Hadir') { $jml_hadir++; } else { $jml_absen++; $ket_absen[] = $p['nama'] . " (" . $p['kehadiran'] . ")"; }
                    
                    echo "<tr>
                            <td align='center'>".$no_p++."</td>
                            <td class='fw-bold'>".$p['nama']."</td>
                            <td align='center'>".$p['nip']."</td>
                            <td align='center'>".$p['pangkat_golongan']."</td>
                            <td align='center'><i class='bi bi-check2 text-success fs-5'></i></td>
                            <td align='center'>".$p['kehadiran']."</td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='6' align='center'>Data Personel Kosong</td></tr>"; }
            ?>
        </tbody>
    </table>

    <table class="table table-borderless table-sm mb-3" style="font-size: 13px; margin-left: 20px; width: 90%;">
        <tr>
            <td width="20%">Jumlah Anggota</td><td width="3%">:</td><td width="10%"><b><?= $jml_anggota ?></b> Orang</td>
            <td></td>
        </tr>
        <tr>
            <td>Hadir</td><td>:</td><td><b><?= $jml_hadir ?></b> Orang</td>
            <td></td>
        </tr>
        <tr>
            <td>Tidak Hadir</td><td>:</td><td><b><?= $jml_absen ?></b> Orang</td>
            <td>
                <?php 
                if($jml_absen > 0) {
                    foreach($ket_absen as $idx => $ket) {
                        echo ($idx+1) . ") Ket: " . htmlspecialchars($ket) . "<br>";
                    }
                } else {
                    echo "1) Ket: -<br>2) Ket: -<br>3) Ket: -";
                }
                ?>
            </td>
        </tr>
        <tr><td colspan="4" style="height: 10px;"></td></tr>
        <tr>
            <td>Satgas P2U</td><td>:</td><td colspan="2"><b><?= htmlspecialchars($data['satgas_p2u']) ?></b></td>
        </tr>
        <tr>
            <td>Petugas Kesehatan</td><td>:</td><td colspan="2"><b><?= htmlspecialchars($data['petugas_kesehatan']) ?></b></td>
        </tr>
    </table>

    <div style="font-size: 14px; font-weight: bold; margin-bottom: 5px;">KEKUATAN ISI RUTAN</div>
    <table class="table-laporan" style="width: 70%;">
        <thead>
            <tr>
                <th width="10%">NO</th>
                <th>GOLONGAN</th>
                <th width="20%">Didalam Rutan</th>
                <th width="20%">Diluar Rutan</th>
                <th width="20%">KET</th>
            </tr>
        </thead>
        <tbody class="text-center">
            <tr><td>1.</td><td align="left" class="ps-2">NARAPIDANA</td><td><?= $data['dalam_napi'] ?></td><td><?= $data['luar_napi'] ?></td><td></td></tr>
            <tr><td>2.</td><td align="left" class="ps-2">TAHANAN</td><td><?= $data['dalam_tahanan'] ?></td><td><?= $data['luar_tahanan'] ?></td><td></td></tr>
            <tr><td>3.</td><td align="left" class="ps-2">TITIPAN</td><td><?= $data['dalam_titipan'] ?></td><td><?= $data['luar_titipan'] ?></td><td></td></tr>
            <tr class="fw-bold bg-light">
                <td colspan="2">JUMLAH</td>
                <td><?= ($data['dalam_napi']+$data['dalam_tahanan']+$data['dalam_titipan']) ?></td>
                <td><?= ($data['luar_napi']+$data['luar_tahanan']+$data['luar_titipan']) ?></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="5" class="fw-bold bg-light text-center py-2">
                    JUMLAH TOTAL : <?= ($data['dalam_napi']+$data['dalam_tahanan']+$data['dalam_titipan']+$data['luar_napi']+$data['luar_tahanan']+$data['luar_titipan']) ?> ORANG
                </td>
            </tr>
        </tbody>
    </table>

    <div style="font-size: 14px; margin-bottom: 5px;"><b>II. </b> SITUASI TUGAS</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th colspan="2" width="15%">JAM</th>
                <th rowspan="2" class="align-middle">U R A I A N</th>
            </tr>
            <tr>
                <th width="7.5%">MSK</th>
                <th width="7.5%">KLR</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_u = $conn->prepare("SELECT * FROM anggota_bantuan_uraian WHERE bantuan_id = ? ORDER BY jam_masuk ASC");
            $stmt_u->bind_param("i", $id_laporan);
            $stmt_u->execute();
            $res_u = $stmt_u->get_result();

            if ($res_u->num_rows > 0) {
                while($u = $res_u->fetch_assoc()) {
                    $jm = !empty($u['jam_masuk']) ? date('H:i', strtotime($u['jam_masuk'])) : '-';
                    $jk = !empty($u['jam_keluar']) ? date('H:i', strtotime($u['jam_keluar'])) : '-';
                    echo "<tr>
                            <td align='center'><b>$jm</b></td>
                            <td align='center'><b>$jk</b></td>
                            <td>" . nl2br(htmlspecialchars($u['uraian'])) . "</td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='3' align='center'>Uraian tugas kosong.</td></tr>"; }
            ?>
        </tbody>
    </table>

    <div class="row mt-5">
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <span class="d-block mb-1">&nbsp;</span>
                <b>Yang Mengetahui :<br>Kepala Regu Pengamanan</b>
                <div>
                    <?php $qr_koma = get_verification_qr($data, 'Komandan Jaga', 'status_koma', $tempDir); ?>
                    <?php if($qr_koma): ?> <img src="<?= $qr_koma ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($nama_komandan) ?></span></b>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b><br>PETUGAS PIKET</b>
                <div><i class="bi bi-qr-code text-success" style="font-size: 3rem;"></i><br><span class="text-success fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span></div>
                <b><span class="text-decoration-underline"><?= strtoupper($data['petugas_entry']) ?></span></b>
            </div>
        </div>
    </div>

    <div class="row mt-3 justify-content-center">
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <b>Yang Memeriksa :<br>Kepala Kesatuan Pengamanan</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($nama_kpr) ?></span></b>
            </div>
        </div>
    </div>

    <?php 
    $my_role_key = $valid_roles[$_SESSION['role']] ?? null;
    if ($my_role_key && $data[$my_role_key] != 'Terverifikasi' && $data[$my_role_key] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold text-success mb-2">OTORISASI LAPORAN: <?= strtoupper($_SESSION['role']) ?></h6>
            
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="role_verifikator" value="<?= $my_role_key ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control border-success" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn btn-success fw-bold">SAHKAN SEKARANG</button>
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
        confirmButtonColor: '#2e7d32',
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