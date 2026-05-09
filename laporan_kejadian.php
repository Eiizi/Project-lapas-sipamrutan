<?php
session_start();
require_once 'config/koneksi.php';
if (!isset($_SESSION['nama']) || !isset($_SESSION['id'])) {
    header("Location: login");
    exit();
}

$user_id = $_SESSION['id'];
$message = "";

if (isset($_POST['simpan_laporan'])) {
    if (isset($_POST['password_verifikasi_user'])) {
        
        $judul_kejadian     = mysqli_real_escape_string($conn, $_POST['judul_kejadian']);
        $petugas_pelapor    = mysqli_real_escape_string($conn, $_POST['petugas_pelapor']);
        $kronologi          = mysqli_real_escape_string($conn, $_POST['kronologi']);
        $kategori           = mysqli_real_escape_string($conn, $_POST['kategori']);
        $passphrase_input   = $_POST['passphrase']; 
        $password_akun      = $_POST['password_verifikasi_user']; 
        $query_user = $conn->query("SELECT password, passphrase_verif FROM users WHERE id = '$user_id'");
        $user_data  = $query_user->fetch_assoc();

        if ($user_data) {
            $pwd_match = password_verify($password_akun, $user_data['password']);
            $ps_match  = password_verify($passphrase_input, $user_data['passphrase_verif']);

            if ($pwd_match && $ps_match) {
                $status_awal = "Belum"; 
                
                $sql = "INSERT INTO laporan_kejadian (
                            judul_kejadian, 
                            petugas_pelapor, 
                            kronologi, 
                            kategori, 
                            status_koma, 
                            status_kpr, 
                            status_karutan, 
                            status_sah,
                            passphrase_verif
                        ) VALUES (
                            '$judul_kejadian', 
                            '$petugas_pelapor', 
                            '$kronologi', 
                            '$kategori', 
                            '$status_awal', 
                            '$status_awal', 
                            '$status_awal', 
                            '$status_awal', 
                            '$passphrase_input'
                        )";

                if ($conn->query($sql) === TRUE) {
                    $nama_user = $_SESSION['nama'];
                    $conn->query("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas) VALUES ('$user_id', '$nama_user', 'Melaporkan Kejadian: $judul_kejadian')");

                    $message = "
                    <div class='alert alert-success border-0 shadow-lg d-flex align-items-center animate__animated animate__fadeIn' role='alert'>
                        <i class='bi bi-check-circle-fill fs-4 me-3'></i>
                        <div>
                            <strong>Laporan Berhasil Dikirim!</strong><br>
                            Menunggu verifikasi berjenjang (Komandan Jaga -> KPR -> Karutan).
                        </div>
                    </div>";
                } else {
                    $message = "<div class='alert alert-danger shadow-sm'>Gagal: " . $conn->error . "</div>";
                }
            } else {
                $error_msg = !$pwd_match ? "Password Akun Salah!" : "Kode Pengesahan (Passphrase) Tidak Cocok!";
                $message = "
                <div class='alert alert-danger border-0 shadow-lg d-flex align-items-center animate__animated animate__shakeX' role='alert'>
                    <i class='bi bi-shield-slash-fill fs-4 me-3'></i>
                    <div>
                        <strong>Otorisasi Gagal!</strong> $error_msg
                    </div>
                </div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        :root { --incident-red: #990000; }
        body { background-color: #f1f3f6; font-family: 'Inter', sans-serif; }
        .nav-emergency { background: #1a1a1a; border-bottom: 3px solid var(--incident-red); padding: 1rem 0; }
        .card-incident { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .card-header-main { background: white; border-bottom: 1px solid #eee; border-radius: 20px 20px 0 0 !important; padding: 25px; }
        .form-label { font-weight: 700; color: #555; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.8px; }
        .form-control, .form-select { border-radius: 12px; border: 1.5px solid #e0e0e0; padding: 12px; transition: 0.3s; }
        .info-sidebar { background: var(--incident-red); color: white; border-radius: 15px; padding: 20px; }
        .signature-section { background: #fff3f3; border: 2px dashed #ffcccc; border-radius: 15px; padding: 20px; }
        .btn-submit { background: #1a1a1a; color: white; border-radius: 10px; padding: 12px 25px; font-weight: 600; border: none; transition: 0.3s; }
        .btn-submit:hover { background: var(--incident-red); transform: translateY(-2px); }
    </style>
</head>
<body>

<nav class="nav-emergency py-3 mb-4 shadow-sm">
    <div class="container d-flex align-items-center">
        
        <a href="index" class="btn btn-light btn-sm text-dark fw-bold me-3 shadow-sm" style="border-radius: 8px;">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>

        <span class="text-white fw-bold d-flex align-items-center fs-5 mb-0">
            <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i> LAPORAN KEJADIAN
        </span>
        
    </div>
</nav>

<div class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-4 order-lg-2">
            <div class="info-sidebar animate__animated animate__fadeInRight">
                <h5 class="fw-bold"><i class="bi bi-shield-lock me-2"></i>Keamanan Berjenjang</h5>
                <p class="small opacity-75">Laporan ini memerlukan verifikasi password login dan kode pengesahan personal Anda.</p>
                <hr class="opacity-25">
                <div class="ms-1">
                    <small class="d-block opacity-75">Petugas Pelapor:</small>
                    <span class="fw-bold"><?= $_SESSION['nama']; ?></span>
                </div>
            </div>
        </div>

        <div class="col-lg-8 order-lg-1">
            <?= $message ?>
            <div class="card card-incident animate__animated animate__fadeInUp">
                <div class="card-header-main">
                    <h5 class="fw-bold text-dark mb-1">Berita Acara Kejadian</h5>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form id="formLaporan" action="" method="POST">
                        <div class="row g-4">
                            <div class="col-md-7">
                                <label class="form-label">Judul / Perihal Insiden</label>
                                <input type="text" name="judul_kejadian" id="judul_kejadian" class="form-control" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Tingkat Klasifikasi</label>
                                <select name="kategori" class="form-select border-danger-subtle fw-bold text-danger">
                                    <option value="Ringan">⚠️ RINGAN</option>
                                    <option value="Sedang">🚨 SEDANG</option>
                                    <option value="Berat">🆘 BERAT</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Uraian Kronologi</label>
                                <textarea name="kronologi" id="kronologi" class="form-control" rows="6" required></textarea>
                            </div>

                            <input type="hidden" name="petugas_pelapor" value="<?= $_SESSION['nama']; ?>">

                            <div class="col-md-12">
                                <div class="signature-section">
                                    <div class="row align-items-center">
                                        <div class="col-md-6 mb-3 mb-md-0">
                                            <h6 class="fw-bold mb-1 text-danger"><i class="bi bi-vector-pen me-2"></i>Digital Signature</h6>
                                            <p class="small text-muted mb-0">Masukkan Kode Pengesahan sesuai profil Anda.</p>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="input-group">
                                                <input type="password" id="passphrase_input" name="passphrase" class="form-control border-danger-subtle" placeholder="Kode Pengesahan" required>
                                                <button type="button" id="btnKirim" class="btn btn-submit">KIRIM</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$('#btnKirim').on('click', function() {
    let ps = $('#passphrase_input').val();
    let judul = $('#judul_kejadian').val();
    let kronologi = $('#kronologi').val();
    
    if(!ps || !judul || !kronologi) {
        return Swal.fire('Error', 'Harap lengkapi semua field dan Kode Pengesahan!', 'error');
    }

    // Sensor visual untuk konfirmasi
    let ps_hidden = '*'.repeat(ps.length);

    Swal.fire({
        title: 'Konfirmasi Password Akun',
        text: 'Laporan akan disahkan secara digital dengan kode: ' + ps_hidden,
        input: 'password',
        inputLabel: 'Masukkan Password Login Anda',
        inputPlaceholder: 'Password Akun...',
        showCancelButton: true,
        confirmButtonText: 'Sahkan Laporan',
        confirmButtonColor: '#990000',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({
                type: 'hidden', 
                name: 'password_verifikasi_user', 
                value: res.value
            }).appendTo('#formLaporan');
            
            $('<input>').attr({
                type: 'hidden', 
                name: 'simpan_laporan', 
                value: '1'
            }).appendTo('#formLaporan');
            
            $('#formLaporan').submit();
        }
    });
});
</script>
</body>
</html>