<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

// 1. GEMBOK ID (Konsisten menggunakan $id_laporan)
$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=pos_atas';</script>";
    exit();
}

// 2. Ambil Data Utama Pos Atas
$stmt_utama = $conn->prepare("SELECT * FROM pos_atas WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$result = $stmt_utama->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('Data ID $id_laporan tidak ditemukan!'); window.location='rekap_laporan?type=pos_atas';</script>";
    exit();
}
$data = $result->fetch_assoc();

// 3. Mapping Role & Kolom Database
// 3. Mapping Role & Kolom Database
$valid_roles = [
    'Anggota Jaga'  => ['status' => 'status_penerima', 'nama_kolom' => 'nama_pengesah_penerima'],
    'Petugas'       => ['status' => 'status_penerima', 'nama_kolom' => 'nama_pengesah_penerima'], 
    'Komandan Jaga' => ['status' => 'status_koma', 'nama_kolom' => 'nama_pengesah_koma'],
    'KPR'           => ['status' => 'status_kpr', 'nama_kolom' => 'nama_pengesah_kpr']
];

// 4. PROSES VERIFIKASI DIGITAL (SUDAH ANTI ERROR)
if (isset($_POST['verifikasi_laporan'])) {
    // Ambil kolom yang tepat berdasarkan Role user yang login
    $my_role_map = $valid_roles[$_SESSION['role']];
    $kolom_status = $my_role_map['status'];
    $kolom_nama   = $my_role_map['nama_kolom'];

    $pass_input = $_POST['passphrase']; 
    $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
    $user_id = $_SESSION['id'];
    $nama_user_login = $_SESSION['nama']; // Nama asli yang login

    $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $u_data = $stmt_user->get_result()->fetch_assoc();

    if (password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
        
        // Update Status menjadi Terverifikasi dan Catat Nama Asli
        $sql_update = "UPDATE pos_atas SET $kolom_status = 'Terverifikasi', $kolom_nama = ? WHERE id = ?";
        $stmt_upd = $conn->prepare($sql_update);
        
        if (!$stmt_upd) die("<script>alert('Gagal query database: " . addslashes($conn->error) . "'); window.history.back();</script>");

        $stmt_upd->bind_param("si", $nama_user_login, $id_laporan);
        
        if ($stmt_upd->execute()) {
            // Khusus KPR, update status utama laporan
            if ($_SESSION['role'] == 'KPR') {
                $conn->query("UPDATE pos_atas SET status_sah = 'Sah' WHERE id = $id_laporan");
            }
            echo "<script>alert('Laporan Pos Atas Berhasil Disahkan!'); window.location='verifikasi_pos_atas?id=$id_laporan';</script>";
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
        $qrContent = "SAH\nPos Atas\nJabatan: $role_label\nID: " . $data['id'] . "\nWaktu: " . date('Y-m-d H:i');
        $filePath = $tempDir . 'QR_POS_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

// 6. Fungsi Ambil Nama Pejabat (Cadangan untuk Data Lama)
function getPejabat($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role = ? LIMIT 1");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['nama_lengkap'] : 'PEJABAT BERWENANG';
}

// 7. LOGIKA TRIPLE CHECK POS ATAS
$nama_penerima = !empty($data['nama_pengesah_penerima']) ? $data['nama_pengesah_penerima'] : 
                 (($data['status_penerima'] == 'Terverifikasi' || $data['status_penerima'] == 'Sah') ? getPejabat($conn, 'Anggota Jaga') : '==========================');

$nama_komandan = !empty($data['nama_pengesah_koma']) ? $data['nama_pengesah_koma'] : 
                 (($data['status_koma'] == 'Terverifikasi' || $data['status_koma'] == 'Sah') ? getPejabat($conn, 'Komandan Jaga') : '==========================');

$nama_kpr      = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
                 (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? getPejabat($conn, 'KPR') : '==========================');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Pos Atas ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-align: center; margin-bottom: 20px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 6px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; }
        .stamp-box { padding: 5px; text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; height: 160px; }
        @media print { body { background: none; } .paper { margin: 0; width: 100%; box-shadow: none; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <a href="rekap_laporan?type=pos_atas" class="btn text-white fw-bold" style="background-color: #00897b;">Kembali ke Arsip</a>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    
    <div class="kop-surat">
        <h5 class="fw-bold mb-1 text-decoration-underline">LAPORAN SERAH TERIMA POS ATAS</h5>
        <h6 class="mb-0">PADA HARI INI, <?= strtoupper($data['hari']) ?> TANGGAL : <?= date('d/m/Y', strtotime($data['tanggal'])) ?> MULAI JAM <?= date('H:i', strtotime($data['jam_mulai'])) ?> WIT</h6>
        <p class="small mb-0">KAMI KHUSUSNYA PETUGAS <?= strtoupper($data['nama_pos']) ?> MELAKSANAKAN TUGAS PENGAMANAN PADA RUTAN KELAS IIA AMBON</p>
    </div>

    <table class="table-laporan mt-3">
        <thead>
            <tr>
                <th width="5%">NO</th>
                <th width="35%">NAMA PETUGAS</th>
                <th width="20%">PENEMPATAN POS</th>
                <th colspan="2" width="30%">PELAKSANAAN TUGAS</th>
                <th width="10%">PARAF</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_p = $conn->prepare("SELECT * FROM pos_atas_personel WHERE pos_id = ?");
            $stmt_p->bind_param("i", $id_laporan);
            $stmt_p->execute();
            $res_p = $stmt_p->get_result();

            if ($data['status_pos'] == 'Kosong') {
                echo "<tr><td colspan='6' class='text-center py-4 fw-bold fs-5' style='color:#ccc'>POS TIDAK DITEMPATI</td></tr>";
            } else if ($res_p->num_rows > 0) {
                $no_p = 1;
                while($p = $res_p->fetch_assoc()) {
                    echo "<tr>
                            <td align='center'>".$no_p++."</td>
                            <td class='fw-bold'>".$p['nama_petugas']."</td>
                            <td align='center'>".$data['nama_pos']."</td>
                            <td align='center'>JAM ".date('H:i', strtotime($p['jam_mulai']))."</td>
                            <td align='center'>JAM ".date('H:i', strtotime($p['jam_selesai']))."</td>
                            <td align='center'><i class='bi bi-check2 text-success'></i></td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='6' align='center'>Data Kosong</td></tr>"; }
            ?>
        </tbody>
    </table>

    <div style="font-size: 13px; font-weight: bold; margin-bottom: 3px; text-align: center;">DAFTAR BARANG INVENTARIS POS</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th width="5%">NO</th>
                <th>NAMA BARANG</th>
                <th width="15%">JUMLAH</th>
                <th width="15%">KONDISI</th>
                <th>KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_i = $conn->prepare("SELECT * FROM pos_atas_inventaris WHERE pos_id = ?");
            $stmt_i->bind_param("i", $id_laporan);
            $stmt_i->execute();
            $res_i = $stmt_i->get_result();
            if ($res_i->num_rows > 0) {
                $no_i = 1;
                while($i = $res_i->fetch_assoc()) {
                    echo "<tr>
                            <td align='center'>".$no_i++."</td>
                            <td>".$i['nama_barang']."</td>
                            <td align='center'>".$i['jumlah']."</td>
                            <td align='center'>".$i['kondisi']."</td>
                            <td>".$i['keterangan']."</td>
                          </tr>";
                }
            } else { echo "<tr><td colspan='5' align='center'>-</td></tr>"; }
            ?>
        </tbody>
    </table>

    <div style="font-size: 13px; margin-bottom: 5px; text-align:center;"><b>Uraian kegiatan selama melaksanakan tugas pada <?= $data['nama_pos'] ?></b></div>
    <table class="table-laporan">
        <thead>
            <tr><th width="8%">M</th><th width="8%">K</th><th class="align-middle">RINCIAN PELAKSANAAN TUGAS</th></tr>
        </thead>
        <tbody>
            <?php
            if($data['status_pos'] == 'Kosong') {
                echo "<tr><td colspan='3' class='text-center py-5 fs-4' style='letter-spacing:10px; color:#ddd'>POS TIDAK DITEMPATI</td></tr>";
            } else {
                $stmt_u = $conn->prepare("SELECT * FROM pos_atas_uraian WHERE pos_id = ? ORDER BY jam_masuk ASC");
                $stmt_u->bind_param("i", $id_laporan);
                $stmt_u->execute();
                $res_u = $stmt_u->get_result();
                if ($res_u->num_rows > 0) {
                    while($u = $res_u->fetch_assoc()) {
                        echo "<tr>
                                <td align='center'>".date('H:i', strtotime($u['jam_masuk']))."</td>
                                <td align='center'>".date('H:i', strtotime($u['jam_keluar']))."</td>
                                <td>" . nl2br(htmlspecialchars($u['uraian'])) . "</td>
                              </tr>";
                    }
                } else { echo "<tr><td colspan='3' align='center'>-</td></tr>"; }
            }
            ?>
        </tbody>
    </table>

    <div class="p-2 border" style="font-size: 13px; border: 1px solid black !important;">
        <b>Informasi Penting (Forting) :</b> <?= htmlspecialchars($data['info_penting']) ?: '-' ?><br>
        <b>Instruksi Pimpinan :</b> <?= htmlspecialchars($data['instruksi_pimpinan']) ?: '-' ?><br>
        <b>Instruksi Lainnya :</b> <?= htmlspecialchars($data['instruksi_lainnya']) ?: '-' ?>
    </div>

    <div class="row mt-5">
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <b>Yang Menerima :<br>PETUGAS POS ATAS</b>
                <div>
                    <?php $qr_penerima = get_verification_qr($data, 'Anggota Jaga', 'status_penerima', $tempDir); ?>
                    <?php if($qr_penerima): ?> <img src="<?= $qr_penerima ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_penerima != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_penerima) ?></span></b>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b><br>Yang Menyerahkan :<br>PETUGAS POS ATAS</b>
                <div>
                    <i class="bi bi-qr-code text-success" style="font-size: 3rem;"></i><br>
                    <span class="text-success fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span>
                </div>
                <b><span class="text-decoration-underline"><?= strtoupper($data['petugas_penyerah']) ?></span></b>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <b>Diketahui / disahkan oleh :<br>Ka KPR</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><span class="<?= $nama_kpr != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_kpr) ?></span></b>
            </div>
        </div>

        <div class="col-6 text-center">
            <div class="stamp-box border-0">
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
    
    // Pastikan user berhak dan laporannya belum di-ACC
    if ($my_role_map && $data[$my_role_map['status']] != 'Terverifikasi' && $data[$my_role_map['status']] != 'Sah'): ?>
    <div class="mt-4 p-3 border rounded bg-light d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2" style="color: #00897b;">OTORISASI PENGESAHAN: <?= strtoupper($_SESSION['role']) ?></h6>
            
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control" style="border-color: #00897b;" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn text-white fw-bold" style="background-color: #00897b;">SAHKAN SEKARANG</button>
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
        confirmButtonColor: '#00897b',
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