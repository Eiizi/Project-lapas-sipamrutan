<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


$kunci_global = 'KUNCI_GLOBAL';

// =====================================================================
// BLOK API DRAFT LINTAS REGU
// =====================================================================
if (isset($_POST['is_ajax_draft_sekarang'])) {
    header('Content-Type: application/json');
    $user_id = $_SESSION['id'] ?? 0;
    $nama_user = $_SESSION['nama'] ?? '';
    
    if ($user_id != 0) {
        unset($_POST['is_ajax_draft_sekarang']);
        $data_json = json_encode($_POST);

        $stmt_draft_save = $conn->prepare("INSERT INTO draft_mutasi (regu, last_user, data_json) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data_json = VALUES(data_json), last_user = VALUES(last_user)");
        if ($stmt_draft_save) {
            $stmt_draft_save->bind_param("sss", $kunci_global, $nama_user, $data_json);
            $stmt_draft_save->execute();
        }
    }
    echo json_encode(['status' => 'sukses']);
    exit; 
}

if (!isset($_SESSION['id']) || !isset($_SESSION['nama'])) {
    header("Location: login");
    exit();
}

$user_id    = $_SESSION['id'];
$nama_user  = $_SESSION['nama'];
$regu_user  = $_SESSION['regu'] ?? '-';

// Daftar 26 Kunci Sesuai HAL 7
$daftar_kunci = [
    "Kunci Blok A", "Kunci Blok B", "Kunci Blok C", "Kunci Blok D", "Kunci Blok E",
    "Kunci Cell Strip", "Kunci Pos 1", "Kunci Pos 3", "Kunci Branggang 1", "Kunci Branggang 4",
    "Kunci Branggang Dapur", "Kunci Mesjid", "Kunci Gereja", "Kunci Kantin", "Kunci Wartel",
    "Kunci Ruang Tamu", "Kunci Transpas", "Kunci Bengkel", "Kunci Pintu 3", "Kunci Branggang Dapur (2)",
    "Kunci Graha Patimura", "Kunci Dapur", "Kunci Genset", "Kunci Pos Karupam", "Kunci Klinik", "Kunci Registrasi"
];

// ==========================================================
// FITUR AMBIL ALIH PAKSA
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    echo "<script>window.location.href='laporan_kunci';</script>"; 
    exit();
}

$is_locked = false;
$locked_by = "";
$draft_json = [];

// ==========================================================
// RADAR PENARIK DRAFT (DARI LACI GLOBAL)
// ==========================================================
$status_tarik = "KOSONG"; 
$stmt_draft = $conn->prepare("SELECT data_json, last_user FROM draft_mutasi WHERE regu = ?");
$stmt_draft->bind_param("s", $kunci_global);
$stmt_draft->execute();
$res_draft = $stmt_draft->get_result();

if ($row_draft = $res_draft->fetch_assoc()) {
    $raw_json = $row_draft['data_json'];
    if (!empty($raw_json) && $raw_json != '[]' && $raw_json != '{}') {
        $parsed = json_decode($raw_json, true);
        if (is_array($parsed)) {
            $draft_json = $parsed;
            $nama_terakhir = htmlspecialchars($row_draft['last_user']);
            $status_tarik = ($nama_terakhir == $nama_user) ? "Sukses Tarik Data" : "Melanjutkan ketikan: " . $nama_terakhir;
        }
    }
}

// SISTEM GEMBOK ESTAFET LINTAS REGU
$stmt_lock = $conn->prepare("SELECT last_user, lock_until FROM draft_mutasi WHERE regu = ?");
$stmt_lock->bind_param("s", $kunci_global);
$stmt_lock->execute();
$res_lock = $stmt_lock->get_result();

if ($row_lock = $res_lock->fetch_assoc()) {
    if ($row_lock['last_user'] != $nama_user && !empty($row_lock['lock_until']) && strtotime($row_lock['lock_until']) > time()) {
        $is_locked = true;
        $locked_by = $row_lock['last_user'];
    }
}

if (!$is_locked) {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_upd = $conn->prepare("INSERT INTO draft_mutasi (regu, last_user, lock_until) VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE last_user = ?, lock_until = ?");
    $stmt_upd->bind_param("sssss", $kunci_global, $nama_user, $lock_expiry, $nama_user, $lock_expiry);
    $stmt_upd->execute();
}

function val($field, $default = '', $draft_json) {
    if (isset($draft_json[$field]) && $draft_json[$field] !== '') return htmlspecialchars($draft_json[$field]);
    return $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kunci'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    // Validasi Akun
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $_SESSION['id']);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            // 1. Simpan Header
            $sql_h = "INSERT INTO laporan_kunci (hari, tanggal, waktu, regu, informasi_penting, nama_penyerah) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_h = $conn->prepare($sql_h);
            $stmt_h->bind_param("ssssss", $_POST['hari'], $_POST['tanggal'], $_POST['waktu'], $regu_user, $_POST['informasi_penting'], $nama_user);
            $stmt_h->execute();
            $laporan_id = $conn->insert_id;

            // 2. Simpan Detail Kunci
            $stmt_d = $conn->prepare("INSERT INTO laporan_kunci_detail (laporan_id, nama_kunci, kondisi, keterangan) VALUES (?, ?, ?, ?)");
            foreach ($_POST['kondisi_kunci'] as $nama => $kondisi) {
                $ket = $_POST['ket_kunci'][$nama] ?? '';
                $stmt_d->bind_param("isss", $laporan_id, $nama, $kondisi, $ket);
                $stmt_d->execute();
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Serah Terima Kunci Berhasil Dikirim!'); window.location.href='index';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Gagal: " . $e->getMessage() . "');</script>";
        }
    } else {
        echo "<script>alert('Password Akun Salah!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Serah Terima Kunci - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .navbar-kunci { background: #37474f; border-bottom: 5px solid #ffca28; color: white; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .table-kunci thead { background: #455a64; color: white; }
        .radio-baik:checked { background-color: #2e7d32; border-color: #2e7d32; }
        .radio-rusak:checked { background-color: #c62828; border-color: #c62828; }
        input:disabled, textarea:disabled, button:disabled { background-color: #e9ecef !important; cursor: not-allowed; }
    </style>
</head>
<body>

<nav class="navbar-kunci py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-outline-light btn-sm fw-bold me-3 shadow-sm" style="border-radius: 8px;"><i class="bi bi-arrow-left"></i> KEMBALI</a>
            <span class="fw-bold d-none d-md-inline"><i class="bi bi-key-fill me-2"></i> LAPORAN SERAH TERIMA KUNCI</span>
        </div>
        
        <div class="d-flex align-items-center gap-2">
            <div class="badge <?= $status_tarik == 'KOSONG' ? 'bg-danger' : 'bg-warning text-dark' ?> p-2 fs-6 border border-dark fw-bold">
                <i class="bi bi-cpu-fill me-1"></i> <?= $status_tarik ?>
            </div>
            <span id="statusDraft" class="ms-2 me-3 small fw-bold bg-white px-2 py-1 rounded shadow-sm text-muted">Aman</span>
            <?php if (!$is_locked): ?>
                <button type="button" class="btn btn-warning btn-sm fw-bold shadow-sm" onclick="serahkanAkses()">
                    <i class="bi bi-arrow-left-right me-1"></i> Estafet Lintas Regu
                </button>
            <?php endif; ?>
            <div class="badge bg-warning text-dark p-2 border shadow-sm ms-2">REGU: <?= $regu_user ?></div>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <?php if ($is_locked): ?>
        <div class="alert alert-danger shadow-sm mb-4 border-0 rounded-4 p-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <i class="bi bi-person-fill-lock fs-1 me-3"></i>
                <div>
                    <h5 class="fw-bold mb-1">FORMULIR TERKUNCI OLEH REKAN ANDA</h5>
                    <p class="mb-0">Sedang diisi oleh <b><?= $locked_by ?></b>. Anda hanya bisa memantau data.</p>
                </div>
            </div>
            <button type="button" class="btn btn-danger fw-bold shadow" onclick="ambilAlihPaksa()">
                <i class="bi bi-unlock-fill me-1"></i> Ambil Alih Paksa
            </button>
        </div>
    <?php endif; ?>

    <form id="formKunci" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        <div class="card card-custom p-4 mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary">I. DATA SERAH TERIMA</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="small fw-bold">HARI</label>
                    <input type="text" name="hari" class="form-control" value="<?= date('l') ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">TANGGAL</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>">
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">WAKTU (WIT)</label>
                    <input type="text" name="waktu" class="form-control" placeholder="Contoh: 20:00 WIT" value="<?= val('waktu', '', $draft_json) ?>">
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">PENYERAH</label>
                    <input type="text" class="form-control bg-light" value="<?= $nama_user ?>" readonly>
                </div>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary">II. RINCIAN KONDISI KUNCI</h6>
            <div class="row">
                <div class="col-md-12">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle table-kunci">
                            <thead class="text-center small">
                                <tr>
                                    <th width="5%">NO</th>
                                    <th width="35%">NAMA BARANG / KUNCI</th>
                                    <th width="15%">BAIK</th>
                                    <th width="15%">RUSAK</th>
                                    <th width="30%">KETERANGAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=1; foreach($daftar_kunci as $kunci): 
                                    $kondisi = isset($draft_json['kondisi_kunci'][$kunci]) ? $draft_json['kondisi_kunci'][$kunci] : 'Baik';
                                    $ket = isset($draft_json['ket_kunci'][$kunci]) ? $draft_json['ket_kunci'][$kunci] : '';
                                ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++ ?></td>
                                    <td class="fw-semibold ps-3"><?= $kunci ?></td>
                                    <td class="text-center">
                                        <input type="radio" name="kondisi_kunci[<?= $kunci ?>]" value="Baik" class="form-check-input fs-5 radio-baik" <?= $kondisi == 'Baik' ? 'checked' : '' ?>>
                                    </td>
                                    <td class="text-center">
                                        <input type="radio" name="kondisi_kunci[<?= $kunci ?>]" value="Rusak" class="form-check-input fs-5 radio-rusak" <?= $kondisi == 'Rusak' ? 'checked' : '' ?>>
                                    </td>
                                    <td>
                                        <input type="text" name="ket_kunci[<?= $kunci ?>]" class="form-control form-control-sm" placeholder="..." value="<?= htmlspecialchars($ket) ?>">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4">
            <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary">III. INFORMASI PENTING</h6>
            <textarea name="informasi_penting" class="form-control" rows="3" placeholder="Tuliskan catatan khusus pergerakan kunci di sini..."><?= val('informasi_penting', '', $draft_json) ?></textarea>
        </div>

        <?php if (!$is_locked): ?>
        <div class="text-end">
            <button type="button" id="btnKirimKunci" class="btn btn-dark btn-lg px-5 rounded-pill fw-bold shadow">
                KIRIM KE PIMPINAN <i class="bi bi-send-fill ms-2"></i>
            </button>
        </div>
        <?php endif; ?>
        </fieldset>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

function autoSave() {
    <?php if ($is_locked) echo "return;"; ?>
    
    // Serialize() adalah cara paling mantap untuk menyedot input radio dan text array
    let draftData = $('#formKunci').serialize() + '&is_ajax_draft_sekarang=1';

    $('#statusDraft').html('<span class="text-warning"><i class="bi bi-cloud-arrow-up-fill"></i> Menyimpan...</span>');

    $.ajax({
        url: window.location.href,
        type: 'POST',
        data: draftData,
        dataType: 'json',
        success: function(res) {
            if(res && res.status === 'sukses') {
                $('#statusDraft').html('<span class="text-success fw-bold"><i class="bi bi-cloud-check-fill"></i> Tersimpan</span>');
            } else {
                $('#statusDraft').html('<span class="text-danger fw-bold"><i class="bi bi-x-circle-fill"></i> Gagal Simpan</span>');
            }
        },
        error: function() {
            $('#statusDraft').html('<span class="text-danger fw-bold"><i class="bi bi-wifi-off"></i> Gagal Koneksi</span>');
        }
    });
}

// Trigger AutoSave saat ada yang mengetik atau klik radio button
$(document).on('change keyup', '#formKunci input, #formKunci textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Laporan?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#37474f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Ambil Alih!'
    }).then((res) => {
        if (res.isConfirmed) {
            window.location.href = '?ambil_alih=1';
        }
    });
}

function serahkanAkses() {
    Swal.fire({
        title: 'Buka Gembok Formulir?',
        text: "Anda akan keluar dari mode edit agar rekan dari Shift/Regu lain bisa melanjutkan laporan ini.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ffca28',
        confirmButtonText: 'Ya, Serahkan'
    }).then((res) => {
        if (res.isConfirmed) {
            autoSave();
            window.location.href = 'menu_mutasi'; 
        }
    });
}

$('#btnKirimKunci').on('click', function() {
    // Validasi input Waktu harus diisi
    if($('input[name="waktu"]').val().trim() === '') {
        $('input[name="waktu"]').addClass('is-invalid');
        Swal.fire('Data Belum Lengkap', 'Waktu serah terima wajib diisi!', 'warning');
        return;
    } else {
        $('input[name="waktu"]').removeClass('is-invalid');
    }

    Swal.fire({
        title: 'Konfirmasi Serah Terima',
        text: 'Masukkan Password Akun Anda untuk Verifikasi Identitas:',
        input: 'password',
        showCancelButton: true,
        confirmButtonColor: '#37474f',
        confirmButtonText: 'Kirim Laporan'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#formKunci');
            $('<input>').attr({type: 'hidden', name: 'simpan_kunci', value: '1'}).appendTo('#formKunci');
            $('#formKunci').submit();
        } else if (res.isConfirmed && !res.value) {
            Swal.fire('Error', 'Password tidak boleh kosong!', 'error');
        }
    });
});
</script>
</body>
</html>