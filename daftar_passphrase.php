<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';

if (isset($_SESSION['id'])) {
    $uid = $_SESSION['id'];
} else {
    header("Location: login");
    exit();
}

$stmt = $conn->prepare("SELECT email, nama_lengkap, username, otp_fail_count, otp_blocked_until FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    die("Error: Data pengguna tidak ditemukan di database.");
}
$is_blocked = false;
$block_message = "";
$now = new DateTime();

if (!empty($user_data['otp_blocked_until'])) {
    $blocked_until = new DateTime($user_data['otp_blocked_until']);
    
    if ($blocked_until > $now) {
        $is_blocked = true;
        $interval = $now->diff($blocked_until);
        $sisa_waktu = "";
        if ($interval->h > 0) $sisa_waktu .= $interval->h . " jam ";
        $sisa_waktu .= $interval->i . " menit";
        
        $block_message = "AKUN TERGANGGU: Salah OTP " . $user_data['otp_fail_count'] . " kali. Tunggu $sisa_waktu lagi.";
    }
}
if ($user_data['otp_fail_count'] >= 12) {
    $is_blocked = true;
    $block_message = "TERBLOKIR OTP (" . $user_data['otp_fail_count'] . " kali). Silakan hubungi Administrator.";
}

$email_petugas = $user_data['email'];
$message = "";
if (isset($_POST['verifikasi_dan_simpan']) && !$is_blocked) {
    $user_otp   = $_POST['otp_input'];
    $passphrase = $_POST['passphrase'];

    if (isset($_SESSION['otp_code']) && $user_otp == $_SESSION['otp_code'] && time() < $_SESSION['otp_expiry']) {
        
        $hash_pass = password_hash($passphrase, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET passphrase_verif = ?, otp_fail_count = 0, otp_blocked_until = NULL WHERE id = ?");
        $update_stmt->bind_param("si", $hash_pass, $uid);
        
        if ($update_stmt->execute()) {
            unset($_SESSION['otp_code']);
            unset($_SESSION['otp_expiry']);
            $nama_user = $user_data['nama_lengkap'];
            $ip_addr   = $_SERVER['REMOTE_ADDR'];
            $log_msg   = "Pendaftaran Passphrase Berhasil via OTP";
            
            $log_stmt = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address) VALUES (?, ?, ?, ?)");
            $log_stmt->bind_param("isss", $uid, $nama_user, $log_msg, $ip_addr);
            $log_stmt->execute();

            $message = "<div class='alert alert-success shadow-sm'><i class='bi bi-check-circle me-2'></i>Verifikasi Berhasil! Passphrase aktif.</div>";
            echo "<meta http-equiv='refresh' content='2;url=index'>";
        }
    } else {
        $new_fail_count = $user_data['otp_fail_count'] + 1;
        $penalty_time = null;
        if ($new_fail_count >= 12) {
            $penalty_time = date('Y-m-d H:i:s', strtotime('+99 years'));
        } elseif ($new_fail_count >= 6) {
            $penalty_time = date('Y-m-d H:i:s', strtotime('+6 hours'));
        } elseif ($new_fail_count >= 3) {
            $penalty_time = date('Y-m-d H:i:s', strtotime('+1 hour'));
        }
        $upd_fail = $conn->prepare("UPDATE users SET otp_fail_count = ?, otp_blocked_until = ? WHERE id = ?");
        $upd_fail->bind_param("isi", $new_fail_count, $penalty_time, $uid);
        $upd_fail->execute();
        if ($new_fail_count >= 3) {
            $message = "<div class='alert alert-danger shadow-sm'><i class='bi bi-exclamation-triangle me-2'></i>Batas percobaan tercapai! Mengunci akses...</div>";
            echo "<meta http-equiv='refresh' content='2'>";
        } else {
            $message = "<div class='alert alert-warning shadow-sm'><i class='bi bi-x-circle me-2'></i>Kode OTP Salah! Percobaan ke-$new_fail_count dari 3.</div>";
            $user_data['otp_fail_count'] = $new_fail_count;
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
    <title>SIPAMRUTAN PLUS</title><title>Keamanan Passphrase | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .card-otp { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; }
        .form-control { background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.1); color: white; padding: 12px; }
        .form-control:focus { background: rgba(0, 0, 0, 0.3); color: white; border-color: #3b82f6; box-shadow: none; }
        .btn-warning { background: #f59e0b; border: none; color: #000; }
        .btn-primary { background: #3b82f6; border: none; }
        .alert-blocked { background: rgba(220, 38, 38, 0.2); border-left: 4px solid #ef4444; color: #fca5a5; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="text-center mb-4">
                <i class="bi bi-shield-lock-fill text-primary display-4"></i>
                <h4 class="fw-bold mt-2">Aktivasi Keamanan</h4>
                <p class="text-muted small">Verifikasi identitas untuk fitur tanda tangan digital.</p>
            </div>

            <div class="card card-otp shadow-lg">
                <div class="card-body p-4">
                    <?= $message ?>

                    <?php if ($is_blocked): ?>
                        <div class="alert alert-blocked d-flex align-items-center mb-4">
                            <i class="bi bi-exclamation-octagon-fill fs-4 me-3"></i>
                            <div>
                                <strong class="d-block">AKSES DIBATASI</strong>
                                <small><?= $block_message ?></small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form id="form_passphrase" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold opacity-50">EMAIL VERIFIKASI</label>
                            <?php if (empty($email_petugas)): ?>
                                <div class="input-group">
                                    <input type="email" id="input_email_baru" class="form-control" placeholder="Masukkan email..." required>
                                    <button type="button" id="btn_update_email" class="btn btn-outline-primary">Simpan</button>
                                </div>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($email_petugas) ?>" readonly style="color: #3abff8;">
                            <?php endif; ?>
                        </div>

                        <div id="section_otp_button" <?php if(empty($email_petugas) || $is_blocked) echo 'style="display:none;"'; ?>>
                            <button type="button" id="btn_kirim_otp" class="btn btn-warning w-100 fw-bold py-2 shadow-sm">
                                <i class="bi bi-envelope-at me-2"></i>Kirim Kode OTP
                            </button>
                        </div>

                        <div id="section_resend_otp" style="display:none;" class="text-center mt-3">
                            <p class="small text-muted mb-1">Tidak menerima kode?</p>
                            <div id="otp_timer_wrapper">
                                <small class="text-primary">Kirim ulang tersedia dalam <span id="timer_count">60</span> detik</small>
                            </div>
                            <button type="button" id="btn_resend_otp" class="btn btn-link btn-sm text-decoration-none fw-bold" style="display:none;">
                                <i class="bi bi-arrow-clockwise"></i> Kirim Ulang OTP
                            </button>
                        </div>>

                        <div id="section_input_pass" style="display:none;">
                            <hr class="my-4 opacity-10">
                            <div class="mb-3">
                                <label class="fw-bold small text-primary">KODE OTP (6 DIGIT)</label>
                                <input type="number" name="otp_input" class="form-control text-center fs-4 fw-bold" placeholder="000000" <?= $is_blocked ? 'disabled' : 'required' ?>>
                            </div>
                            <div class="mb-4">
                                <label class="fw-bold small text-primary">BUAT PASSPHRASE BARU</label>
                                <input type="password" name="passphrase" class="form-control" placeholder="Min. 8 Karakter" minlength="8" <?= $is_blocked ? 'disabled' : 'required' ?>>
                            </div>
                            <button type="submit" name="verifikasi_dan_simpan" class="btn btn-primary w-100 fw-bold py-3">
                                AKTIFKAN PASSPHRASE
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="index" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard</a>
            </div>
        </div>
    </div>
</div>

<script>
// AJAX Kirim OTP
let timeLeft = 60;
let timerId;

function startTimer() {
    timeLeft = 60;
    $('#otp_timer_wrapper').show();
    $('#btn_resend_otp').hide();
    $('#timer_count').text(timeLeft);

    timerId = setInterval(function() {
        timeLeft--;
        $('#timer_count').text(timeLeft);
        if (timeLeft <= 0) {
            clearInterval(timerId);
            $('#otp_timer_wrapper').hide();
            $('#btn_resend_otp').fadeIn();
        }
    }, 1000);
}

// Fungsi utama kirim OTP (digunakan oleh tombol pertama maupun tombol resend)
function executeSendOTP(buttonElement) {
    const email = "<?= $email_petugas ?>";
    buttonElement.attr('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Mengirim...');

    $.post('kirim_otp', { kirim_otp: true, email: email }, function(response) {
        if (response.trim() == "success") {
            alert("Kode OTP telah dikirim ke email Anda.");
            
            // Sembunyikan tombol utama, munculkan input passphrase dan timer resend
            $('#section_otp_button').hide();
            $('#section_input_pass').fadeIn();
            $('#section_resend_otp').fadeIn();
            
            startTimer();
        } else if (response.trim() == "blocked") {
            alert("Gagal: Akun Anda sedang dalam masa blokir!");
            location.reload();
        } else {
            // Ubah alert ini agar memunculkan isi 'response' dari PHP
            alert("ERROR DARI SERVER: \n\n" + response); 
            
            buttonElement.attr('disabled', false).html('<i class="bi bi-envelope-at me-2"></i>Kirim Ulang');
        }
    });
}

// Event handler untuk tombol Kirim Pertama
$('#btn_kirim_otp').click(function() {
    executeSendOTP($(this));
});

// Event handler untuk tombol Resend (Kirim Ulang)
$('#btn_resend_otp').click(function() {
    executeSendOTP($(this));
});

// Update Email Logic
$('#btn_update_email').click(function(){
    const emailBaru = $('#input_email_baru').val();
    if(emailBaru == "") return alert("Email kosong!");
    $.post('update_email', { email: emailBaru }, function(res){
        if(res.trim() == "success") location.reload();
        else alert("Gagal: " + res);
    });
});

// Memastikan form tetap muncul jika ada pesan error (OTP Salah)
$(document).ready(function() {
    <?php if (isset($_POST['verifikasi_dan_simpan']) && !$is_blocked && $user_data['otp_fail_count'] < 3): ?>
        $('#section_otp_button').hide();
        $('#section_input_pass').show();
        $('#section_resend_otp').show();
        // Jalankan timer jika diperlukan atau biarkan timer yang sudah ada
    <?php endif; ?>
});
</script>
</body>
</html>