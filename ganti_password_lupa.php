<?php
session_start();
require_once 'config/koneksi.php';
if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true) {
    header("Location: login");
    exit();
}

$message = "";
$uid = $_SESSION['reset_user_id']; 
$nama_user = $_SESSION['reset_nama'];

if (isset($_POST['reset_pass'])) {
    $pass_baru = $_POST['pass_baru'];
    $konfirmasi = $_POST['konfirmasi'];
    $uppercase = preg_match('@[A-Z]@', $pass_baru);
    $number    = preg_match('@[0-9]@', $pass_baru);

    if (!$uppercase || !$number || strlen($pass_baru) < 8) {
        $message = "<div class='alert alert-danger border-0 shadow-sm animate__animated animate__shakeX'><i class='bi bi-shield-exclamation me-2'></i>Sandi harus minimal 8 karakter, mengandung Huruf Besar dan Angka!</div>";
    } elseif ($pass_baru !== $konfirmasi) {
        $message = "<div class='alert alert-warning border-0 shadow-sm animate__animated animate__shakeX'><i class='bi bi-exclamation-triangle me-2'></i>Konfirmasi sandi tidak cocok!</div>";
    } else {
        $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
        if ($conn->query("UPDATE users SET password = '$hash_baru' WHERE id = $uid")) {
            $ip = $_SERVER['REMOTE_ADDR'];
            $conn->query("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address) 
                          VALUES ('$uid', '$nama_user', 'Berhasil mereset password melalui Lupa Password', '$ip')");
            session_unset();
            session_destroy();
            
            $message = "<div class='alert alert-success border-0 shadow-sm animate__animated animate__fadeIn'><i class='bi bi-check-circle me-2'></i>Sandi berhasil diubah! Silakan login kembali...</div>";
            
            echo "<meta http-equiv='refresh' content='3;url=login'>";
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
        :root {
            --primary-grad: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            --glass-bg: rgba(255, 255, 255, 0.05);
        }
        body { 
            background: #0f172a; 
            color: #f8fafc;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .card-auth { 
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
        }
        .form-control { 
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            border-radius: 12px;
        }
        .btn-update { 
            background: var(--primary-grad);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="text-center mb-4">
                <h3 class="fw-bold">Buat Sandi Baru</h3>
                <p class="text-white-50 small">Halo <strong><?= $nama_user ?></strong>, silakan tentukan sandi baru Anda.</p>
            </div>

            <div class="card card-auth shadow-lg">
                <div class="card-body p-4">
                    <?= $message ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-white-50">SANDI BARU</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent text-white-50 border-end-0"><i class="bi bi-key"></i></span>
                                <input type="password" name="pass_baru" class="form-control border-start-0" placeholder="Minimal 8 karakter" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-white-50">KONFIRMASI SANDI</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent text-white-50 border-end-0"><i class="bi bi-check2-circle"></i></span>
                                <input type="password" name="konfirmasi" class="form-control border-start-0" placeholder="Ulangi sandi baru" required>
                            </div>
                        </div>

                        <button type="submit" name="reset_pass" class="btn btn-primary btn-update w-100 text-white">
                            SIMPAN PERUBAHAN <i class="bi bi-save ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>