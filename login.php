<?php
session_start();
require_once 'config/koneksi.php';
$timeout_duration = 43200; 

if (isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];
    if ($elapsed_time > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: login?pesan=expired");
        exit();
    }
}
$_SESSION['last_activity'] = time();

if (isset($_SESSION['id'])) {
    header("Location: index");
    exit();
}

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $new_session_id = session_id();
            $user_id = $user['id'];
            $nama_user = $user['nama_lengkap'];
            try {
                $update_session = $conn->prepare("UPDATE users SET last_session_id = ? WHERE id = ?");
                $update_session->bind_param("si", $new_session_id, $user_id);
                $update_session->execute();
                $_SESSION['id']         = $user['id']; 
                $_SESSION['username']   = $user['username'];
                $_SESSION['nama']       = $nama_user;
                $_SESSION['role']       = $user['role'];
                $_SESSION['regu']       = $user['regu']; 
                $_SESSION['session_id'] = $new_session_id;
                $_SESSION['login_time'] = time();

                if ($user['is_first_login'] == 1) {
                    $_SESSION['force_change_password'] = true;
                    header("Location: ganti_password");
                    exit();
                }
                $ip = $_SERVER['REMOTE_ADDR'];
                $log_query = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas, ip_address) VALUES (?, ?, 'Login ke Sistem', ?)");
                $log_query->bind_param("iss", $user_id, $nama_user, $ip);
                $log_query->execute();

                header("Location: index");
                exit();

            } catch (mysqli_sql_exception $e) {
                $error = "Server database sibuk. Silakan coba beberapa saat lagi.";
            }
        } else {
            $error = "Password salah. Silakan coba lagi.";
        }
    } else {
        $error = "Akun tidak ditemukan.";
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
        :root { --primary-gradient: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); }
        body {
            background: #0f172a;
            background-image: radial-gradient(at 0% 0%, rgba(30, 58, 138, 0.5) 0, transparent 50%), 
                              radial-gradient(at 100% 100%, rgba(59, 130, 246, 0.3) 0, transparent 50%);
            height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: 'Inter', sans-serif; overflow: hidden;
        }
        .card-glass { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px; }
        .form-control { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: white; border-radius: 0 12px 12px 0; }
        .form-control:focus { background: rgba(255, 255, 255, 0.1); border-color: #3b82f6; color: white; box-shadow: none; }
        .btn-login { background: var(--primary-gradient); border: none; padding: 12px; border-radius: 12px; font-weight: 600; transition: 0.3s; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4); }
        .input-group-text { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #94a3b8; border-radius: 12px 0 0 12px; }
        .logo-wrapper { width: 80px; height: 80px; background: var(--primary-gradient); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .text-glass-muted { color: #94a3b8; }
    </style>
</head>
<body>

<div class="login-box" style="width: 100%; max-width: 400px; padding: 20px;">
    <div class="card card-glass text-white shadow-lg">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="logo-wrapper">
                    <i class="bi bi-shield-check-fill fs-1"></i>
                </div>
                <h3 class="fw-bold mb-1">SIPAMRUTAN</h3>
                <p class="text-glass-muted small uppercase">Security Management System</p>
            </div>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'expired'): ?>
                <div class="alert alert-warning border-0 bg-warning bg-opacity-25 text-white small mb-4">
                    <i class="bi bi-clock-history me-2"></i> Sesi habis (12 Jam). Silakan login kembali.
                </div>
            <?php endif; ?>

            <?php if ($error != ""): ?>
                <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-white small mb-4">
                    <i class="bi bi-exclamation-circle me-2"></i> <?= $error; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-glass-muted">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Petugas ID" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <label class="form-label small fw-semibold text-glass-muted">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-primary btn-login w-100 mb-3 text-white">
                    MASUK KE SISTEM
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="text-glass-muted mb-0" style="font-size: 0.75rem;">
                    &copy; 2026 Rutan Kelas IIA Ambon<br>
                    <span class="text-primary opacity-75">SIPAMRUTAN PLUS V.2.0</span>
                </p>
            </div>
        </div>
    </div>
</div>

</body>
</html>