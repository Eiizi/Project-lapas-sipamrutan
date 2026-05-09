<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

$id_user = $_SESSION['id']; 
$message = "";
$query = $conn->query("SELECT * FROM users WHERE id = '$id_user'");
$user  = $query->fetch_assoc();

if (isset($_POST['update_profil'])) {
    $nama_lengkap  = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email         = mysqli_real_escape_string($conn, $_POST['email']);
    $no_wa         = mysqli_real_escape_string($conn, $_POST['no_wa']); 
    $nip           = mysqli_real_escape_string($conn, $_POST['nip']); 
    
    $password_baru   = $_POST['password_baru'];
    
    $foto_name = $user['foto'];
    $target_dir = "img_profiles/";
    
    // Proses Upload Foto
    if (!empty($_FILES['foto']['name'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed_ext = array("jpg", "jpeg", "png");

        if (in_array($ext, $allowed_ext)) {
            $new_foto_name = "PROF_" . $user['username'] . "_" . time() . "." . $ext;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_dir . $new_foto_name)) {
                if ($user['foto'] != 'default.png' && file_exists($target_dir . $user['foto'])) {
                    unlink($target_dir . $user['foto']);
                }
                $foto_name = $new_foto_name;
            }
        } else {
            $message = "<div class='alert alert-danger shadow-sm'>Format foto harus JPG, JPEG, atau PNG!</div>";
        }
    }

    if (empty($message)) {
        // Teknik Array untuk Query SQL Dinamis yang bersih
        $update_fields = [
            "nama_lengkap='$nama_lengkap'",
            "email='$email'",
            "no_wa='$no_wa'",
            "nip='$nip'",
            "foto='$foto_name'",
            "is_first_login=0"
        ];

        // Jika Password diisi, tambahkan ke query
        if (!empty($password_baru)) {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            $update_fields[] = "password='$hashed_password'";
        }

        // Gabungkan array menjadi string query
        $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id='$id_user'";

        if ($conn->query($sql)) {
            $_SESSION['nama'] = $nama_lengkap;
            $_SESSION['foto'] = $foto_name;
            $message = "<div class='alert alert-success animate__animated animate__fadeIn shadow-sm'><i class='bi bi-check-circle me-2'></i>Profil dan Keamanan berhasil diperbarui!</div>";
            
            // Refresh data user setelah update
            $query = $conn->query("SELECT * FROM users WHERE id = '$id_user'");
            $user  = $query->fetch_assoc();
        } else {
            $message = "<div class='alert alert-danger'>Gagal memperbarui data: " . $conn->error . "</div>";
        }
    }
}

$path_foto_tampil = "img_profiles/" . ($user['foto'] ?: 'default.png');
if (!file_exists($path_foto_tampil)) {
    $path_foto_tampil = "img_profiles/default.png";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Profil Saya - SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        :root { --primary: #0d47a1; --accent: #ffc107; }
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .navbar { background: var(--primary); border-bottom: 3px solid var(--accent); }
        .profile-card { border-radius: 20px; border: none; overflow: hidden; }
        .profile-header { background: linear-gradient(45deg, #0d47a1, #1a237e); color: white; padding: 40px 20px; }
        .user-img-lg { width: 130px; height: 130px; object-fit: cover; border-radius: 50%; border: 5px solid rgba(255,255,255,0.3); background: #fff; }
        .btn-update { background: var(--primary); color: white; border-radius: 10px; padding: 12px; font-weight: 600; border: none; transition: 0.3s; }
        .btn-update:hover { background: #0a3d8d; color: white; transform: translateY(-2px); }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 0.25rem rgba(13, 71, 161, 0.1); }
    </style>
</head>
<body>

<nav class="navbar navbar-dark sticky-top shadow-sm mb-5">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index">
            <i class="bi bi-arrow-left-circle me-2"></i> KEMBALI KE DASHBOARD
        </a>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="profile-card shadow-lg animate__animated animate__fadeIn">
                <div class="profile-header text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <img src="<?= $path_foto_tampil ?>?t=<?= time() ?>" id="imgPreview" class="user-img-lg shadow">
                    </div>
                    <h4 class="fw-bold mb-0"><?= htmlspecialchars($user['nama_lengkap']); ?></h4>
                    <span class="badge bg-warning text-dark mt-2 px-3"><?= strtoupper($user['role']); ?> <?= !empty($user['regu']) && $user['regu'] != '-' ? '- '.$user['regu'] : ''; ?></span>
                </div>

                <div class="card-body p-4 p-md-5 bg-white">
                    <?= $message; ?>
                    
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">GANTI FOTO PROFIL</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this)">
                            <div class="form-text mt-2 text-muted"><i class="bi bi-info-circle me-1"></i>Format JPG/PNG (Maks 2MB).</div>
                        </div>

                        <hr class="my-4 border-light">
                        <h6 class="fw-bold text-primary mb-3">DATA KEPEGAWAIAN</h6>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">USERNAME</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-at"></i></span>
                                <input type="text" class="form-control bg-light border-start-0" value="<?= htmlspecialchars($user['username']); ?>" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">NOMOR INDUK PEGAWAI (NIP)</label>
                            <input type="text" name="nip" class="form-control fw-bold text-primary" value="<?= htmlspecialchars($user['nip'] ?? ''); ?>" placeholder="Ketik NIP Anda di sini..." required>
                            <div class="form-text mt-1 text-muted"><i class="bi bi-info-circle me-1"></i>Wajib diisi agar NIP tercetak di dokumen laporan elektronik.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">NAMA LENGKAP</label>
                            <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">ALAMAT EMAIL</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">NOMOR WHATSAPP</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-success"><i class="bi bi-whatsapp"></i></span>
                                <input type="text" name="no_wa" class="form-control border-start-0" value="<?= htmlspecialchars($user['no_wa']); ?>" placeholder="Contoh: 08123456789" required>
                            </div>
                        </div>

                        <hr class="my-4 border-light">
                        <h6 class="fw-bold text-danger mb-3"><i class="bi bi-shield-lock me-1"></i> PENGATURAN KEAMANAN</h6>
                        
                        <div class="alert alert-light border small text-muted mb-4">
                            <i class="bi bi-exclamation-triangle text-warning me-2"></i>Kosongkan kolom password di bawah ini jika Anda tidak ingin mengubah sandi login Anda.
                        </div>

                        <!-- PANEL PASSPHRASE BARU -->
                        <div class="mb-4 p-3 border rounded bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">Passphrase Otorisasi</h6>
                                <small class="text-muted d-block" style="font-size: 0.75rem;">Sandi khusus untuk tanda tangan dokumen.</small>
                            </div>
                            <a href="lupa_passphrase" class="btn btn-outline-danger btn-sm fw-bold shadow-sm rounded-pill px-3">
                                <i class="bi bi-key-fill me-1"></i> Ubah Passphrase
                            </a>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">PASSWORD AKUN (UNTUK LOGIN)</label>
                            <input type="password" name="password_baru" class="form-control border-primary" placeholder="Ketik Password baru jika ingin diubah...">
                        </div>

                        <button type="submit" name="update_profil" class="btn btn-update w-100 shadow-sm mt-2">
                            <i class="bi bi-save me-2"></i> SIMPAN PERUBAHAN
                        </button>
                    </form>
                </div>
            </div>
            
            <p class="text-center text-muted mt-4 small">
                Pembaruan terakhir sesi: <?= date('d M Y H:i'); ?>
            </p>
        </div>
    </div>
</div>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('imgPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

</body>
</html>