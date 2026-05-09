<?php
include 'cek_sesi.php';
if ($_SESSION['role'] !== 'pimpinan') { 
    header("Location: index"); 
    exit(); 
}

$message = "";
function tulisLogLokal($conn, $user_id, $nama, $aktivitas) {
    $stmt = $conn->prepare("INSERT INTO log_aktivitas (user_id, nama_user, aktivitas) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $nama, $aktivitas);
    $stmt->execute();
}

if (isset($_POST['konfirmasi_sah'])) {
    $id = intval($_POST['id_laporan']);
    $tipe = $_POST['tipe_laporan'];
    $passphrase_input = $_POST['passphrase'];
    $user_id = $_SESSION['id'];
    $query_pimpinan = $conn->query("SELECT passphrase_verif FROM users WHERE id = '$user_id'");
    $data_pimpinan = $query_pimpinan->fetch_assoc();
    if ($data_pimpinan && password_verify($passphrase_input, $data_pimpinan['passphrase_verif'])) {
        $nama_pimpinan = $_SESSION['nama'];
        $waktu = date('Y-m-d H:i:s');

        $target_tabel = [
            'mutasi' => 'buku_mutasi',
            'kejadian' => 'laporan_kejadian'
        ];

        if (array_key_exists($tipe, $target_tabel)) {
            $tbl = $target_tabel[$tipe];
            $update = $conn->query("UPDATE $tbl SET status_sah='Sah', disahkan_oleh='$nama_pimpinan', tgl_sah='$waktu' WHERE id=$id");
            
            if ($update) {
                tulisLogLokal($conn, $user_id, $nama_pimpinan, "Mengesahkan Digital $tipe ID: $id");
                $message = "<div class='alert alert-success border-0 shadow-sm animate__animated animate__fadeIn'>
                                <i class='bi bi-shield-check me-2'></i> Laporan $tipe BERHASIL disahkan secara digital!
                            </div>";
            }
        }
    } else {
        $message = "<div class='alert alert-danger border-0 shadow-sm animate__animated animate__shakeX'>
                        <i class='bi bi-shield-slash me-2'></i> <strong>Gagal!</strong> Passphrase salah. Pengesahan dibatalkan.
                    </div>";
    }
}
$list_mutasi = $conn->query("SELECT * FROM buku_mutasi WHERE status_sah='Belum' ORDER BY tanggal DESC");
$list_kejadian = $conn->query("SELECT * FROM laporan_kejadian WHERE status_sah='Belum' ORDER BY tanggal DESC");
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
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .card-table { border: none; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .nav-link { font-weight: 600; color: #64748b; border: none !important; }
        .nav-link.active { color: #0f172a !important; background: transparent !important; border-bottom: 3px solid #0f172a !important; }
        .modal-content { border: none; border-radius: 20px; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-fill-check me-2"></i>DIGITAL SIGNATURE</a>
        <a href="dashboard_pimpinan" class="btn btn-outline-light btn-sm">Kembali</a>
    </div>
</nav>

<div class="container">
    <div class="mb-4">
        <h3 class="fw-bold">Antrean Pengesahan</h3>
        <p class="text-muted">Gunakan Passphrase Anda untuk memberikan tanda tangan digital pada laporan.</p>
    </div>

    <?= $message ?>

    <ul class="nav nav-tabs mb-3" id="myTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-mutasi">Buku Mutasi</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kejadian">Laporan Kejadian</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-mutasi">
            <div class="card card-table overflow-hidden">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Regu</th>
                            <th>Petugas</th>
                            <th class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($m = $list_mutasi->fetch_assoc()): ?>
                        <tr>
                            <td><?= $m['tanggal'] ?></td>
                            <td><span class="badge bg-info text-dark"><?= $m['yang_menyerahkan'] ?></span></td>
                            <td><?= $m['petugas_nama'] ?></td>
                            <td class="text-center">
                                <button class="btn btn-primary btn-sm rounded-pill px-3" 
                                        onclick="bukaModal('mutasi', <?= $m['id'] ?>, 'Mutasi Regu <?= $m['yang_menyerahkan'] ?>')">
                                    Sahkan Digital
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-kejadian">
            <div class="card card-table overflow-hidden">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Judul Insiden</th>
                            <th>Pelapor</th>
                            <th class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($k = $list_kejadian->fetch_assoc()): ?>
                        <tr>
                            <td><?= $k['tanggal'] ?></td>
                            <td class="fw-bold text-danger"><?= $k['judul_kejadian'] ?></td>
                            <td><?= $k['petugas_pelapor'] ?></td>
                            <td class="text-center">
                                <button class="btn btn-primary btn-sm rounded-pill px-3" 
                                        onclick="bukaModal('kejadian', <?= $k['id'] ?>, '<?= $k['judul_kejadian'] ?>')">
                                    Sahkan Digital
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalSah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <form action="" method="POST">
                <div class="modal-body p-4 text-center">
                    <i class="bi bi-shield-lock-fill text-primary display-4 mb-3"></i>
                    <h5 class="fw-bold">Otorisasi Digital</h5>
                    <p class="text-muted small">Anda akan mengesahkan: <br><strong id="nama_laporan"></strong></p>
                    
                    <input type="hidden" name="id_laporan" id="id_laporan">
                    <input type="hidden" name="tipe_laporan" id="tipe_laporan">
                    
                    <div class="mt-4">
                        <label class="form-label small fw-bold">MASUKKAN PASSPHRASE PIMPINAN</label>
                        <input type="password" name="passphrase" class="form-control form-control-lg text-center border-primary" 
                               placeholder="******" required autofocus>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="konfirmasi_sah" class="btn btn-primary rounded-pill px-4">Sahkan Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function bukaModal(tipe, id, nama) {
    document.getElementById('tipe_laporan').value = tipe;
    document.getElementById('id_laporan').value = id;
    document.getElementById('nama_laporan').innerText = nama;
    
    var myModal = new bootstrap.Modal(document.getElementById('modalSah'));
    myModal.show();
}
</script>
</body>
</html>