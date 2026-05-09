<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Akses Terbatas | SIPAMRUTAN PLUS</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root { 
            --primary: #1e293b; 
            --accent: #3b82f6; 
            --bg-gradient: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }

        body { 
            background: var(--bg-gradient);
            font-family: 'Plus Jakarta Sans', sans-serif; 
            height: 100vh; 
            display: flex; 
            align-items: center; 
            overflow: hidden;
        }

        .error-card { 
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 2.5rem; 
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 40px 80px -20px rgba(0,0,0,0.08); 
            padding: 4rem 2rem; 
            position: relative;
            z-index: 1;
        }
        .shape {
            position: absolute;
            z-index: 0;
            filter: blur(80px);
            border-radius: 50%;
        }
        .shape-1 { width: 300px; height: 300px; background: rgba(59, 130, 246, 0.15); top: -100px; right: -100px; }
        .shape-2 { width: 250px; height: 250px; background: rgba(239, 68, 68, 0.1); bottom: -50px; left: -50px; }

        .icon-box { 
            width: 100px; 
            height: 100px; 
            background: var(--primary); 
            color: white; 
            border-radius: 2rem; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 3rem; 
            margin: 0 auto 2rem;
            transform: rotate(-10deg);
            box-shadow: 0 20px 40px rgba(30, 41, 59, 0.3);
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(-10deg); }
            50% { transform: translateY(-15px) rotate(-5deg); }
        }

        .error-num { 
            font-size: 8rem; 
            font-weight: 800; 
            letter-spacing: -5px;
            background: linear-gradient(to bottom, #1e293b, #64748b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 0.8;
            margin-bottom: 1.5rem;
        }

        .btn-back {
            background: var(--primary);
            color: white;
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 1rem;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-back:hover {
            background: #0f172a;
            color: white;
            transform: scale(1.05);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .system-badge {
            background: #f1f5f9;
            color: #64748b;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8 text-center">
                <div class="error-card">
                    <div class="icon-box">
                        <i class="bi bi-shield-slash"></i>
                    </div>
                    
                    <div class="error-num">404</div>
                    
                    <h2 class="fw-bold text-dark mb-3">Tautan Tidak Aman</h2>
                    
                    <p class="text-muted mb-5 px-md-4">
                        Halaman yang Anda akses tidak ditemukan atau berada dalam <strong>area terlarang</strong>. Pastikan URL benar atau hubungi administrator IT Rutan.
                    </p>
                    
                    <div class="d-flex justify-content-center">
                        <a href="login" class="btn btn-back">
                            <i class="bi bi-arrow-left"></i>
                            Kembali Ke Beranda
                        </a>
                    </div>
                </div>
                
                <div class="mt-5">
                    <span class="system-badge">
                        <i class="bi bi-cpu-fill me-2"></i>SIPAMRUTAN SECURE PROTOCOL v.2.6
                    </span>
                    <p class="mt-3 text-secondary x-small">© 2026 Developed by Muhamad Nasir Asbi</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>