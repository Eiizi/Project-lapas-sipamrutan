<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
require_once 'config.php'; 

if (strtolower($_SESSION['role']) !== 'admin' ) {
    echo "<script>alert('Akses Ditolak!'); window.location='index';</script>";
    exit();
}

$sess_id   = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$sess_nama = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'System/Admin';

$message = "";
$ip_address = $_SERVER['REMOTE_ADDR'];
$device = getDeviceName($_SERVER['HTTP_USER_AGENT']);
if (isset($_GET['unblock'])) {
    $id_unblock = mysqli_real_escape_string($conn, $_GET['unblock']);
    $sql_unblock = "UPDATE users SET otp_fail_count = 0, otp_blocked_until = NULL, status_akun = 'Aktif' WHERE id = '$id_unblock'";
    
    if ($conn->query($sql_unblock)) {
        $aktivitas = "Membuka Blokir OTP User ID: " . $id_unblock;
        $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address, device) VALUES (?, ?, ?, ?, ?)");
        $stmt_log->bind_param("issss", $sess_id, $sess_nama, $aktivitas, $ip_address, $device);
        $stmt_log->execute();
        $message = "<div class='alert alert-success shadow-sm'><i class='bi bi-unlock-fill me-2'></i>Akses login/OTP berhasil dipulihkan!</div>";
    }
}
if (isset($_GET['reset_pwd'])) {
    $id_reset = mysqli_real_escape_string($conn, $_GET['reset_pwd']);
    $password_default = password_hash('123456', PASSWORD_DEFAULT);
    $sql_reset = "UPDATE users SET password = '$password_default', is_first_login = 1 WHERE id = '$id_reset'";
    
    if ($conn->query($sql_reset)) {
        $u = $conn->query("SELECT nama_lengkap FROM users WHERE id = '$id_reset'")->fetch_assoc();
        $aktivitas = "Reset Password Petugas: " . $u['nama_lengkap'];
        $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address, device) VALUES (?, ?, ?, ?, ?)");
        $stmt_log->bind_param("issss", $sess_id, $sess_nama, $aktivitas, $ip_address, $device);
        $stmt_log->execute();
        $message = "<div class='alert alert-warning shadow-sm'><i class='bi bi-shield-lock-fill me-2'></i>Password " . $u['nama_lengkap'] . " direset ke: <b>123456</b></div>";
    }
}

if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    $res_hapus = $conn->query("SELECT nama_lengkap, foto FROM users WHERE id = '$id'");
    if ($res_hapus->num_rows > 0) {
        $data_hapus = $res_hapus->fetch_assoc();
        if ($data_hapus['foto'] != 'default.png') {
            if(file_exists("img_profiles/" . $data_hapus['foto'])) unlink("img_profiles/" . $data_hapus['foto']);
        }
        if ($conn->query("DELETE FROM users WHERE id = '$id'")) {
            $aktivitas = "Menghapus Petugas: " . $data_hapus['nama_lengkap'];
            $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address, device) VALUES (?, ?, ?, ?, ?)");
            $stmt_log->bind_param("issss", $sess_id, $sess_nama, $aktivitas, $ip_address, $device);
            $stmt_log->execute();
            $message = "<div class='alert alert-success shadow-sm'>Data petugas berhasil dihapus!</div>";
        }
    }
}

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $no_wa = mysqli_real_escape_string($conn, $_POST['no_wa']);
    $regu = $_POST['regu'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $foto_name = "default.png";
    if (!empty($_FILES['foto']['name'])) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_name = "IMG_" . time() . "." . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], "img_profiles/" . $foto_name);
    }

    $sql = "INSERT INTO users (username, nama_lengkap, email, no_wa, regu, role, password, foto, status_akun, is_first_login) 
            VALUES ('$username', '$nama_lengkap', '$email', '$no_wa', '$regu', '$role', '$password', '$foto_name', 'Aktif', 0)";

    if ($conn->query($sql)) {
        $message = "<div class='alert alert-success'>Petugas berhasil didaftarkan!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Gagal mendaftar: " . $conn->error . "</div>";
    }
}

if (isset($_POST['update'])) {
    $id           = $_POST['id_user'];
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $no_wa        = mysqli_real_escape_string($conn, $_POST['no_wa']);
    $regu         = mysqli_real_escape_string($conn, $_POST['regu']);
    $role         = $_POST['role'];

    $old_data = $conn->query("SELECT username, foto FROM users WHERE id = '$id'")->fetch_assoc();
    $foto_name = $old_data['foto'];

    if (!empty($_FILES['edit_foto']['name'])) {
        $target_dir = "img_profiles/";
        $ext = strtolower(pathinfo($_FILES['edit_foto']['name'], PATHINFO_EXTENSION));
        $new_foto_name = "USER_" . $old_data['username'] . "_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['edit_foto']['tmp_name'], $target_dir . $new_foto_name)) {
            if ($foto_name != 'default.png' && file_exists($target_dir . $foto_name)) unlink($target_dir . $foto_name);
            $foto_name = $new_foto_name;
        }
    }

    $sql_update = "UPDATE users SET nama_lengkap='$nama_lengkap', email='$email', no_wa='$no_wa', regu='$regu', role='$role', foto='$foto_name' WHERE id='$id'";
    if ($conn->query($sql_update)) {
        $aktivitas = "Update Data Petugas: $nama_lengkap";
        $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address, device) VALUES (?, ?, ?, ?, ?)");
        $stmt_log->bind_param("issss", $sess_id, $sess_nama, $aktivitas, $ip_address, $device);
        $stmt_log->execute();
        $message = "<div class='alert alert-success shadow-sm'>Data berhasil diperbarui!</div>";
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
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">
    <style>
        :root { --primary: #0d47a1; --accent: #ffc107; }
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .navbar { background: var(--primary); border-bottom: 3px solid var(--accent); }
        .card { border-radius: 15px; border: none; }
        .reg-header { background: linear-gradient(45deg, #0d47a1, #1a237e); color: white; padding: 25px; border-radius: 15px 15px 0 0; }
        .preview-img { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; }
        .table-profile-img { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; }
        .status-blocked { color: #dc3545; font-weight: bold; font-size: 0.75rem; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark sticky-top shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index"><i class="bi bi-arrow-left-circle me-2"></i> KEMBALI</a>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    <div class="row">
        <div class="col-xl-3 col-lg-4 mb-4">
            <div class="card shadow-sm">
                <div class="reg-header text-center">
                    <h5 class="fw-bold mb-0">Registrasi Petugas</h5>
                </div>
                <div class="card-body p-4">
                    <?= $message; ?>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-3">
                            <img src="img_profiles/default.png" id="imgPreview" class="preview-img mb-2 border">
                            <input type="file" name="foto" class="form-control form-control-sm" accept="image/*" onchange="previewImage(this)">
                        </div>
                        <div class="mb-2">
                            <label class="small fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-bold">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-bold">Nomor WhatsApp</label>
                            <input type="text" name="no_wa" class="form-control" placeholder="628123..." required>
                        </div>
                        <div class="row mb-2">
                            <div class="col-6">
                                <label class="small fw-bold">Regu</label>
                                <select name="regu" class="form-select" required>
                                    <option value="Regu A">Regu A</option>
                                    <option value="Regu B">Regu B</option>
                                    <option value="Regu C">Regu C</option>
                                    <option value="Regu D">Regu D</option>
                                    <option value="Pimpinan">Pimpinan/Staf</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small fw-bold">Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="petugas">Anggota Jaga</option>
                                    <option value="Komandan Jaga">Komandan Jaga</option>
                                    <option value="KPR">KPR</option>
                                    <option value="Karutan">Karutan</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-bold">Password Default</label>
                            <input type="password" name="password" class="form-control" placeholder="Min. 6 Karakter" required>
                        </div>
                        <button type="submit" name="register" class="btn btn-primary w-100 shadow-sm">Daftarkan Petugas</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-9 col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-people me-2"></i>Daftar Personel</span>
                    <span class="badge bg-danger">Terdeteksi Blokir: <?php echo $conn->query("SELECT id FROM users WHERE otp_fail_count >= 3 OR status_akun = 'Blokir'")->num_rows; ?></span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="tabelPetugas" class="table table-hover align-middle" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>User & Status</th>
                                    <th>Kontak</th> 
                                    <th>Regu</th>
                                    <th>Role</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $users = $conn->query("SELECT * FROM users ORDER BY id DESC");
                                while($row = $users->fetch_assoc()):
                                    $is_blocked = ($row['status_akun'] == 'Blokir' || ($row['otp_blocked_until'] != NULL && $row['otp_blocked_until'] > date('Y-m-d H:i:s')) || $row['otp_fail_count'] >= 3);
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="img_profiles/<?= $row['foto'] ?>" class="table-profile-img me-2 border">
                                            <div>
                                                <div class="fw-bold small"><?= $row['nama_lengkap'] ?></div>
                                                <?php if($is_blocked): ?>
                                                    <span class="status-blocked"><i class="bi bi-exclamation-triangle-fill"></i> TERBLOKIR OTP</span>
                                                <?php else: ?>
                                                    <div class="text-muted" style="font-size: 0.7rem;">@<?= $row['username'] ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">
                                        <i class="bi bi-envelope text-primary me-1"></i> <?= $row['email'] ?><br>
                                        <i class="bi bi-whatsapp text-success me-1"></i> <?= $row['no_wa'] ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= $row['regu'] ?></span></td>
                                    <td class="small"><?= ($row['role'] == 'admin') ? 'Administrator' : $row['role'] ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <?php if($is_blocked): ?>
                                                <a href="?unblock=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Buka Blokir OTP"><i class="bi bi-unlock"></i></a>
                                            <?php endif; ?>
                                            
                                            <a href="?reset_pwd=<?= $row['id'] ?>" class="btn btn-sm btn-warning" title="Reset Password" onclick="return confirm('Reset password petugas ini ke default (123456)? Petugas wajib ganti password saat login.')">
                                                <i class="bi bi-key-fill"></i>
                                            </a>
                                            
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="bi bi-pencil-square"></i></button>
                                            
                                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus petugas ini?')"><i class="bi bi-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="fw-bold">Edit Petugas</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="" method="POST" enctype="multipart/form-data">
                                                <div class="modal-body">
                                                    <input type="hidden" name="id_user" value="<?= $row['id'] ?>">
                                                    <div class="text-center mb-3">
                                                        <img src="img_profiles/<?= $row['foto'] ?>" id="editPreview<?= $row['id'] ?>" class="preview-img mb-2 border">
                                                        <input type="file" name="edit_foto" class="form-control form-control-sm" accept="image/*" onchange="previewEditImage(this, '<?= $row['id'] ?>')">
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="small fw-bold">Nama Lengkap</label>
                                                        <input type="text" name="nama_lengkap" class="form-control" value="<?= $row['nama_lengkap'] ?>" required>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="small fw-bold">Email</label>
                                                        <input type="email" name="email" class="form-control" value="<?= $row['email'] ?>" required>
                                                    </div>
                                                    <div class="mb-2">
                                                        <label class="small fw-bold">Nomor WhatsApp</label>
                                                        <input type="text" name="no_wa" class="form-control" value="<?= $row['no_wa'] ?>" required>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <label class="small fw-bold">Regu</label>
                                                            <select name="regu" class="form-select">
                                                                <?php 
                                                                $regus = ['Regu A', 'Regu B', 'Regu C', 'Regu D', 'Pimpinan'];
                                                                foreach($regus as $r) {
                                                                    $sel = ($row['regu'] == $r) ? 'selected' : '';
                                                                    echo "<option value='$r' $sel>$r</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="small fw-bold">Role</label>
                                                            <select name="role" class="form-select">
                                                                <?php 
                                                                $roles = ['petugas', 'Komandan Jaga', 'KPR', 'Karutan', 'admin'];
                                                                foreach($roles as $rl) {
                                                                    $sel = ($row['role'] == $rl) ? 'selected' : '';
                                                                    $dn = ($rl == 'admin') ? 'Administrator' : $rl;
                                                                    echo "<option value='$rl' $sel>$dn</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="submit" name="update" class="btn btn-primary btn-sm px-4">Update Data</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        $('#tabelPetugas').DataTable({
            "language": { "url": "//cdn.datatables.net/plug-ins/1.13.5/i18n/id.json" }
        });
    });

    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) { document.getElementById('imgPreview').src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewEditImage(input, id) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) { document.getElementById('editPreview' + id).src = e.target.result; }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
</body>
</html>