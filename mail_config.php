<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/vendor/autoload.php'; 

function kirimEmailOTP($email_tujuan, $nama_tujuan, $otp_code) {
    $mail = new PHPMailer(true);


    $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        
        
        $mail->Username   = 'adminsipamrutan@gmail.com';  
        $mail->Password   = 'exje nhth jeml hikj'; 
        
        
       $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
       $mail->Port       = 465;

        
        $mail->setFrom('adminsipamrutan@gmail.com', 'SIPAMRUTAN Security');
    
        
        $mail->addAddress($email_tujuan, $nama_tujuan);
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi OTP - SIPAMRUTAN';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px; border-radius: 10px;'>
                <h2 style='color: #3b82f6;'>Verifikasi Reset Password</h2>
                <p>Halo <b>$nama_tujuan</b>,</p>
                <p>Kami menerima permintaan untuk mereset password akun Anda. Gunakan kode OTP di bawah ini untuk melanjutkan:</p>
                <div style='background: #f3f4f6; padding: 15px; text-align: center; border-radius: 8px;'>
                    <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #1e40af;'>$otp_code</span>
                </div>
                <p style='color: #6b7280; font-size: 12px; margin-top: 20px;'>
                    Kode ini berlaku selama 5 menit. Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.
                </p>
            </div>
        ";

        return $mail->send();
    } catch (Exception $e) {
        return false;
    }
}