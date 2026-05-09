<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS POS DALAM
// =====================================================================
$kunci_global = 'POS_DALAM_GLOBAL';

// =====================================================================
// 🚀 BLOK API DRAFT LINTAS REGU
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

if (!isset($_SESSION['id']) || !isset($_SESSION['nama'])) { header("Location: login"); exit(); }

$user_id    = $_SESSION['id'];
$nama_user  = $_SESSION['nama'];
$regu_user  = $_SESSION['regu'] ?? '-';

// ==========================================================
// FITUR AMBIL ALIH PAKSA
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    echo "<script>window.location.href='pos_dalam';</script>"; 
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pos_dalam'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    // 1. Validasi Akun
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $_SESSION['id']);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            // 2. Simpan Header Pos Dalam
            $sql_h = "INSERT INTO pos_dalam (hari, tanggal, jam_mulai, petugas_penyerah, info_penting, instruksi_pimpinan, instruksi_lainnya) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_h = $conn->prepare($sql_h);
            $stmt_h->bind_param("sssssss", $_POST['hari'], $_POST['tanggal'], $_POST['jam_mulai'], $nama_user, $_POST['info_penting'], $_POST['instruksi_pimpinan'], $_POST['instruksi_lainnya']);
            $stmt_h->execute();
            $pos_id = $conn->insert_id;

            // 3. Simpan Personel (Looping)
            if (isset($_POST['p_nama'])) {
                $stmt_p = $conn->prepare("INSERT INTO pos_dalam_personel (pos_id, nama_petugas, penempatan_pos, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['p_nama'] as $key => $val) {
                    if(!empty($val)) {
                        $stmt_p->bind_param("issss", $pos_id, $val, $_POST['p_pos'][$key], $_POST['p_mulai'][$key], $_POST['p_selesai'][$key]);
                        $stmt_p->execute();
                    }
                }
            }

            // 4. Simpan Uraian (Looping)
            if (isset($_POST['u_uraian'])) {
                $stmt_u = $conn->prepare("INSERT INTO pos_dalam_uraian (pos_id, jam_masuk, jam_keluar, uraian) VALUES (?, ?, ?, ?)");
                foreach ($_POST['u_uraian'] as $key => $val) {
                    if(!empty($val)) {
                        $stmt_u->bind_param("isss", $pos_id, $_POST['u_masuk'][$key], $_POST['u_keluar'][$key], $val);
                        $stmt_u->execute();
                    }
                }
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Pos Dalam Berhasil Terkirim!'); window.location.href='index';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Gagal Simpan: " . $e->getMessage() . "');</script>";
        }
    } else {
        echo "<script>alert('Autentikasi Gagal! Passphrase Akun Salah.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Pos Dalam - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .nav-pos-dalam { background: #1a237e; color: white; border-bottom: 4px solid #ffd600; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table-custom thead { background: #f8f9fa; font-size: 0.8rem; text-transform: uppercase; }
        .btn-add { background-color: #1a237e; color: white; border-radius: 50px; font-size: 0.8rem; }
        input:disabled, textarea:disabled, button:disabled { background-color: #e9ecef !important; cursor: not-allowed; }
    </style>
</head>
<body>

<nav class="nav-pos-dalam py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-outline-light btn-sm fw-bold px-3 me-3"><i class="bi bi-arrow-left"></i> KEMBALI</a>
            <span class="fw-bold fs-5 d-none d-md-inline"><i class="bi bi-shield-lock-fill me-2"></i> LAPORAN POS DALAM</span>
        </div>
        
        <div class="d-flex align-items-center gap-2">
            <div class="badge <?= $status_tarik == 'KOSONG' ? 'bg-danger' : 'bg-warning text-dark' ?> p-2 fs-6 border shadow-sm fw-bold">
                <i class="bi bi-cpu-fill me-1"></i> <?= $status_tarik ?>
            </div>
            <span id="statusDraft" class="ms-2 me-3 small fw-bold text-light px-2 py-1 rounded shadow-sm">Aman</span>
            
            <?php if (!$is_locked): ?>
                <button type="button" class="btn btn-warning btn-sm fw-bold shadow-sm" onclick="serahkanAkses()">
                    <i class="bi bi-arrow-left-right me-1"></i> Estafet Lintas Regu
                </button>
            <?php endif; ?>
            <div class="badge bg-danger p-2 shadow-sm ms-2">REGU: <?= $regu_user ?></div>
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

    <form id="formPosDalam" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        <div class="card card-custom p-4 mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="small fw-bold mb-1 text-muted">HARI <span class="text-danger">*</span></label>
                    <input type="text" name="hari" class="form-control fw-bold" value="<?= date('l') ?>" readonly required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold mb-1 text-muted">TANGGAL <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold mb-1 text-muted">MULAI JAM (WIT) <span class="text-danger">*</span></label>
                    <input type="time" name="jam_mulai" class="form-control" value="<?= val('jam_mulai', '08:00', $draft_json) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold mb-1 text-muted">PETUGAS PENYERAH</label>
                    <input type="text" class="form-control bg-light" value="<?= $nama_user ?>" readonly>
                </div>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-people-fill me-2"></i>I. NAMA PETUGAS PENEMPATAN</h6>
                <button type="button" class="btn btn-add px-3" onclick="addRowPersonel()"><i class="bi bi-plus-lg me-1"></i> Tambah Petugas</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="tablePersonel">
                    <thead class="text-center table-custom">
                        <tr>
                            <th width="35%">Nama Petugas <span class="text-danger">*</span></th>
                            <th width="20%">Pos <span class="text-danger">*</span></th>
                            <th width="20%">Jam Mulai</th>
                            <th width="20%">Jam Selesai</th>
                            <th width="5%">#</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $personels = [];
                        if(isset($draft_json['p_nama'])) {
                            foreach($draft_json['p_nama'] as $k => $nm) {
                                $personels[] = [
                                    'nama' => $nm,
                                    'pos' => $draft_json['p_pos'][$k] ?? 'DALAM',
                                    'jm' => $draft_json['p_mulai'][$k] ?? '',
                                    'js' => $draft_json['p_selesai'][$k] ?? ''
                                ];
                            }
                        }
                        if(empty($personels)) $personels[] = ['nama'=>'', 'pos'=>'DALAM', 'jm'=>'', 'js'=>''];
                        
                        foreach($personels as $p): ?>
                        <tr>
                            <td><input type="text" name="p_nama[]" class="form-control form-control-sm" placeholder="Contoh: BRIAN P" value="<?= htmlspecialchars($p['nama']) ?>" required></td>
                            <td><input type="text" name="p_pos[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['pos']) ?>" required></td>
                            <td><input type="time" name="p_mulai[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['jm']) ?>"></td>
                            <td><input type="time" name="p_selesai[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['js']) ?>"></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-journal-text me-2"></i>II. RINCIAN PELAKSANAAN TUGAS</h6>
                <button type="button" class="btn btn-add px-3" onclick="addRowUraian()"><i class="bi bi-plus-lg me-1"></i> Tambah Kegiatan</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="tableUraian">
                    <thead class="text-center table-custom">
                        <tr>
                            <th width="12%">Jam M</th>
                            <th width="12%">Jam K</th>
                            <th>Uraian Kegiatan <span class="text-danger">*</span></th>
                            <th width="5%">#</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $uraians = [];
                        if(isset($draft_json['u_uraian'])) {
                            foreach($draft_json['u_uraian'] as $k => $ur) {
                                $uraians[] = [
                                    'masuk' => $draft_json['u_masuk'][$k] ?? '',
                                    'keluar' => $draft_json['u_keluar'][$k] ?? '',
                                    'uraian' => $ur
                                ];
                            }
                        }
                        if(empty($uraians)) $uraians[] = ['masuk'=>'', 'keluar'=>'', 'uraian'=>''];
                        
                        foreach($uraians as $ur): ?>
                        <tr>
                            <td><input type="time" name="u_masuk[]" class="form-control form-control-sm" value="<?= htmlspecialchars($ur['masuk']) ?>"></td>
                            <td><input type="time" name="u_keluar[]" class="form-control form-control-sm" value="<?= htmlspecialchars($ur['keluar']) ?>"></td>
                            <td><textarea name="u_uraian[]" class="form-control form-control-sm" rows="1" placeholder="Rincian tugas..." required><?= htmlspecialchars($ur['uraian']) ?></textarea></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4">
            <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-exclamation-triangle-fill me-2"></i>III. INFORMASI PENTING & INSTRUKSI</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="small fw-bold mb-1">FORTING (Info Penting)</label>
                    <textarea name="info_penting" class="form-control" rows="3" placeholder="Tulis catatan penting..."><?= val('info_penting', '', $draft_json) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="small fw-bold mb-1">INSTRUKSI PIMPINAN</label>
                    <textarea name="instruksi_pimpinan" class="form-control" rows="3"><?= val('instruksi_pimpinan', '', $draft_json) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="small fw-bold mb-1">INSTRUKSI LAINNYA</label>
                    <textarea name="instruksi_lainnya" class="form-control" rows="3"><?= val('instruksi_lainnya', '', $draft_json) ?></textarea>
                </div>
            </div>
        </div>

        <!-- BLOK PASSPHRASE BARU (Agar konsisten dengan file lain) -->
        <div class="card card-custom p-5 text-center mb-4">
            <i class="bi bi-shield-check text-primary" style="font-size: 4rem;"></i>
            <h4 class="fw-bold mt-3">Validasi Akhir Laporan</h4>
            <p class="text-muted">Masukkan Passphrase sebagai tanda tangan elektronik Anda.</p>

            <?php if (!$is_locked): ?>
            <div class="row justify-content-center mt-3">
                <div class="col-md-5">
                    <div class="input-group input-group-lg shadow-sm border border-primary border-2 rounded-3">
                        <input type="password" name="passphrase" id="inputPassphrase" class="form-control border-0" placeholder="Passphrase Anda..." required>
                        <button type="button" id="btnSubmitPosDalam" class="btn btn-primary px-4 fw-bold">SAHKAN</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        </fieldset>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// =========================================================================
// MESIN AUTO-SAVE LINTAS REGU
// =========================================================================
function autoSave() {
    <?php if ($is_locked) echo "return;"; ?>
    
    let draftData = $('#formPosDalam').serialize() + '&is_ajax_draft_sekarang=1';

    $('#statusDraft').html('<span class="text-warning"><i class="bi bi-cloud-arrow-up-fill"></i> Menyimpan...</span>');

    $.ajax({
        url: window.location.href,
        type: 'POST',
        data: draftData,
        dataType: 'json',
        success: function(res) {
            if(res && res.status === 'sukses') {
                $('#statusDraft').html('<span class="text-white fw-bold"><i class="bi bi-cloud-check-fill"></i> Tersimpan</span>');
            } else {
                $('#statusDraft').html('<span class="text-danger fw-bold"><i class="bi bi-x-circle-fill"></i> Gagal Simpan</span>');
            }
        },
        error: function() {
            $('#statusDraft').html('<span class="text-danger fw-bold"><i class="bi bi-wifi-off"></i> Gagal Koneksi</span>');
        }
    });
}

$(document).on('change keyup', '#formPosDalam input:not(#inputPassphrase), #formPosDalam textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Laporan?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1a237e',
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

function addRowPersonel() {
    let row = `<tr>
        <td><input type="text" name="p_nama[]" class="form-control form-control-sm" placeholder="Contoh: BRIAN P" required></td>
        <td><input type="text" name="p_pos[]" class="form-control form-control-sm" value="DALAM" required></td>
        <td><input type="time" name="p_mulai[]" class="form-control form-control-sm"></td>
        <td><input type="time" name="p_selesai[]" class="form-control form-control-sm"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`;
    $('#tablePersonel tbody').append(row);
    autoSave();
}

function addRowUraian() {
    let row = `<tr>
        <td><input type="time" name="u_masuk[]" class="form-control form-control-sm"></td>
        <td><input type="time" name="u_keluar[]" class="form-control form-control-sm"></td>
        <td><textarea name="u_uraian[]" class="form-control form-control-sm" rows="1" placeholder="Rincian tugas..." required></textarea></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`;
    $('#tableUraian tbody').append(row);
    autoSave();
}

function removeRow(btn) {
    $(btn).closest('tr').remove();
    autoSave();
}

$('#btnSubmitPosDalam').on('click', function() {
    // Validasi Dasar HTML5 (cek required)
    if (!$('#formPosDalam')[0].checkValidity()) {
        $('#formPosDalam')[0].reportValidity();
        return;
    }

    // Ambil nilai dari input Passphrase
    let ps = $('#inputPassphrase').val();
    if(!ps) {
        Swal.fire('Data Belum Lengkap', 'Passphrase wajib diisi untuk otorisasi laporan!', 'warning');
        return;
    }

    // Konfirmasi Kirim (menggunakan nilai dari input box)
    Swal.fire({
        title: 'Konfirmasi Pengiriman',
        text: 'Apakah Anda yakin ingin mengesahkan dan mengirim laporan ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1a237e',
        confirmButtonText: 'Ya, Kirim Laporan'
    }).then((result) => {
        if (result.isConfirmed) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: ps}).appendTo('#formPosDalam');
            $('<input>').attr({type: 'hidden', name: 'simpan_pos_dalam', value: '1'}).appendTo('#formPosDalam');
            $('#formPosDalam').submit();
        }
    });
});
</script>

</body>
</html>