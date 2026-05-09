<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
require_once 'temp_qr/generate_qr_lokal.php';

// Ambil ID dengan aman (baik dari GET maupun POST)
$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id <= 0) {
    echo "<script>alert('ID Laporan tidak valid!'); window.location='rekap_kejadian';</script>";
    exit();
}

// ==========================================
// 1. LOGIKA PEMROSESAN VERIFIKASI (SUBMIT)
// ==========================================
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
        $kolom_status = $valid_roles[$role_session]['status'];
        $nilai_status = $valid_roles[$role_session]['nilai'];

        $pass_input = $_POST['passphrase']; 
        $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
        
        $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
        $stmt_user->bind_param("i", $_SESSION['id']);
        $stmt_user->execute();
        $u_data = $stmt_user->get_result()->fetch_assoc();

        if ($u_data && password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
            
            // Update status verifikasi sesuai role
            $query_upd = "UPDATE laporan_kejadian SET $kolom_status = ? WHERE id = ?";
            $stmt_upd = $conn->prepare($query_upd);
            $stmt_upd->bind_param("si", $nilai_status, $id);
            
            if ($stmt_upd->execute()) {
                // Khusus Karutan, update status final dan siapa yang mengesahkan
                if (in_array($_SESSION['role'], ['Karutan', 'Ka. Rutan'])) {
                    $nama_pengesah = $_SESSION['nama'];
                    $query_sah = "UPDATE laporan_kejadian SET status_sah = 'Sah', disahkan_oleh = ?, tgl_sah = NOW() WHERE id = ?";
                    $stmt_sah = $conn->prepare($query_sah);
                    $stmt_sah->bind_param("si", $nama_pengesah, $id);
                    $stmt_sah->execute();
                }
                echo "<script>alert('Laporan Kejadian Berhasil Diverifikasi!'); window.location='detail_kejadian?id=$id';</script>";
                exit();
            }
        } else {
            echo "<script>alert('Passphrase atau Password Akun Salah!');</script>";
        }
    }
}

// ==========================================
// 2. MENGAMBIL DATA UNTUK DITAMPILKAN
// ==========================================
$query = "SELECT * FROM laporan_kejadian WHERE id = ?";
$stmt_data = $conn->prepare($query);
$stmt_data->bind_param("i", $id);
$stmt_data->execute();
$row = $stmt_data->get_result()->fetch_assoc();

if (!$row) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='rekap_kejadian';</script>";
    exit();
}

$file_koma = "QR_" . $id . "_koma";
$file_kpr  = "QR_" . $id . "_kpr";
$file_karutan = "QR_" . $id . "_karutan";

// Fungsi untuk mengambil nama pejabat jika sudah verifikasi
function getPejabatDetail($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role LIKE ? LIMIT 1");
    $search_role = "%" . $role_name . "%";
    $stmt->bind_param("s", $search_role);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['nama_lengkap'] : 'PEJABAT BERWENANG';
}

$nama_koma = ($row['status_koma'] == 'Terverifikasi' || $row['status_koma'] == 'Sah') ? getPejabatDetail($conn, 'Komandan') : 'MENUNGGU PENGESAHAN';
$nama_kpr = ($row['status_kpr'] == 'Terverifikasi' || $row['status_kpr'] == 'Sah') ? getPejabatDetail($conn, 'KPR') : 'MENUNGGU PENGESAHAN';
$nama_karutan = ($row['status_karutan'] == 'Sah') ? getPejabatDetail($conn, 'Karutan') : 'MENUNGGU PENGESAHAN';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Detail Laporan Kejadian - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .action-bar { max-width: 900px; margin: 20px auto 0 auto; }
        .paper { background: white; padding: 50px 60px; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); max-width: 900px; margin: 20px auto 50px auto; }
        .kop-surat { border-bottom: 4px double #000; padding-bottom: 15px; margin-bottom: 30px; }
        .label-title { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: #6c757d; font-weight: 700; margin-bottom: 5px; }
        .info-text { font-size: 1.1rem; font-weight: 600; color: #212529; }
        .kronologi-box { background-color: #f8f9fa; border-left: 5px solid #0d6efd; padding: 20px 25px; border-radius: 0 8px 8px 0; line-height: 1.8; text-align: justify; color: #333; }
        .ttd-section { margin-top: 60px; }
        .ttd-box { text-align: center; font-size: 0.85rem; }
        .qr-wrapper { min-height: 140px; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .qr-img { width: 105px; height: 105px; padding: 5px; border: 1px solid #e9ecef; border-radius: 8px; background: #fff; margin-bottom: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        @media print { body { background: white; } .paper { box-shadow: none; padding: 0; margin: 0; border-radius: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>

<div class="container action-bar d-flex justify-content-between align-items-center no-print">
    <a href="rekap_kejadian" class="btn btn-outline-dark btn-sm rounded-pill px-4 fw-bold shadow-sm bg-white">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <button onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm">
        <i class="bi bi-printer me-1"></i> Cetak Laporan
    </button>
</div>

<div class="paper">
    <div class="kop-surat text-center">
        <h5 class="mb-1 fw-bold text-uppercase">Kementerian Hukum dan Hak Asasi Manusia RI</h5>
        <h6 class="mb-1 text-uppercase">Kantor Wilayah Maluku</h6>
        <h5 class="fw-bold text-uppercase mb-1">Rumah Tahanan Negara Kelas IIA Ambon</h5>
        <small class="text-muted">Jl. Laksdya Leo Wattimena, Ambon, Maluku</small>
    </div>

    <h5 class="text-center fw-bold mb-5" style="text-decoration: underline;">LAPORAN ATENSI KEJADIAN</h5>
    
    <div class="row mb-4 g-4">
        <div class="col-md-8">
            <div class="label-title">Perihal Kejadian</div>
            <div class="info-text text-primary"><?= htmlspecialchars($row['judul_kejadian']) ?></div>
        </div>
        <div class="col-md-4 border-start">
            <div class="label-title">Tanggal Laporan</div>
            <div class="info-text"><?= date('d F Y', strtotime($row['tanggal'])) ?></div>
        </div>
    </div>

    <div class="mb-4 mt-5">
        <div class="label-title mb-2"><i class="bi bi-card-text me-1"></i> Uraian Kronologi Kejadian:</div>
        <div class="kronologi-box">
            <?= nl2br(htmlspecialchars($row['kronologi'])) ?>
        </div>
    </div>

    <div class="row ttd-section">
        <div class="col-4 ttd-box">
            <div class="fw-bold text-muted mb-2">KOMANDAN JAGA<br><small class="fw-normal">(YANG MENERIMA)</small></div>
            <div class="qr-wrapper">
                <?php if($row['status_koma'] == 'Terverifikasi' || $row['status_koma'] == 'Sah'): ?>
                    <?php 
                        $txt_koma = "Laporan ID $id diverifikasi oleh Komandan Jaga pada " . $row['tanggal'];
                        $img_koma = tampilkanQR($txt_koma, $file_koma);
                    ?>
                    <img src="<?= $img_koma ?>" class="qr-img" alt="QR Koma">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">DIGITAL SIGNED</span>
                <?php else: ?>
                    <span class="text-danger fst-italic">Belum Verifikasi</span>
                <?php endif; ?>
            </div>
            <div class="mt-3 fw-bold text-uppercase text-decoration-underline"><?= $nama_koma ?></div>
        </div>

        <div class="col-4 ttd-box">
            <div class="fw-bold text-muted mb-2">DIPERIKSA OLEH<br><small class="fw-normal">KA. KPR</small></div>
            <div class="qr-wrapper">
                <?php if($row['status_kpr'] == 'Terverifikasi' || $row['status_kpr'] == 'Sah'): ?>
                    <?php 
                        $txt_kpr = "Laporan ID $id disetujui oleh Ka. KPR pada " . $row['tanggal'];
                        $img_kpr = tampilkanQR($txt_kpr, $file_kpr);
                    ?>
                    <img src="<?= $img_kpr ?>" class="qr-img" alt="QR KPR">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle">DIGITAL SIGNED</span>
                <?php else: ?>
                    <span class="text-danger fst-italic">Belum Verifikasi</span>
                <?php endif; ?>
            </div>
            <div class="mt-3 fw-bold text-uppercase text-decoration-underline"><?= $nama_kpr ?></div>
        </div>

        <div class="col-4 ttd-box">
            <div class="fw-bold text-muted mb-2">MENGETAHUI<br><small class="fw-normal">KEPALA RUTAN</small></div>
            <div class="qr-wrapper">
                <?php if($row['status_karutan'] == 'Sah'): ?>
                    <?php 
                        $txt_final = "Laporan ID $id DISAHKAN oleh Kepala Rutan Ambon.";
                        $img_final = tampilkanQR($txt_final, $file_karutan);
                    ?>
                    <img src="<?= $img_final ?>" class="qr-img" alt="QR Karutan">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i> SAH</span>
                <?php else: ?>
                    <span class="text-danger fst-italic">Belum Disahkan</span>
                <?php endif; ?>
            </div>
            <div class="mt-3 fw-bold text-uppercase text-decoration-underline"><?= $nama_karutan ?></div>
        </div>
    </div>

    <!-- ==========================================
         3. BLOK FORM OTORISASI BERJENJANG
         ========================================== -->
    <div class="mt-5 d-print-none">
        <?php 
        $role_session = $_SESSION['role'] ?? '';
        $tampil_form = false;
        $pesan_status = "";

        $st_koma = $row['status_koma'] ?? 'Belum';
        $st_kpr = $row['status_kpr'] ?? 'Belum';
        $st_karutan = $row['status_karutan'] ?? 'Belum';

        // Tentukan giliran verifikasi
        $giliran = 'Komandan Jaga';
        if ($st_koma == 'Terverifikasi' || $st_koma == 'Sah') $giliran = 'KPR';
        if ($st_kpr == 'Terverifikasi' || $st_kpr == 'Sah') $giliran = 'Karutan';
        if ($st_karutan == 'Sah') $giliran = 'Selesai';

        // Pengecekan Hak Akses Form
        if (in_array($role_session, ['Komandan Jaga', 'Kepala Regu Pengamanan']) && $giliran == 'Komandan Jaga') {
            $tampil_form = true;
        } else if (in_array($role_session, ['KPR', 'Ka. KPR']) && $giliran == 'KPR') {
            $tampil_form = true;
        } else if (in_array($role_session, ['Karutan', 'Ka. Rutan']) && $giliran == 'Karutan') {
            $tampil_form = true;
        } else {
            // Tampilkan info estafet jika user adalah salah satu penandatangan
            if ($giliran == 'Selesai') {
                $pesan_status = "<div class='alert alert-success fw-bold text-center mt-4'><i class='bi bi-check-circle-fill me-2'></i>Laporan Atensi Kejadian ini telah sah dan diverifikasi sepenuhnya.</div>";
            } else if (in_array($role_session, array_keys($valid_roles))) {
                $pesan_status = "<div class='alert alert-warning text-center border-warning border-2 p-3 mt-4'><i class='bi bi-info-circle-fill me-2'></i>Anda login sebagai <b>$role_session</b>. Form pengesahan disembunyikan karena dokumen ini sedang menunggu antrean validasi dari: <b class='text-danger'>$giliran</b>.</div>";
            }
        }

        if ($tampil_form): ?>
        <div class="p-4 border-top border-primary border-3 bg-primary bg-opacity-10 rounded shadow-sm text-center mt-4">
            <form action="" method="POST" id="formVerifikasiKejadian">
                <h6 class="fw-bold mb-2 text-primary"><i class="bi bi-shield-lock-fill me-2"></i>OTORISASI PENGESAHAN: <?= strtoupper($role_session) ?></h6>
                <p class="small text-muted mb-3">Masukkan Passphrase Anda untuk memberikan validasi pada laporan kejadian ini.</p>
                
                <input type="hidden" name="id_laporan" value="<?= $id ?>">
                <input type="hidden" name="verifikasi_laporan" value="1"> 
                
                <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                    <input type="password" name="passphrase" id="passphraseField" class="form-control border-primary" placeholder="Ketik Passphrase Anda..." required>
                    <button type="button" id="btnVerifikasi" class="btn btn-primary fw-bold"><i class="bi bi-check-circle me-1"></i> SAHKAN LAPORAN</button>
                </div>
            </form>
        </div>
        <?php else: 
            echo $pesan_status;
        endif; ?>
    </div>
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
        confirmButtonText: 'Sahkan Laporan',
        preConfirm: (pwd) => { if (!pwd) Swal.showValidationMessage('Password Akun wajib diisi!'); return pwd; }
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.getElementById('formVerifikasiKejadian');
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