<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; 

$notif = "";
$user_id = $_SESSION['id'] ?? null;

if (!isset($_SESSION['reset_step'])) {
    $_SESSION['reset_step'] = 1;
}
$step = $_SESSION['reset_step'];
$stmt_user = $conn->prepare("SELECT email, nama_lengkap, password, otp_fail_count, otp_blocked_until FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$data_user = $stmt_user->get_result()->fetch_assoc();

if (!$data_user) {
    die("Data user tidak ditemukan.");
}

$is_blocked = false;
$block_message = "";
$now = new DateTime();

if (!empty($data_user['otp_blocked_until'])) {
    $blocked_until = new DateTime($data_user['otp_blocked_until']);
    if ($blocked_until > $now) {
        $is_blocked = true;
        $interval = $now->diff($blocked_until);
        $sisa = ($interval->h > 0 ? $interval->h . " jam " : "") . $interval->i . " menit";
        $block_message = "Akses dibatasi karena terlalu banyak kesalahan. Tunggu $sisa lagi.";
    }
}

if ($data_user['otp_fail_count'] >= 12) {
    $is_blocked = true;
    $block_message = "Akun terblokir permanen (12x salah). Hubungi Administrator.";
}

function tambahDosa($conn, $uid, $current_fail) {
    $new_fail = $current_fail + 1;
    $penalty = null;

    if ($new_fail >= 12) {
        $penalty = date('Y-m-d H:i:s', strtotime('+99 years'));
    } elseif ($new_fail >= 6) {
        $penalty = date('Y-m-d H:i:s', strtotime('+6 hours'));
    } elseif ($new_fail >= 3) {
        $penalty = date('Y-m-d H:i:s', strtotime('+1 hour'));
    }

    $upd = $conn->prepare("UPDATE users SET otp_fail_count = ?, otp_blocked_until = ? WHERE id = ?");
    $upd->bind_param("isi", $new_fail, $penalty, $uid);
    $upd->execute();
    return $new_fail;
}

function kirimOTP($email, $nama, $otp) {
    require_once 'mail_config.php'; 
    return kirimEmailOTP($email, $nama, $otp);
}
if (!$is_blocked) {
    if (isset($_GET['reset'])) {
        $_SESSION['reset_step'] = 1;
        header("Location: lupa_passphrase");
        exit;
    }
    if (isset($_POST['cek_password'])) {
        $pass_input = $_POST['password_akun'];

        if (password_verify($pass_input, $data_user['password'])) {
            $otp_baru = rand(100000, 999999);
            $_SESSION['otp_auth'] = $otp_baru;
            $_SESSION['otp_limit'] = time() + (5 * 60);
            
            if (kirimOTP($data_user['email'], $data_user['nama_lengkap'], $otp_baru)) {
                $_SESSION['reset_step'] = 2;
                header("Location: lupa_passphrase");
                exit;
            } else {
                $notif = "<div class='alert alert-danger'>Gagal kirim email. Periksa koneksi internet.</div>";
            }
        } else {
            tambahDosa($conn, $user_id, $data_user['otp_fail_count']);
            $notif = "<div class='alert alert-danger'>Password Akun Salah! Percobaan dicatat.</div>";
        }
    }
    if (isset($_POST['cek_otp'])) {
        $otp_input = $_POST['otp_input'];
        if (isset($_SESSION['otp_auth']) && $otp_input == $_SESSION['otp_auth'] && time() < $_SESSION['otp_limit']) {
            $_SESSION['reset_step'] = 3;
            header("Location: lupa_passphrase");
            exit;
        } else {
            $count = tambahDosa($conn, $user_id, $data_user['otp_fail_count']);
            $notif = "<div class='alert alert-danger'>OTP salah atau kedaluwarsa! (Percobaan ke-$count)</div>";
        }
    }
    if (isset($_POST['simpan_passphrase'])) {
        $p1 = $_POST['p1'];
        $p2 = $_POST['p2'];

        if (strlen($p1) < 8) {
            $notif = "<div class='alert alert-danger'>Passphrase minimal 8 karakter!</div>";
        } elseif ($p1 === $p2) {
            $hash = password_hash($p1, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET passphrase_verif = ?, otp_fail_count = 0, otp_blocked_until = NULL WHERE id = ?");
            $update->bind_param("si", $hash, $user_id);
            
            if($update->execute()) {
                $_SESSION['reset_step'] = 4;
                unset($_SESSION['otp_auth']);
                unset($_SESSION['otp_limit']);
                header("Location: lupa_passphrase");
                exit;
            }
        } else {
            $notif = "<div class='alert alert-danger'>Konfirmasi passphrase tidak cocok!</div>";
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
    <style>
        .form-label { 
    color: #ffffff !important; 
}
.step-circle + div { 
    color: #ffffff !important; 
}
.text-muted { 
    color: rgba(255, 255, 255, 0.7) !important; 
}
        body { background: #0f172a; color: white; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .card { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; backdrop-filter: blur(10px); }
        .form-control { background: rgba(0,0,0,0.2) !important;
        border: 1px solid #334155 !important;}
        .form-control:focus { background: rgba(0,0,0,0.4) !important; color: #ffffff !important; border-color: #3b82f6; box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25) !important; }
        .step-circle { width: 35px; height: 35px; background: #334155; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; transition: 0.3s; }
        .form-control::placeholder {
    color: rgba(255, 255, 255, 0.5) !important;}
        .step-active { background: #3b82f6; color: white; box-shadow: 0 0 15px rgba(59, 130, 246, 0.5); }
        .alert-blocked { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #f87171; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg p-4">
                <div class="text-center mb-4">
                    <h5 class="fw-bold text-primary">RESET PASSPHRASE</h5>
                    <p class="text-muted small">ID Akun: #<?= htmlspecialchars($user_id) ?></p>
                </div>

                <div class="d-flex justify-content-around mb-4">
                    <div class="text-center">
                        <div class="step-circle <?= $step >= 1 ? 'step-active' : '' ?>">1</div>
                        <div class="small mt-1" style="font-size: 10px">AUTH</div>
                    </div>
                    <div class="text-center">
                        <div class="step-circle <?= $step >= 2 ? 'step-active' : '' ?>">2</div>
                        <div class="small mt-1" style="font-size: 10px">OTP</div>
                    </div>
                    <div class="text-center">
                        <div class="step-circle <?= $step >= 3 ? 'step-active' : '' ?>">3</div>
                        <div class="small mt-1" style="font-size: 10px">NEW</div>
                    </div>
                </div>

                <?= $notif ?>

                <?php if ($is_blocked): ?>
                    <div class="alert alert-blocked text-center">
                        <i class="bi bi-shield-slash fs-2 d-block mb-2"></i>
                        <strong>AKSES DIKUNCI</strong><br>
                        <small><?= $block_message ?></small>
                    </div>
                    <a href="index" class="btn btn-outline-light w-100 btn-sm">Kembali ke Dashboard</a>

                <?php elseif ($step == 1): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small opacity-75">Konfirmasi Password Akun</label>
                            <input type="password" name="password_akun" class="form-control" required autofocus>
                        </div>
                        <button type="submit" name="cek_password" class="btn btn-primary w-100 fw-bold">KIRIM OTP KE EMAIL</button>
                    </form>

                <?php elseif ($step == 2): ?>
                    <form method="POST">
                        <div class="mb-3 text-center">
                            <label class="form-label small opacity-75">Masukkan 6-Digit OTP</label>
                            <input type="text" name="otp_input" class="form-control form-control-lg text-center fw-bold" maxlength="6" pattern="\d{6}" required autofocus>
                            <div class="mt-2 text-muted" style="font-size: 11px;">
                                Periksa email: <strong><?= htmlspecialchars($data_user['email']) ?></strong>
                            </div>
                        </div>
                        <button type="submit" name="cek_otp" class="btn btn-primary w-100 fw-bold">VERIFIKASI OTP</button>
                        <div class="text-center mt-3">
                            <a href="?reset=1" class="text-info small text-decoration-none">Kirim Ulang / Ganti Password</a>
                        </div>
                    </form>

                <?php elseif ($step == 3): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small">Passphrase Baru</label>
                            <input type="password" name="p1" class="form-control" placeholder="Min. 8 Karakter" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Ulangi Passphrase</label>
                            <input type="password" name="p2" class="form-control" placeholder="Konfirmasi" required>
                        </div>
                        <button type="submit" name="simpan_passphrase" class="btn btn-success w-100 fw-bold">SIMPAN PERUBAHAN</button>
                    </form>

                <?php elseif ($step == 4): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-check-circle-fill text-success display-4"></i>
                        <p class="mt-3">Passphrase Anda telah berhasil diperbarui.</p>
                        <?php $_SESSION['reset_step'] = 1; // Kembalikan ke step 1 untuk penggunaan berikutnya ?>
                        <a href="index" class="btn btn-primary w-100">KEMBALI KE DASHBOARD</a>
                    </div>
                <?php endif; ?>

            </div>
            
            <?php if ($step < 4 && !$is_blocked): ?>
            <div class="text-center mt-4">
                <a href="index" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left"></i> Batal & Kembali</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>