<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_penggeledahan';</script>";
    exit();
}

$stmt_utama = $conn->prepare("SELECT * FROM penggeledahan WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$data = $stmt_utama->get_result()->fetch_assoc();

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='rekap_penggeledahan';</script>";
    exit();
}

$valid_roles = [
    'Komandan Jaga'          => ['status' => 'status_koma', 'nilai' => 'Terverifikasi'],
    'Kepala Regu Pengamanan' => ['status' => 'status_koma', 'nilai' => 'Terverifikasi'],
    'KPR'                    => ['status' => 'status_kpr', 'nilai' => 'Terverifikasi'],
    'Ka. KPR'                => ['status' => 'status_kpr', 'nilai' => 'Terverifikasi'],
    'Karutan'                => ['status' => 'status_karutan', 'nilai' => 'Sah'],
    'Ka. Rutan'              => ['status' => 'status_karutan', 'nilai' => 'Sah']
];

if (isset($_POST['verifikasi_laporan'])) {
    $role_session = $_SESSION['role'];
    if(isset($valid_roles[$role_session])) {
        $my_role_map = $valid_roles[$role_session];
        $kolom_status = $my_role_map['status'];
        $nilai_status = $my_role_map['nilai'];

        $pass_input = $_POST['passphrase']; 
        $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
        
        $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
        $stmt_user->bind_param("i", $_SESSION['id']);
        $stmt_user->execute();
        $u_data = $stmt_user->get_result()->fetch_assoc();

        if ($u_data && password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
            
            // HANYA UPDATE STATUS SAJA, KARENA KOLOM NAMA_PENGESAH_KOMA DLL TIDAK ADA DI DB
            $query_upd = "UPDATE penggeledahan SET $kolom_status = ? WHERE id = ?";
            $stmt_upd = $conn->prepare($query_upd);
            $stmt_upd->bind_param("si", $nilai_status, $id_laporan);
            
            if ($stmt_upd->execute()) {
                // Jika yang verifikasi Karutan, update juga status_sah dan disahkan_oleh
                if (in_array($_SESSION['role'], ['Karutan', 'Ka. Rutan'])) {
                    $nama_pengesah = $_SESSION['nama'];
                    $query_sah = "UPDATE penggeledahan SET status_sah = 'Sah', disahkan_oleh = ?, tgl_sah = NOW() WHERE id = ?";
                    $stmt_sah = $conn->prepare($query_sah);
                    $stmt_sah->bind_param("si", $nama_pengesah, $id_laporan);
                    $stmt_sah->execute();
                }
                echo "<script>alert('Laporan Penggeledahan Berhasil Disahkan!'); window.location='verifikasi_penggeledahan?id=$id_laporan';</script>";
                exit();
            } else {
                echo "<script>alert('Gagal mengupdate status database!');</script>";
            }
        } else {
            echo "<script>alert('Passphrase atau Password Akun Salah!');</script>";
        }
    }
}

$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "SAH\nPenggeledahan\n$role_label\nID: " . $data['id'];
        $filePath = $tempDir . 'QR_GLDH_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

function getPejabatDetail($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role LIKE ? LIMIT 1");
    $search_role = "%" . $role_name . "%";
    $stmt->bind_param("s", $search_role);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) { return $res->fetch_assoc()['nama_lengkap']; }
    return 'PEJABAT BERWENANG';
}

$nama_pelapor = $data['nama_petugas'] ?? 'PETUGAS'; 

$nama_koma = ($data['status_koma'] == 'Terverifikasi') ? getPejabatDetail($conn, 'Komandan') : '==========================';

$nama_kpr = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : 
            (($data['status_kpr'] == 'Terverifikasi') ? getPejabatDetail($conn, 'KPR') : '==========================');

$nama_karutan = !empty($data['nama_pengesah_karutan']) ? $data['nama_pengesah_karutan'] : 
                (($data['status_karutan'] == 'Terverifikasi') ? getPejabatDetail($conn, 'Karutan') : '==========================');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Penggeledahan ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .kop-surat { text-align: center; border-bottom: 3px solid black; padding-bottom: 10px; margin-bottom: 20px; }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 6px; }
        .table-laporan th { background-color: #f8f9fa; text-align: center; }
        .stamp-box { text-align: center; font-size: 13px; display: flex; flex-direction: column; justify-content: space-between; height: 160px; }
        @media print { body { background: none; } .paper { margin: 0; box-shadow: none; border: none; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <button onclick="window.history.back()" class="btn text-white fw-bold" style="background-color: #b71c1c;">Kembali</button>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    <div class="kop-surat">
        <h4 class="fw-bold mb-0">RUMAH TAHANAN NEGARA KELAS IIA AMBON</h4>
        <h6 class="fw-bold text-decoration-underline mt-2">BERITA ACARA PENGGELEDAHAN / INSPEKSI MENDADAK</h6>
        <div class="small">NOMOR: BAP/RTA/<?= date('Y/m', strtotime($data['tanggal'])) ?>/<?= str_pad($id_laporan, 3, '0', STR_PAD_LEFT) ?></div>
    </div>

    <div style="font-size: 13px; text-align: justify; line-height: 1.6;" class="mb-3">
        Pada hari ini, tanggal <b><?= date('d F Y', strtotime($data['tanggal'])) ?></b>, telah dilaksanakan kegiatan Penggeledahan Kamar/Blok Hunian Warga Binaan Pemasyarakatan pada Rutan Kelas IIA Ambon, dengan rincian sebagai berikut:
    </div>

    <table class="table table-borderless table-sm mb-4" style="font-size: 13px; margin-left: 20px;">
        <tr><td width="25%">Waktu Pelaksanaan</td><td width="2%">:</td><td><?= date('d M Y', strtotime($data['tanggal'])) ?> / <?= htmlspecialchars($data['waktu'] ?? '') ?> WIT</td></tr>
        <tr><td>Lokasi / Titik Geledah</td><td>:</td><td class="fw-bold"><?= strtoupper(htmlspecialchars($data['lokasi_geledah'])) ?></td></tr>
        <tr><td>Jenis Kegiatan</td><td>:</td><td><?= strtoupper(htmlspecialchars($data['jenis_geledah'] ?? '-')) ?></td></tr>
        <tr><td>WBP Terkait</td><td>:</td><td><?= strtoupper(htmlspecialchars($data['nama_wbp'] ?? 'Semua Penghuni Kamar')) ?></td></tr>
        <tr><td>Petugas Pelaksana</td><td>:</td><td><?= strtoupper(htmlspecialchars($nama_pelapor)) ?></td></tr>
    </table>

    <div style="font-size: 13px; font-weight: bold; margin-bottom: 5px;">DAFTAR BARANG BUKTI TEMUAN / SITAAN:</div>
    <table class="table-laporan">
        <thead>
            <tr><th width="5%">No</th><th width="35%">Nama Barang Bukti</th><th width="10%">Jumlah</th><th width="50%">Keterangan & Posisi Temuan</th></tr>
        </thead>
        <tbody>
            <?php
            $stmt_b = $conn->prepare("SELECT * FROM barang_sitaan WHERE penggeledahan_id = ?");
            $stmt_b->bind_param("i", $id_laporan);
            $stmt_b->execute();
            $res_b = $stmt_b->get_result();

            if ($res_b->num_rows > 0) {
                $no_b = 1;
                while($b = $res_b->fetch_assoc()) {
                    echo "<tr>
                            <td align='center'>".$no_b++."</td>
                            <td class='fw-bold'>".strtoupper(htmlspecialchars($b['nama_barang']))."</td>
                            <td align='center'>".htmlspecialchars($b['jumlah'])."</td>
                            <td>".htmlspecialchars($b['keterangan_barang'])."</td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='4' align='center'>NIHIL / AMAN (Tidak ditemukan barang terlarang)</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div style="font-size: 13px; text-align: justify; line-height: 1.6;" class="mt-4 mb-2">
        <b>HASIL / KETERANGAN TEMUAN LENGKAP:</b><br>
        <?= nl2br(htmlspecialchars($data['keterangan'] ?? '-')) ?>
    </div>

    <div style="font-size: 13px; text-align: justify; line-height: 1.6;" class="mt-3 mb-4">
        Demikian Berita Acara Penggeledahan ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya. Barang bukti (jika ada) telah diamankan sesuai dengan SOP yang berlaku.
    </div>

    <!-- TANDA TANGAN TAHAP 1 -->
    <div class="row mt-4">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Komandan Jaga</b>
                <div>
                    <?php $qr_koma = get_verification_qr($data, 'Komandan Jaga', 'status_koma', $tempDir); ?>
                    <?php if($qr_koma): ?> <img src="<?= $qr_koma ?>" width="70">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><u><span class="<?= $nama_koma != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_koma) ?></span></u></b>
            </div>
        </div>
        <div class="col-6 text-center">
            <div class="stamp-box">
                <span class="d-block mb-1">Ambon, <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <b>Petugas Pelaksana Geledah</b>
                <div class="py-2"><i class="bi bi-qr-code text-danger" style="font-size: 2.5rem;"></i><br><span class="text-danger fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span></div>
                <b><u><?= strtoupper($nama_pelapor) ?></u></b>
            </div>
        </div>
    </div>

    <!-- TANDA TANGAN TAHAP 2 -->
    <div class="row mt-3">
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Mengetahui,<br>Kepala Rutan Kelas IIA Ambon</b>
                <div>
                    <?php $qr_karutan = get_verification_qr($data, 'Ka. Rutan', 'status_karutan', $tempDir); ?>
                    <?php if($qr_karutan): ?> <img src="<?= $qr_karutan ?>" width="70">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><u><span class="<?= $nama_karutan != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_karutan) ?></span></u></b>
            </div>
        </div>
        <div class="col-6 text-center">
            <div class="stamp-box">
                <b>Menyetujui,<br>Kepala Kesatuan Pengamanan (KPR)</b>
                <div>
                    <?php $qr_kpr = get_verification_qr($data, 'KA. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="70">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <b><u><span class="<?= $nama_kpr != '==========================' ? 'text-decoration-underline' : '' ?>"><?= strtoupper($nama_kpr) ?></span></u></b>
            </div>
        </div>
    </div>

    <!-- FORM OTORISASI BERJENJANG -->
    <div class="mt-5 d-print-none">
        <?php 
        $role_session = $_SESSION['role'] ?? '';
        $tampil_form = false;
        $pesan_status = "";

        // Mengatasi kemungkinan nilai NULL di database
        $st_koma = $data['status_koma'] ?? 'Belum';
        $st_kpr = $data['status_kpr'] ?? 'Belum';
        $st_karutan = $data['status_karutan'] ?? 'Belum';

        // Tentukan giliran siapa sekarang
        $giliran = 'Komandan Jaga';
        if ($st_koma == 'Terverifikasi' || $st_koma == 'Sah') $giliran = 'KPR';
        if ($st_kpr == 'Terverifikasi' || $st_kpr == 'Sah') $giliran = 'Karutan';
        if ($st_karutan == 'Terverifikasi' || $st_karutan == 'Sah') $giliran = 'Selesai';

        // Cek apakah user saat ini berhak memvalidasi
        if (in_array($role_session, ['Komandan Jaga', 'Kepala Regu Pengamanan']) && $giliran == 'Komandan Jaga') {
            $tampil_form = true;
        } else if (in_array($role_session, ['KPR', 'Ka. KPR']) && $giliran == 'KPR') {
            $tampil_form = true;
        } else if (in_array($role_session, ['Karutan', 'Ka. Rutan']) && $giliran == 'Karutan') {
            $tampil_form = true;
        } else {
            // Berikan pesan informasi kepada user yang tidak berhak
            if ($giliran == 'Selesai') {
                $pesan_status = "<div class='alert alert-success fw-bold text-center'><i class='bi bi-check-circle-fill me-2'></i>Dokumen ini telah sah dan diverifikasi sepenuhnya.</div>";
            } else {
                $pesan_status = "<div class='alert alert-warning text-center border-warning border-2 p-3'><i class='bi bi-info-circle-fill me-2'></i>Anda login sebagai <b>$role_session</b>. Form pengesahan disembunyikan karena dokumen ini sedang menunggu antrean validasi dari: <b class='text-danger'>$giliran</b>.</div>";
            }
        }

        if ($tampil_form): ?>
        <div class="p-4 border-top border-primary border-3 bg-primary bg-opacity-10 rounded shadow-sm text-center">
            <form action="" method="POST" id="formVerifikasiGeledah">
                <h6 class="fw-bold mb-2 text-primary"><i class="bi bi-shield-lock-fill me-2"></i>OTORISASI PENGESAHAN: <?= strtoupper($role_session) ?></h6>
                <p class="small text-muted mb-3">Masukkan Passphrase Anda untuk memberikan validasi pada laporan ini.</p>
                
                <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
                <input type="hidden" name="verifikasi_laporan" value="1"> 
                
                <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                    <input type="password" name="passphrase" id="passphraseField" class="form-control border-primary" placeholder="Ketik Passphrase Anda..." required>
                    <button type="button" id="btnVerifikasi" class="btn btn-primary fw-bold"><i class="bi bi-check-circle me-1"></i> SAHKAN B.A.P</button>
                </div>
            </form>
        </div>
        <?php else: 
            
            echo $pesan_status;
        endif; ?>
    </div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('btnVerifikasi')?.addEventListener('click', function() {
    let ps = document.getElementById('passphraseField').value;
    if(!ps) return Swal.fire('Error', 'Passphrase wajib diisi!', 'error');

    Swal.fire({
        title: 'Validasi Ganda', 
        text: 'Masukkan Password Akun Anda untuk konfirmasi akhir:', 
        input: 'password', 
        showCancelButton: true, 
        confirmButtonColor: '#0d47a1', 
        confirmButtonText: 'Sahkan B.A.P',
        preConfirm: (pwd) => { if (!pwd) Swal.showValidationMessage('Password Akun wajib diisi!'); return pwd; }
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.getElementById('formVerifikasiGeledah');
            const i = document.createElement('input'); 
            i.type = 'hidden'; 
            i.name = 'password_verifikasi_final'; 
            i.value = result.value;
            f.appendChild(i); 
            f.submit();
        }
    });
});
</script>
</body>
</html>