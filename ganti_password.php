<?php
session_start();
require_once 'config/koneksi.php';
require_once 'kirim_otp.php'; 

$message = ""; 
$user_id = $_SESSION['reset_user_id'] ?? $_SESSION['id'] ?? $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null;
if (isset($_POST['cek_username'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $query = "SELECT id, nama_lengkap, email FROM users WHERE username = '$username' LIMIT 1";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (!empty($user['email'])) {
            $otp_code = rand(100000, 999999);
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['otp_code']      = $otp_code;
            $_SESSION['otp_expiry']    = time() + (5 * 60);

            if (kirimEmailOTP($user['email'], $user['nama_lengkap'], $otp_code)) {
                $uid = $user['id'];
                $ip = $_SERVER['REMOTE_ADDR'];
                $conn->query("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) 
                              VALUES ('$uid', 'Meminta OTP Ganti Password', '$ip')");
                header("Location: konfirmasi_otp");
                exit();
            } else {
                $message = "<div class='alert alert-danger animate__animated animate__shakeX'>Gagal mengirim email.</div>";
            }
        } else {
            $message = "<div class='alert alert-warning'>Email belum diatur. Hubungi Admin.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger animate__animated animate__shakeX'>Username tidak terdaftar.</div>";
    }
}
if (isset($_POST['update_pass'])) {
    if (!$user_id) {
        $message = "<div class='alert alert-danger animate__animated animate__shakeX'>
                        Sesi tidak valid. Pastikan Anda sudah login atau verifikasi OTP.
                    </div>";
    } else {
        $pass_baru = $_POST['pass_baru'];
        $konfirmasi = $_POST['konfirmasi'];

        if (strlen($pass_baru) < 8) {
            $message = "<div class='alert alert-warning'>Sandi minimal 8 karakter!</div>";
        } elseif ($pass_baru !== $konfirmasi) {
            $message = "<div class='alert alert-danger'>Konfirmasi sandi tidak cocok!</div>";
        } else {
            $hashed_password = password_hash($pass_baru, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ?, is_first_login = 0 WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);

            if ($stmt->execute()) {
                $ip = $_SERVER['REMOTE_ADDR'];
                $conn->query("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) 
                              VALUES ('$user_id', 'Berhasil memperbarui sandi', '$ip')");
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['otp_code']);
                echo "<script>
                    alert('Sandi berhasil diperbarui! Silakan login kembali.');
                    window.location='logout';
                </script>";
                exit();
            } else {
                $message = "<div class='alert alert-danger'>Gagal memperbarui database.</div>";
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
        :root { --primary-grad: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); --glass-bg: rgba(255, 255, 255, 0.05); }
        body { background: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .card-auth { background: var(--glass-bg); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .form-control { background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff; border-radius: 12px; padding: 12px; }
        .form-control:focus { background: rgba(0, 0, 0, 0.3); border-color: #6366f1; color: #fff; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2); }
        .input-group-text { background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.1); color: #94a3b8; border-radius: 12px; }
        .btn-update { background: var(--primary-grad); border: none; border-radius: 12px; padding: 14px; font-weight: 700; transition: all 0.3s; color: white; }
        .btn-update:hover { transform: translateY(-3px); box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.5); }
        .strength-meter { height: 6px; background: rgba(255,255,255,0.1); margin-top: 12px; border-radius: 10px; overflow: hidden; }
        .strength-bar { height: 100%; width: 0; transition: all 0.5s ease; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-5">
                <div class="d-inline-block p-3 mb-3" style="background: rgba(99, 102, 241, 0.1); border-radius: 20px;">
                    <i class="bi bi-shield-lock-fill text-primary fs-1"></i>
                </div>
                <h3 class="fw-bold">Aktivasi Akun</h3>
                <p class="text-secondary small">Buat sandi baru untuk mengamankan akun SIPAMRUTAN Anda.</p>
            </div>

            <div class="card card-auth">
                <div class="card-body p-4">
                    <?= $message ?>
                    
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-white-50 text-uppercase">Sandi Baru</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" id="pass_baru" name="pass_baru" class="form-control text-white" placeholder="Min. 8 karakter" required onkeyup="checkStrength(this.value)">
                                <button class="btn input-group-text" type="button" onclick="togglePass('pass_baru')">
                                    <i class="bi bi-eye" id="icon_pass_baru"></i>
                                </button>
                            </div>
                            <div class="strength-meter"><div id="strength-bar" class="strength-bar"></div></div>
                            <small id="strength-text" class="text-white-50 mt-1 d-block" style="font-size: 0.7rem;">Kekuatan sandi</small>
                        </div>

                        <div class="mb-5">
                            <label class="form-label small fw-bold text-white-50 text-uppercase">Konfirmasi Sandi Baru</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                                <input type="password" id="konfirmasi" name="konfirmasi" class="form-control" placeholder="Ulangi sandi baru" required>
                            </div>
                        </div>

                        <button type="submit" name="update_pass" class="btn btn-primary btn-update w-100 mb-3">
                            AKTIFKAN AKUN SAYA <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
            <p class="text-center mt-4 text-secondary opacity-50 small">&copy; 2026 SIPAMRUTAN Security</p>
        </div>
    </div>
</div>

<script>
    function togglePass(id) {
        const input = document.getElementById(id);
        const icon = document.getElementById('icon_' + id);
        input.type = input.type === "password" ? "text" : "password";
        icon.classList.toggle("bi-eye");
        icon.classList.toggle("bi-eye-slash");
    }

    function checkStrength(password) {
        let strength = 0;
        const bar = document.getElementById('strength-bar');
        const text = document.getElementById('strength-text');
        if (password.length >= 8) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/\d/)) strength++;
        if (password.match(/[^a-zA-Z\d]/)) strength++;

        let colors = ['#ef4444', '#f59e0b', '#3b82f6', '#10b981'];
        let labels = ['Sangat Lemah', 'Lemah', 'Kuat', 'Sangat Kuat'];
        
        bar.style.width = (strength * 25) + '%';
        bar.style.background = colors[strength-1] || 'transparent';
        text.innerText = labels[strength-1] || 'Kekuatan sandi';
    }
</script>
</body>
</html>