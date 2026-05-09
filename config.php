<?php 
function getDeviceName() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $os = "Unknown OS";
    $browser = "Unknown Browser";
    if (preg_match('/windows|win32/i', $userAgent)) $os = 'Windows';
    elseif (preg_match('/android/i', $userAgent)) $os = 'Android';
    elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) $os = 'iOS';
    elseif (preg_match('/macintosh|mac os x/i', $userAgent)) $os = 'macOS';
    elseif (preg_match('/linux/i', $userAgent)) $os = 'Linux';
    if (preg_match('/edge/i', $userAgent)) $browser = 'Edge';
    elseif (preg_match('/chrome/i', $userAgent)) $browser = 'Chrome';
    elseif (preg_match('/firefox/i', $userAgent)) $browser = 'Firefox';
    elseif (preg_match('/safari/i', $userAgent)) $browser = 'Safari';
    
    return $os . " (" . $browser . ")";
}

function tulisLog($conn, $user_id, $nama, $pesan) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $device = getDeviceName(); 
    $user_id_clean = mysqli_real_escape_string($conn, $user_id);
    $nama_clean = mysqli_real_escape_string($conn, $nama);
    $pesan_clean = mysqli_real_escape_string($conn, $pesan);
    $ip_clean = mysqli_real_escape_string($conn, $ip);
    $device_clean = mysqli_real_escape_string($conn, $device);
    $conn->query("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, waktu, ip_address, device) 
                  VALUES ('$user_id_clean', '$nama_clean', '$pesan_clean', NOW(), '$ip_clean', '$device_clean')");
}
?>