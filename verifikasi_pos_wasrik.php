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
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=pos_wasrik';</script>";
    exit();
}

// 2. Ambil Data Utama Pos Wasrik
$stmt_utama = $conn->prepare("SELECT * FROM pos_wasrik WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$result = $stmt_utama->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data laporan tidak ditemukan!'); window.location='rekap_laporan?type=pos_wasrik';</script>";
    exit();
}
$data = $result->fetch_assoc();

// 3. Mapping Role & Kolom Database (Termasuk Petugas)
$valid_roles = [
    'Anggota Jaga'  => ['status' => 'status_penerima', 'nama_kolom' => 'nama_pengesah_penerima'],
    'Petugas'       => ['status' => 'status_penerima', 'nama_kolom' => 'nama_pengesah_penerima'], // Fix untuk role Petugas
    'Komandan Jaga' => ['status' => 'status_koma', 'nama_kolom' => 'nama_pengesah_koma'],
    'KPR'           => ['status' => 'status_kpr', 'nama_kolom' => 'nama_pengesah_kpr']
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
        
        $sql_update = "UPDATE pos_wasrik SET $kolom_status = 'Terverifikasi', $kolom_nama = ? WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        
        if (!$stmt_upd) die("<script>alert('Gagal query database: " . addslashes($conn->error) . "'); window.history.back();</script>");

        $stmt_upd->bind_param("si", $nama_user_login, $id_laporan);
        
        if ($stmt_upd->execute()) {
            if ($_SESSION['role'] == 'KPR') {
                $conn->query("UPDATE pos_wasrik SET status_sah = 'Sah' WHERE id = $id_laporan");
            }
            echo "<script>alert('Laporan Pos Wasrik Berhasil Disahkan!'); window.location='verifikasi_pos_wasrik?id=$id_laporan';</script>";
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
        $qrContent = "SAH\nPos Wasrik\nJabatan: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_WASRIK_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

// 6. Fungsi Helper NIP & Nama
// Pastikan kolom `nip` sudah ada di tabel `users`!
function getNipByName($conn, $nama_lengkap) {
    $stmt = $conn->prepare("SELECT nip FROM users WHERE nama_lengkap = ? LIMIT 1");
    $stmt->bind_param("s", $nama_lengkap);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        return !empty($row['nip']) ? $row['nip'] : '-';
    }
    return '-';
}

function getPejabatDetail($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap, nip FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        return ['nama' => $row['nama_lengkap'], 'nip' => !empty($row['nip']) ? $row['nip'] : '-'];
    }
    return ['nama' => 'PEJABAT BERWENANG', 'nip' => '-'];
}

// 7. LOGIKA TRIPLE CHECK POS WASRIK (Dengan NIP)
// PENERIMA
if (!empty($data['nama_pengesah_penerima'])) {
    $nama_penerima = $data['nama_pengesah_penerima'];
    $nip_penerima = getNipByName($conn, $nama_penerima);
} else if ($data['status_penerima'] == 'Terverifikasi' || $data['status_penerima'] == 'Sah') {
    $det = getPejabatDetail($conn, 'Anggota Jaga');
    $nama_penerima = $det['nama']; $nip_penerima = $det['nip'];
} else {
    $nama_penerima = '=========================='; $nip_penerima = '........................';
}

// KOMANDAN JAGA
$nama_komandan = !empty($data['nama_pengesah_koma']) ? $data['nama_pengesah_koma'] : 
                 (($data['status_koma'] == 'Terverifikasi' || $data['status_koma'] == 'Sah') ? getPejabatDetail($conn, 'Komandan Jaga')['nama'] : '==========================');

// KPR
$nama_kpr      = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
                 (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? getPejabatDetail($conn, 'KPR')['nama'] : '==========================');

// PENYERAH
$nama_penyerah = $data['petugas_penyerah'];
$nip_penyerah = getNipByName($conn, $nama_penyerah);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Pos Wasrik ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-align: center; margin-bottom: 20px; font-weight: bold; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 6px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; vertical-align: middle;}
        .stamp-box { padding: 5px; text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; height: 170px; border: 0 !important; }
        .paragraf-awal { font-size: 13px; text-align: justify; text-indent: 40px; margin-bottom: 15px; line-height: 1.6; }
        @media print { body { background: none; } .paper { margin: 0; width: 100%; box-shadow: none; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=pos_wasrik" class="btn text-white fw-bold" style="background-color: #4e342e;">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    
    <div class="kop-surat">
        <h5 class="fw-bold mb-3 text-decoration-underline">LAPORAN SERAH TERIMA POS WASRIK</h5>
    </div>

    <div class="paragraf-awal">
        Pada hari ini <b><?= strtoupper($data['hari']) ?></b> tanggal <b><?= date('d F Y', strtotime($data['tanggal'])) ?></b> mulai jam <b><?= date('H:i', strtotime($data['jam_mulai'])) ?> wit</b>, kami Khususnya Petugas Pos Wasrik melaksanakan Tugas Pengamanan pada Rutan Kelas IIA Ambon dengan hasil yang tertera dibawah ini :
    </div>

    <table class="table-laporan">
        <thead>
            <tr>
                <th rowspan="2" width="5%">NO</th>
                <th rowspan="2" width="30%">NAMA PETUGAS</th>
                <th rowspan="2" width="20%">PENEMPATAN POS</th>
                <th colspan="2" width="30%">PELAKSANAAN TUGAS</th>
                <th rowspan="2" width="15%">PARAF</th>
            </tr>
            <tr>
                <th>JAM</th>
                <th>JAM</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_p = $conn->prepare("SELECT * FROM pos_wasrik_personel WHERE pos_id = ?");
            $stmt_p->bind_param("i", $id_laporan);
            $stmt_p->execute();
            $res_p = $stmt_p->get_result();

            if ($res_p->num_rows > 0) {
                $no_p = 1;
                while($p = $res_p->fetch_assoc()) {
                    echo "<tr>
                            <td align='center'>".$no_p++."</td>
                            <td class='fw-bold ps-2'>".strtoupper($p['nama_petugas'])."</td>
                            <td align='center'>".strtoupper($p['penempatan_pos'])."</td>
                            <td align='center'>".date('H:i', strtotime($p['jam_mulai']))."</td>
                            <td align='center'>".date('H:i', strtotime($p['jam_selesai']))."</td>
                            <td align='center'><i class='bi bi-check-lg text-success'></i></td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='6' align='center'>Data Personel Kosong</td></tr>"; }
            ?>
        </tbody>
    </table>

    <div style="font-size: 13px; font-weight: bold; text-align: center; margin-bottom: 3px;">DAFTAR BARANG INVENTARIS POS</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th rowspan="2" width="5%">NO</th>
                <th rowspan="2" width="30%">NAMA BARANG</th>
                <th rowspan="2" width="15%">JUMLAH</th>
                <th colspan="2" width="20%">KONDISI</th>
                <th rowspan="2" width="30%">KETERANGAN</th>
            </tr>
            <tr>
                <th width="10%">BAIK</th>
                <th width="10%">RUSAK</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_i = $conn->prepare("SELECT * FROM pos_wasrik_inventaris WHERE pos_id = ?");
            $stmt_i->bind_param("i", $id_laporan);
            $stmt_i->execute();
            $res_i = $stmt_i->get_result();
            if ($res_i->num_rows > 0) {
                $no_i = 1;
                while($i = $res_i->fetch_assoc()) {
                    $cek_baik = (strtolower($i['kondisi']) == 'baik') ? '<i class="bi bi-check-lg fw-bold"></i>' : '-';
                    $cek_rusak = (strtolower($i['kondisi']) == 'rusak') ? '<i class="bi bi-check-lg fw-bold"></i>' : '-';
                    echo "<tr>
                            <td align='center'>".$no_i++."</td>
                            <td>".strtoupper($i['nama_barang'])."</td>
                            <td align='center'>".$i['jumlah']."</td>
                            <td align='center'>".$cek_baik."</td>
                            <td align='center'>".$cek_rusak."</td>
                            <td>".$i['keterangan']."</td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='6' align='center'>-</td></tr>"; }
            ?>
        </tbody>
    </table>

    <table class="table-laporan mt-3">
        <thead>
            <tr><th colspan="3" style="font-weight: normal; font-size: 12px;">Uraian kegiatan selama melaksanakan tugas pada Pos Wasrik (Jam &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; s/d &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; wit)</th></tr>
            <tr>
                <th colspan="2" width="16%">JAM</th>
                <th rowspan="2" class="align-middle">RINCIAN PELAKSANAAN TUGAS</th>
            </tr>
            <tr>
                <th width="8%">M</th>
                <th width="8%">K</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_u = $conn->prepare("SELECT * FROM pos_wasrik_uraian WHERE pos_id = ? ORDER BY jam_masuk ASC");
            $stmt_u->bind_param("i", $id_laporan);
            $stmt_u->execute();
            $res_u = $stmt_u->get_result();
            if ($res_u->num_rows > 0) {
                while($u = $res_u->fetch_assoc()) {
                    echo "<tr>
                            <td align='center'>".($u['jam_masuk'] ? date('H:i', strtotime($u['jam_masuk'])) : '')."</td>
                            <td align='center'>".($u['jam_keluar'] ? date('H:i', strtotime($u['jam_keluar'])) : '')."</td>
                            <td class='ps-2'>" . nl2br(htmlspecialchars($u['uraian'])) . "</td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='3' align='center'>-</td></tr>"; }
            ?>
        </tbody>
    </table>

    <div class="border p-2 mb-3" style="font-size: 13px; border-color: black !important;">
        <b>Informasi Penting (Forting) :</b><br> <?= nl2br(htmlspecialchars($data['info_penting'])) ?: '-' ?><br><br>
        <hr style="margin: 5px 0; border-color: black;">
        <b>Instruksi Pimpinan :</b><br> <?= nl2br(htmlspecialchars($data['instruksi_pimpinan'])) ?: '-' ?><br><br>
        <hr style="margin: 5px 0; border-color: black;">
        <b>Instruksi Lainnya :</b><br> <?= nl2br(htmlspecialchars($data['instruksi_lainnya'])) ?: '-' ?>
    </div>

    <div class="paragraf-awal mb-4">
        Demikian Berita Acara Serah Terima Tugas Pos Wasrik ini dibuat menurut keadaan yang sebenarnya dan dapat dipertanggung jawabkan.
    </div>

    <div class="row">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">&nbsp;</span>
                <b>Yang Menerima<br>PETUGAS POS WASRIK</b>
                <div>
                    <?php $qr_penerima = get_verification_qr($data, 'Anggota Jaga', 'status_penerima', $tempDir); ?>
                    <?php if($qr_penerima): ?> <img src="<?= $qr_penerima ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><span class="<?= $nama_penerima != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_penerima) ?></span></b><br>
                    <span style="font-size: 11px;">NIP : <?= $nip_penerima ?></span>
                </div>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b><br>Yang Menyerahkan<br>PETUGAS POS WASRIK</b>
                <div>
                    <i class="bi bi-qr-code text-secondary" style="font-size: 3rem;"></i><br>
                    <span class="text-secondary fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span>
                </div>
                <div>
                    <b><span class="text-decoration-underline"><?= strtoupper($nama_penyerah) ?></span></b><br>
                    <span style="font-size: 11px;">NIP : <?= $nip_penyerah ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Diketahui / disahkan oleh :<br>Ka - KPR</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_kpr != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_kpr) ?></span></b>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Di teliti / di periksa oleh :<br>Kepala Regu Pengamanan</b>
                <div>
                    <?php $qr_koma = get_verification_qr($data, 'Komandan Jaga', 'status_koma', $tempDir); ?>
                    <?php if($qr_koma): ?> <img src="<?= $qr_koma ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_komandan != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_komandan) ?></span></b>
            </div>
        </div>
    </div>

    <?php 
    $my_role_map = $valid_roles[$_SESSION['role']] ?? null;
    
    if ($my_role_map && $data[$my_role_map['status']] != 'Terverifikasi' && $data[$my_role_map['status']] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2" style="color: #4e342e;">OTORISASI PENGESAHAN: <?= strtoupper($_SESSION['role']) ?></h6>
            
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control" style="border-color: #4e342e;" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn text-white fw-bold" style="background-color: #4e342e;">SAHKAN SEKARANG</button>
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
        confirmButtonColor: '#4e342e',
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