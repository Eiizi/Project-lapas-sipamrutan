<?php
session_start();
require_once 'config/koneksi.php';

// Proteksi Halaman: Hanya Role Admin yang boleh masuk
if ($_SESSION['role'] !== 'Admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='dashboard_pimpinan';</script>";
    exit();
}

/**
 * LOGIKA PROSES (TAMBAH/HAPUS)
 */
if (isset($_POST['action'])) {
    if ($_POST['action'] == 'add_item') {
        $nama = $_POST['nama_barang'];
        $jml  = $_POST['jumlah'];
        $conn->query("INSERT INTO master_inventaris (nama_barang, jumlah_default) VALUES ('$nama', '$jml')");
    } 
    elseif ($_POST['action'] == 'delete_item') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM master_inventaris WHERE id = $id");
    }
    header("Location: admin_manage");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Control Panel - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        
        /* Desain Header Eksekutif Konsisten */
        .page-header { 
            background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%); 
            color: white; 
            padding: 40px 0 60px 0; 
            border-radius: 0 0 30px 30px; 
            margin-bottom: -30px; 
        }

        /* Desain Tombol Kembali Eksekutif */
        .btn-back-exec {
            background-color: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        .btn-back-exec:hover {
            background-color: #ffffff;
            color: #0d47a1;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }
        
        .card-manage { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: white; }
        
        /* Desain Tabs Modern */
        .nav-pills .nav-link {
            color: #6c757d;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: 0.3s;
            margin-right: 10px;
        }
        .nav-pills .nav-link.active {
            background-color: #0d6efd;
            color: white;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2);
        }

        /* Tabel Minimalis */
        .table-custom thead th { 
            background-color: #ffffff; 
            color: #6c757d; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            border-bottom: 2px solid #e9ecef; 
            padding: 18px 15px; 
        }
        .table-custom tbody td { padding: 18px 15px; vertical-align: middle; border-bottom: 1px solid #f1f3f5; }
        .table-custom tbody tr { transition: 0.2s ease; }
        .table-custom tbody tr:hover { background-color: #f8f9fa; transform: scale(1.002); }
    </style>
</head>
<body>

<div class="page-header shadow-sm no-print mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-database-fill-gear me-2 text-warning"></i> Control Panel</h3>
            <p class="mb-0 opacity-75 small">Kelola data master inventaris rutan dan akses manajemen pengguna.</p>
        </div>
        <a href="dashboard_pimpinan" class="btn btn-back-exec btn-sm rounded-pill px-4 fw-bold shadow-sm">
            <i class="bi bi-arrow-left me-2"></i> Kembali ke Executive
        </a>
    </div>
</div>

<div class="container pb-5">
    
    <div class="d-flex justify-content-center justify-content-md-start mb-4">
        <ul class="nav nav-pills bg-white p-2 rounded-4 shadow-sm" id="dbTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="inventaris-tab" data-bs-toggle="tab" data-bs-target="#inventaris" type="button"><i class="bi bi-box-seam me-1"></i> Master Inventaris</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button"><i class="bi bi-people-fill me-1"></i> Daftar Pengguna</button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="inventaris">
            <div class="card card-manage">
                <div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center rounded-top-4">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Data Barang Standar Penjagaan</h6>
                        <small class="text-muted">Item ini akan muncul di Buku Mutasi serah terima regu.</small>
                    </div>
                    <button class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddBarang">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Barang
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-4" width="80">NO</th>
                                    <th>Nama Barang / Inventaris</th>
                                    <th>Standar Jumlah Bawaan</th>
                                    <th class="text-center pe-4" width="100">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no='1';
                                $res = $conn->query("SELECT * FROM master_inventaris ORDER BY id DESC");
                                if($res->num_rows > 0):
                                    while($row = $res->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td class="ps-4 text-muted fw-bold"><?=$no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 text-primary rounded d-flex justify-content-center align-items-center me-3" style="width: 35px; height: 35px;">
                                                <i class="bi bi-upc-scan"></i>
                                            </div>
                                            <span class="fw-bold text-dark"><?= $row['nama_barang'] ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-semibold"><?= $row['jumlah_default'] ?></span></td>
                                    <td class="text-center pe-4">
                                        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus [<?= $row['nama_barang'] ?>] dari Master Inventaris?')">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="delete_item">
                                            <button type="submit" class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" style="width: 32px; height: 32px; padding: 0;">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile; 
                                else:
                                ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada barang di Master Inventaris.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="users">
            <div class="card card-manage">
                <div class="card-header bg-white p-4 border-bottom rounded-top-4">
                    <h6 class="fw-bold mb-0 text-dark">Manajemen Akun Terdaftar</h6>
                    <small class="text-muted">Daftar seluruh entitas yang memiliki hak akses sistem (Tabel: users).</small>
                </div>
                <div class="card-body p-0 text-nowrap">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-4">Nama Lengkap</th>
                                    <th>Username ID</th>
                                    <th>Unit / Regu</th>
                                    <th>Hak Akses (Role)</th>
                                    <th class="pe-4">Status Akun</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $res_u = $conn->query("SELECT * FROM users ORDER BY role ASC");
                                while($u = $res_u->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 35px; height: 35px;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= $u['nama_lengkap'] ?></div>
                                                <small class="text-muted"><?= $u['email'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code class="bg-light px-2 py-1 rounded text-primary fw-bold"><?= $u['username'] ?></code></td>
                                    <td>
                                        <?php if($u['regu'] !== '-'): ?>
                                            <span class="badge bg-light text-dark border"><i class="bi bi-shield-shaded me-1 text-primary"></i> <?= $u['regu'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $role_color = 'bg-secondary';
                                            if(strtolower($u['role']) == 'admin') $role_color = 'bg-danger';
                                            elseif(in_array($u['role'], ['Komandan Jaga', 'KPR', 'Karutan'])) $role_color = 'bg-primary';
                                        ?>
                                        <span class="badge <?= $role_color ?> px-3 py-2 rounded-pill"><?= $u['role'] ?></span>
                                    </td>
                                    <td class="pe-4">
                                        <?php if($u['is_first_login'] == 1): ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle rounded-pill"><i class="bi bi-exclamation-circle me-1"></i> Belum Ganti Pass</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle rounded-pill"><i class="bi bi-check-circle-fill me-1"></i> Aktif Beroperasi</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAddBarang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg rounded-4" method="POST">
            <div class="modal-header border-bottom-0 pb-0 mt-2 px-4">
                <h5 class="modal-title fw-bold text-dark">Tambah Master Inventaris</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <div class="alert alert-info bg-opacity-10 border-info-subtle small mb-4">
                    <i class="bi bi-info-circle-fill me-1"></i> Barang yang ditambahkan akan wajib dicek oleh regu jaga di setiap laporan mutasi.
                </div>
                <input type="hidden" name="action" value="add_item">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Nama Barang / Fasilitas</label>
                    <input type="text" name="nama_barang" class="form-control" placeholder="Contoh: Metal Detector / HT / Kunci Blok" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted">Standar Jumlah Bawaan</label>
                    <input type="text" name="jumlah" class="form-control" placeholder="Contoh: 2 Buah / 1 Set" required>
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>