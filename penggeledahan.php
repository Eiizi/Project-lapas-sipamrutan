<?php
session_start();
require_once 'config/koneksi.php'; 
include "phpqrcode/qrlib.php"; 

$notif = "";
$user_id = $_SESSION['id'] ?? null;

if (isset($_POST['simpan_geledah_final'])) {
    if (!$user_id) {
        die("Sesi berakhir. Silakan login kembali.");
    }

    $tanggal          = $_POST['tanggal'];
    $waktu            = $_POST['waktu'];
    $lokasi           = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $nama_wbp         = mysqli_real_escape_string($conn, $_POST['nama_wbp']);
    $jenis            = $_POST['jenis_geledah'];
    $ket              = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    $nama_petugas     = $_SESSION['nama'] ?? 'Petugas';
    $passphrase_input = $_POST['passphrase'];
    $password_akun    = $_POST['password_verifikasi_user'];
    $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result();
    $data_user = $res_user->fetch_assoc();


    //verifikasi password akun dan passphrase!! penting wok
    if ($data_user) {
        $pwd_match = password_verify($password_akun, $data_user['password']);
        $ps_match  = password_verify($passphrase_input, $data_user['passphrase_verif']);

        if ($pwd_match && $ps_match) {
            $conn->begin_transaction();
            try {
                $status_awal = "Belum";
                $pass_verif_id = "SRCH-" . strtoupper(substr(hash('sha256', time().$lokasi), 0, 8));
                $sql = "INSERT INTO penggeledahan (
                            tanggal, waktu, lokasi_geledah, nama_wbp, 
                            jenis_geledah, petugas_id, nama_petugas, 
                            keterangan, status_koma, status_kpr, 
                            status_karutan, status_sah, passphrase_verif
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum', ?)";
                
                $stmt_ins = $conn->prepare($sql);
                $stmt_ins->bind_param("sssssissssss", 
                    $tanggal, $waktu, $lokasi, $nama_wbp, $jenis, 
                    $user_id, $nama_petugas, $ket, $status_awal, 
                    $status_awal, $status_awal, $passphrase_input
                );
                
                if (!$stmt_ins->execute()) throw new Exception("Gagal simpan data utama: " . $stmt_ins->error);

                $last_id = $conn->insert_id; 
                if (!empty($_POST['nama_barang'])) {
                    foreach ($_POST['nama_barang'] as $key => $val) {
                        if (!empty($val)) {
                            $nama_b = mysqli_real_escape_string($conn, $val);
                            $jml    = mysqli_real_escape_string($conn, $_POST['jumlah'][$key]);
                            $kb     = isset($_POST['ket_barang'][$key]) ? mysqli_real_escape_string($conn, $_POST['ket_barang'][$key]) : '';
                            
                            $nama_file = NULL;
                            if (isset($_FILES['foto_barang']['name'][$key]) && $_FILES['foto_barang']['error'][$key] == 0) {
                                $target_dir = "uploads/";
                                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                                $ext = pathinfo($_FILES['foto_barang']['name'][$key], PATHINFO_EXTENSION);
                                $nama_file = "sitaan_" . time() . "_" . $key . "." . $ext;
                                move_uploaded_file($_FILES['foto_barang']['tmp_name'][$key], $target_dir . $nama_file);
                            }

                            $conn->query("INSERT INTO barang_sitaan (penggeledahan_id, nama_barang, jumlah, keterangan_barang, foto_barang) 
                                          VALUES ('$last_id', '$nama_b', '$jml', '$kb', '$nama_file')");
                        }
                    }
                }

                $conn->commit();
                $notif = "<div class='alert alert-success border-0 shadow animate__animated animate__fadeIn'>
                            <i class='bi bi-check-circle-fill me-2'></i>
                            <strong>BERHASIL!</strong> Laporan dikirim. Menunggu verifikasi: <b>Komandan Jaga > KPR > Karutan</b>.
                          </div>";

            } catch (Exception $e) {
                $conn->rollback(); 
                $notif = "<div class='alert alert-danger'><strong>ERROR:</strong> " . $e->getMessage() . "</div>";
            }
        } else {
            $err = !$pwd_match ? "Password Akun Salah!" : "Kode Pengesahan Salah!";
            $notif = "<div class='alert alert-danger animate__animated animate__shakeX'>
                        <i class='bi bi-shield-slash-fill me-2'></i><strong>Otorisasi Gagal!</strong> $err
                      </div>";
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        :root { --primary-dark: #1a1a1a; --accent-red: #dc3545; }
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .form-label { font-weight: 700; font-size: 0.75rem; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
        .signature-section { background: #fff3cd; border: 2px dashed #ffc107; border-radius: 15px; padding: 20px; }
        .btn-sah { background: #1a1a1a; color: white; border-radius: 10px; padding: 10px 20px; font-weight: 600; transition: 0.3s; }
        .btn-sah:hover { background: #dc3545; transform: translateY(-2px); }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4 py-3 shadow-sm">
    <div class="container d-flex align-items-center">
        
        <a href="index" class="btn btn-light btn-sm text-dark fw-bold me-4 shadow-sm" style="border-radius: 8px;">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>

        <div class="d-flex align-items-center text-white">
            <i class="bi bi-shield-fill-check text-warning me-2 fs-3"></i>
            <div>
                <span class="fw-bold d-block" style="line-height: 1;">SIPAMRUTAN</span>
                <small style="font-size: 0.7rem; color: #aaa;">Input Penggeledahan Berjenjang</small>
            </div>
        </div>
        
    </div>
</nav>

<div class="container pb-5">
    <?= $notif ?>
    
    <form id="formGeledah" action="" method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-4 text-dark"><i class="bi bi-info-circle me-2"></i>Data Pemeriksaan</h6>
                        <div class="mb-3">
                            <label class="form-label">Tanggal & Jam</label>
                            <div class="input-group">
                                <input type="date" name="tanggal" id="tanggal" class="form-control border-0 bg-light" value="<?= date('Y-m-d') ?>" required>
                                <input type="time" name="waktu" id="waktu" class="form-control border-0 bg-light" value="<?= date('H:i') ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lokasi / Titik Geledah</label>
                            <input type="text" name="lokasi" id="lokasi" class="form-control border-0 bg-light" placeholder="Contoh: Kamar 05 Blok A" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">WBP Terkait</label>
                            <input type="text" name="nama_wbp" id="nama_wbp" class="form-control border-0 bg-light fw-bold" placeholder="Nama Narapidana" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Geledah</label>
                            <select name="jenis_geledah" class="form-select border-0 bg-light">
                                <option value="Rutin">Pemeriksaan Rutin</option>
                                <option value="Insidentil">Pemeriksaan Insidentil</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Keterangan Singkat</label>
                            <textarea name="keterangan" id="keterangan" class="form-control border-0 bg-light" rows="3"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="bi bi-archive-fill text-danger me-2"></i>Barang Bukti Sitaan</h6>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" onclick="addBarang()">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Barang
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="tabelBarang">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="ps-4">Nama Barang</th>
                                        <th width="80">Qty</th>
                                        <th>Keterangan</th>
                                        <th width="180">Foto Bukti</th>
                                        <th width="50"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="ps-4"><input type="text" name="nama_barang[]" class="form-control form-control-sm" required></td>
                                        <td><input type="number" name="jumlah[]" class="form-control form-control-sm text-center" value="1"></td>
                                        <td><input type="text" name="ket_barang[]" class="form-control form-control-sm" placeholder="Contoh: Di bawah kasur"></td>
                                        <td><input type="file" name="foto_barang[]" class="form-control form-control-sm" accept="image/*"></td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="signature-section shadow-sm animate__animated animate__fadeInUp">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h6 class="fw-bold mb-1 text-warning-emphasis"><i class="bi bi-fingerprint"></i> Digital Signature Petugas</h6>
                            <p class="small text-muted mb-0">Laporan akan diteruskan ke <strong>Komandan Jaga</strong> setelah disahkan.</p>
                        </div>
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="password" id="passphrase_field" name="passphrase" class="form-control border-warning" placeholder="Masukkan Kode Pengesahan" required>
                                <button type="button" id="btnProses" class="btn btn-sah">KIRIM LAPORAN</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function addBarang() {
        var table = document.getElementById('tabelBarang').getElementsByTagName('tbody')[0];
        var row = table.insertRow();
        row.innerHTML = `
            <td class="ps-4"><input type="text" name="nama_barang[]" class="form-control form-control-sm" required></td>
            <td><input type="number" name="jumlah[]" class="form-control form-control-sm text-center" value="1"></td>
            <td><input type="text" name="ket_barang[]" class="form-control form-control-sm"></td>
            <td><input type="file" name="foto_barang[]" class="form-control form-control-sm" accept="image/*"></td>
            <td class="pe-4 text-center"><button type="button" class="btn btn-sm text-danger" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
        `;
    }

    $('#btnProses').on('click', function() {
        let ps = $('#passphrase_field').val();
        let lokasi = $('#lokasi').val();
        let wbp = $('#nama_wbp').val();
        
        if(!ps || !lokasi || !wbp) {
            return Swal.fire('Data Tidak Lengkap', 'Harap isi lokasi, nama WBP, dan Kode Pengesahan!', 'warning');
        }

        Swal.fire({
            title: 'Konfirmasi Password Akun',
            text: 'Masukkan password login Anda untuk mengonfirmasi identitas pelapor.',
            input: 'password',
            inputAttributes: { autofocus: 'true' },
            showCancelButton: true,
            confirmButtonText: 'Sahkan & Kirim',
            confirmButtonColor: '#1a1a1a',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if(res.isConfirmed && res.value) {
                $('<input>').attr({type: 'hidden', name: 'password_verifikasi_user', value: res.value}).appendTo('#formGeledah');
                $('<input>').attr({type: 'hidden', name: 'simpan_geledah_final', value: '1'}).appendTo('#formGeledah');
                
                $('#formGeledah').submit();
            }
        });
    });
</script>
</body>
</html>