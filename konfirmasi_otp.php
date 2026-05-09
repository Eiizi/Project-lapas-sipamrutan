<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['reset_user_id'])) {
    header("Location: lupa_password");
    exit();
}
$email_tujuan = $_SESSION['email_tujuan'] ?? 'email_anda';

$user_id = $_SESSION['reset_user_id'];
$error = ""; $success = "";
$query_user = $conn->query("SELECT otp_fail_count, otp_blocked_until, status_akun FROM users WHERE id = '$user_id'");
$user_data = $query_user->fetch_assoc();

$current_time = date('Y-m-d H:i:s');
if ($user_data['status_akun'] == 'Blokir') {
    $error = "Akun Anda telah DIBLOKIR PERMANEN. Silakan hubungi Admin Rutan untuk membuka blokir.";
} 
elseif ($user_data['otp_blocked_until'] && $user_data['otp_blocked_until'] > $current_time) {
    $selisih = strtotime($user_data['otp_blocked_until']) - strtotime($current_time);
    $menit = ceil($selisih / 60);
    $error = "Terlalu banyak percobaan salah. Silakan tunggu <b>$menit menit</b> lagi.";
}
if (isset($_POST['verifikasi']) && $error == "") {
    $otp_input = $_POST['otp'];

    if (time() > $_SESSION['otp_expiry']) {
        $error = "Kode OTP sudah kadaluarsa.";
    } 
    elseif ($otp_input == $_SESSION['otp_code']) {
        $conn->query("UPDATE users SET otp_fail_count = 0, otp_blocked_until = NULL WHERE id = '$user_id'");
        $_SESSION['otp_verified'] = true;
        header("Location: ganti_password_lupa");
        exit();
    } 
    else {
        $new_fail_count = $user_data['otp_fail_count'] + 1;
        $blocked_until = NULL;
        $pesan_tambahan = "";

        if ($new_fail_count >= 12) {
            $conn->query("UPDATE users SET status_akun = 'Blokir' WHERE id = '$user_id'");
            $error = "Batas maksimal percobaan habis. Akun diblokir permanen. Hubungi Admin.";
        } else {
            if ($new_fail_count == 3) {
                $blocked_until = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $pesan_tambahan = "Tunggu 1 jam.";
            } elseif ($new_fail_count == 6) {
                $blocked_until = date('Y-m-d H:i:s', strtotime('+6 hours'));
                $pesan_tambahan = "Tunggu 6 jam.";
            } elseif ($new_fail_count == 9) {
                $blocked_until = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $pesan_tambahan = "Tunggu 24 jam.";
            }

            $sql_update = "UPDATE users SET otp_fail_count = $new_fail_count";
            if ($blocked_until) $sql_update .= ", otp_blocked_until = '$blocked_until'";
            $sql_update .= " WHERE id = '$user_id'";
            
            $conn->query($sql_update);
            
            $sisa_sebelum_tunggu = 3 - ($new_fail_count % 3);
            if ($blocked_until) {
                $error = "Salah 3 kali! $pesan_tambahan";
            } else {
                $error = "OTP Salah. Sisa percobaan: " . ($sisa_sebelum_tunggu == 0 ? 3 : $sisa_sebelum_tunggu) . " kali.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>SIPAMRUTAN PLUS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0f172a; height: 100vh; display: flex; align-items: center; justify-content: center; color: white; font-family: 'Inter', sans-serif; }
        .card-glass { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; width: 100%; max-width: 400px; }
        .otp-input { letter-spacing: 10px; font-size: 24px; text-align: center; background: rgba(255,255,255,0.1); color: #3b82f6; border: 2px solid rgba(59, 130, 246, 0.3); }
    </style>
</head>
<body>

<div class="card card-glass p-4 m-3 text-center">
    <div class="mb-3">
        <i class="bi bi-envelope-check fs-1 text-primary"></i>
    </div>
    <h4 class="fw-bold">Verifikasi Email</h4>
    <p class="text-white-50 small">Kode OTP telah dikirim ke:<br><strong><?= substr($email_tujuan, 0, 3) . "******" . substr($email_tujuan, strpos($email_tujuan, "@")) ?></strong></p>

    <?php if ($error != ""): ?>
        <div class="alert alert-danger bg-danger bg-opacity-25 border-0 text-white small"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success != ""): ?>
        <div class="alert alert-success bg-success bg-opacity-25 border-0 text-white small"><?= $success ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-4">
            <input type="text" name="otp" class="form-control otp-input mb-2" placeholder="000000" maxlength="6" required autofocus>
            <small class="text-muted">Masukkan 6 digit kode</small>
        </div>
        <button type="submit" name="verifikasi" class="btn btn-primary w-100 fw-bold mb-3" 
            <?= ($_SESSION['otp_attempts'] >= 3) ? 'disabled' : '' ?>>
            VERIFIKASI KODE
        </button>
    </form>

    <form action="" method="POST">
        <p class="small text-white-50 mb-0">Tidak menerima kode?</p>
        <button type="submit" name="kirim_ulang" class="btn btn-link text-primary text-decoration-none btn-sm">Kirim Ulang OTP</button>
    </form>
</div>

</body>
</html>