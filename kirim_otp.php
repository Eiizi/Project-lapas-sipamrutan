<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['kirim_otp'])) {
    $email_tujuan = $_POST['email'];
    $uid = $_SESSION['id'];
    $stmt = $conn->prepare("SELECT otp_fail_count, otp_blocked_until FROM users WHERE id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    $now = new DateTime();
    if ($res['otp_blocked_until'] && new DateTime($res['otp_blocked_until']) > $now) {
        die("blocked");
    }

    if ($res['otp_fail_count'] >= 12) {
        die("permanent_blocked");
    }
    $otp = rand(100000, 999999);
    $_SESSION['otp_code'] = $otp;
    $_SESSION['otp_expiry'] = time() + (5 * 60);

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();

        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'adminsipamrutan@gmail.com';
        $mail->Password   = 'exje nhth jeml hikj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
        $mail->Port       = 465;

        $mail->setFrom('adminsipamrutan@gmail.com', 'SIPAMRUTAN SECURITY');
        $mail->addAddress($email_tujuan);
       

        $mail->isHTML(true);
        $mail->Subject = 'KODE OTP VERIFIKASI PASSPHRASE';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px; border-radius: 10px;'>
                <h2 style='color: #0d6efd;'>SIPAMRUTAN PLUS</h2>
                <p>Halo Petugas,</p>
                <p>Gunakan kode OTP di bawah ini untuk aktivasi Passphrase Digital Anda:</p>
                <div style='background: #f8f9fa; padding: 15px; text-align: center; border-radius: 5px; margin: 20px 0;'>
                    <h1 style='letter-spacing: 10px; color: #333; margin: 0;'>$otp</h1>
                </div>
                <p style='color: #666; font-size: 0.9rem;'>Kode ini berlaku selama <b>5 menit</b>.</p>
                <p style='color: #dc3545; font-size: 0.8rem;'>Jangan berikan kode ini kepada siapapun demi keamanan akun Anda.</p>
                <hr style='border: 0; border-top: 1px solid #eee;'>
                <small>Sistem Keamanan Rutan Kelas IIA Ambon</small>
            </div>";

        $mail->send();
        echo "success";

    } catch (Exception $e) {
        echo "error";
    }
}
?>  