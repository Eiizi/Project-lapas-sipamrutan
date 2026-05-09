<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS PENGHUNI
// =====================================================================
$kunci_global = 'PENGHUNI_GLOBAL';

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

if (!isset($_SESSION['id']) || !isset($_SESSION['nama'])) {
    header("Location: login");
    exit();
}

$user_id    = $_SESSION['id'];
$nama_user  = $_SESSION['nama'];

// Data Struktur Blok Normal
$struktur_rutan = [
    'ANGGREK' => ['I', 'II', 'III', 'IV', 'V'],
    'BOUGENVILE' => ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'],
    'CEMPAKA' => ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'],
    'DAHLIA' => ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'],
    'EDELWEIS' => ['I', 'II', 'III', 'SEL']
];

// ==========================================================
// FITUR AMBIL ALIH PAKSA
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    
   echo "<script>window.location.href='penghuni';</script>";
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_penghuni'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $_SESSION['id']);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            // 1. Simpan Header
            $sql_h = "INSERT INTO penghuni_laporan (hari, tanggal, waktu_periksa, petugas_1, petugas_2, total_dalam, total_luar, total_napi, total_tahanan, total_semua, keterangan_situasi) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_h = $conn->prepare($sql_h);
            $stmt_h->bind_param("sssssiiiiis", 
                $_POST['hari'], $_POST['tanggal'], $_POST['waktu'], $nama_user, $_POST['petugas_2'],
                $_POST['final_dalam'], $_POST['final_luar'], $_POST['final_napi'], $_POST['final_tahanan'], $_POST['final_total'], $_POST['keterangan']
            );
            $stmt_h->execute();
            $laporan_id = $conn->insert_id;

            // 2. Simpan Detail Per Kamar
            $stmt_d = $conn->prepare("INSERT INTO penghuni_detail (laporan_id, blok, kamar, jumlah_dalam, jumlah_luar) VALUES (?, ?, ?, ?, ?)");
            
            // Simpan Blok Standar
            foreach($struktur_rutan as $b => $kamars) {
                if(isset($_POST['kamar_data'][$b])) {
                    foreach($_POST['kamar_data'][$b] as $k => $data) {
                        $dalam = (int)$data['dalam']; $luar = (int)$data['luar'];
                        $stmt_d->bind_param("issii", $laporan_id, $b, $k, $dalam, $luar);
                        $stmt_d->execute();
                    }
                }
            }

            // Simpan MAPENALING
            if(isset($_POST['mapenaling_dalam'])) {
                $b = 'MAPENALING';
                foreach($_POST['mapenaling_dalam'] as $idx => $val) {
                    $dalam = (int)$val; $luar = (int)$_POST['mapenaling_luar'][$idx];
                    $k = $_POST['mapenaling_nama'][$idx] ?? '';
                    $stmt_d->bind_param("issii", $laporan_id, $b, $k, $dalam, $luar);
                    $stmt_d->execute();
                }
            }

            // Simpan CELL STRIP
            if(isset($_POST['cellstrip_dalam'])) {
                $b = 'CELL STRIP';
                foreach($_POST['cellstrip_dalam'] as $idx => $val) {
                    $dalam = (int)$val; $luar = (int)$_POST['cellstrip_luar'][$idx];
                    $k = $_POST['cellstrip_nama'][$idx] ?? '';
                    $stmt_d->bind_param("issii", $laporan_id, $b, $k, $dalam, $luar);
                    $stmt_d->execute();
                }
            }

            // Simpan Dapur
            if(isset($_POST['dapur_dalam'])) {
                $b = 'DAPUR';
                foreach($_POST['dapur_dalam'] as $idx => $val) {
                    $dalam = (int)$val; $luar = (int)$_POST['dapur_luar'][$idx];
                    $k = $_POST['dapur_nama'][$idx] ?? '';
                    $stmt_d->bind_param("issii", $laporan_id, $b, $k, $dalam, $luar);
                    $stmt_d->execute();
                }
            }

            // Simpan Klinik
            if(isset($_POST['klinik_dalam'])) {
                $b = 'KLINIK';
                foreach($_POST['klinik_dalam'] as $idx => $val) {
                    $dalam = (int)$val; $luar = 0; 
                    $k = $_POST['klinik_nama'][$idx] ?? '';
                    $stmt_d->bind_param("issii", $laporan_id, $b, $k, $dalam, $luar);
                    $stmt_d->execute();
                }
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Penghuni Berhasil Disimpan!'); window.location.href='index';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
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
    <title>Laporan Penghuni - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7fa; font-family: 'Inter', sans-serif; }
        .navbar-custom { background: #1a237e; border-bottom: 5px solid #3949ab; color: white; }
        .card-blok { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .header-blok { background: #e8eaf6; color: #1a237e; font-weight: bold; padding: 10px 15px; border-radius: 15px 15px 0 0; border-bottom: 2px solid #3949ab; }
        .input-num { text-align: center; font-weight: bold; }
        .sticky-summary { position: sticky; bottom: 20px; z-index: 100; }
        .summary-card { background: #1a237e; color: white; border-radius: 20px; padding: 20px; box-shadow: 0 -10px 30px rgba(0,0,0,0.2); }
        input:disabled, button:disabled { background-color: #e9ecef !important; cursor: not-allowed; }
    </style>
</head>
<body>

<nav class="navbar-custom py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-light btn-sm fw-bold me-3 shadow-sm" style="border-radius: 8px;"><i class="bi bi-arrow-left"></i> Kembali</a>
            <span class="fw-bold d-none d-md-inline"><i class="bi bi-people-fill me-2"></i> DAFTAR JUMLAH PENGHUNI</span>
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

    <form id="formPenghuni" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        <div class="card card-blok p-4 mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="small fw-bold">HARI</label>
                    <select name="hari" class="form-select">
                        <?php 
                        $days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
                        foreach($days as $h) {
                            $sel = val('hari', date('l'), $draft_json) == $h ? 'selected' : '';
                            echo "<option value='$h' $sel>$h</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="small fw-bold">TANGGAL</label><input type="date" name="tanggal" class="form-control" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>"></div>
                <div class="col-md-3"><label class="small fw-bold">WAKTU (WIT)</label><input type="text" name="waktu" class="form-control" placeholder="08:00 s/d 14:00 WIT" value="<?= val('waktu', '', $draft_json) ?>"></div>
                <div class="col-md-3"><label class="small fw-bold">REKAN PEMERIKSA</label><input type="text" name="petugas_2" class="form-control" placeholder="Nama Petugas 2 (Opsional)" value="<?= val('petugas_2', '', $draft_json) ?>"></div>
            </div>
        </div>

        <div class="row">
            <?php foreach($struktur_rutan as $blok => $kamars): ?>
            <div class="col-md-6">
                <div class="card card-blok">
                    <div class="header-blok d-flex justify-content-between">
                        <span>BLOK <?= $blok ?></span>
                        <span class="badge bg-primary total-blok-badge" id="total-<?= $blok ?>">0</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light text-center small">
                                <tr><th width="20%">KAMAR</th><th width="40%">DI DALAM</th><th width="40%">DI LUAR</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($kamars as $k): 
                                    $vDalam = isset($draft_json['kamar_data'][$blok][$k]['dalam']) ? $draft_json['kamar_data'][$blok][$k]['dalam'] : 0;
                                    $vLuar = isset($draft_json['kamar_data'][$blok][$k]['luar']) ? $draft_json['kamar_data'][$blok][$k]['luar'] : 0;
                                ?>
                                <tr>
                                    <td class="text-center fw-bold align-middle"><?= $k ?></td>
                                    <td><input type="number" name="kamar_data[<?= $blok ?>][<?= $k ?>][dalam]" class="form-control form-control-sm input-num calc" value="<?= $vDalam ?>" min="0"></td>
                                    <td><input type="number" name="kamar_data[<?= $blok ?>][<?= $k ?>][luar]" class="form-control form-control-sm input-num calc" value="<?= $vLuar ?>" min="0"></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- MAPENALING -->
            <div class="col-md-6">
                <div class="card card-blok">
                    <div class="header-blok d-flex justify-content-between align-items-center">
                        <div>
                            <span>MAPENALING</span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2 bg-white fw-bold" onclick="addRowMapenaling()" <?= $is_locked ? 'disabled' : '' ?>>+ Baris</button>
                        </div>
                        <span class="badge bg-primary total-blok-badge" id="total-MAPENALING">0</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light text-center small">
                                <tr><th width="35%">SUB-RUANG</th><th width="32%">DI DALAM</th><th width="33%">DI LUAR</th></tr>
                            </thead>
                            <tbody id="body-mapenaling">
                                <?php 
                                $maps = [];
                                if(isset($draft_json['mapenaling_nama'])) {
                                    foreach($draft_json['mapenaling_nama'] as $i => $nm) {
                                        $maps[] = ['n' => $nm, 'd' => $draft_json['mapenaling_dalam'][$i]??0, 'l' => $draft_json['mapenaling_luar'][$i]??0];
                                    }
                                }
                                if(empty($maps)) $maps[] = ['n'=>'', 'd'=>0, 'l'=>0];
                                foreach($maps as $m): ?>
                                <tr>
                                    <td><input type="text" name="mapenaling_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Kamar" value="<?= htmlspecialchars($m['n']) ?>"></td>
                                    <td><input type="number" name="mapenaling_dalam[]" class="form-control form-control-sm input-num calc" value="<?= $m['d'] ?>" min="0"></td>
                                    <td class="d-flex gap-1">
                                        <input type="number" name="mapenaling_luar[]" class="form-control form-control-sm input-num calc" value="<?= $m['l'] ?>" min="0">
                                        <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- CELL STRIP -->
            <div class="col-md-6">
                <div class="card card-blok">
                    <div class="header-blok d-flex justify-content-between align-items-center">
                        <div>
                            <span>CELL STRIP</span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2 bg-white fw-bold" onclick="addRowCellStrip()" <?= $is_locked ? 'disabled' : '' ?>>+ Baris</button>
                        </div>
                        <span class="badge bg-primary total-blok-badge" id="total-CELLSTRIP">0</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light text-center small">
                                <tr><th width="35%">SUB-RUANG</th><th width="32%">DI DALAM</th><th width="33%">DI LUAR</th></tr>
                            </thead>
                            <tbody id="body-cellstrip">
                                <?php 
                                $cells = [];
                                if(isset($draft_json['cellstrip_nama'])) {
                                    foreach($draft_json['cellstrip_nama'] as $i => $nm) {
                                        $cells[] = ['n' => $nm, 'd' => $draft_json['cellstrip_dalam'][$i]??0, 'l' => $draft_json['cellstrip_luar'][$i]??0];
                                    }
                                }
                                if(empty($cells)) $cells[] = ['n'=>'', 'd'=>0, 'l'=>0];
                                foreach($cells as $c): ?>
                                <tr>
                                    <td><input type="text" name="cellstrip_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Sel" value="<?= htmlspecialchars($c['n']) ?>"></td>
                                    <td><input type="number" name="cellstrip_dalam[]" class="form-control form-control-sm input-num calc" value="<?= $c['d'] ?>" min="0"></td>
                                    <td class="d-flex gap-1">
                                        <input type="number" name="cellstrip_luar[]" class="form-control form-control-sm input-num calc" value="<?= $c['l'] ?>" min="0">
                                        <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- DAPUR -->
            <div class="col-md-6">
                <div class="card card-blok">
                    <div class="header-blok d-flex justify-content-between align-items-center">
                        <div>
                            <span>DAPUR</span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2 bg-white fw-bold" onclick="addRowDapur()" <?= $is_locked ? 'disabled' : '' ?>>+ Baris</button>
                        </div>
                        <span class="badge bg-primary total-blok-badge" id="total-DAPUR">0</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light text-center small">
                                <tr><th width="35%">SUB-RUANG</th><th width="32%">DI DALAM</th><th width="33%">DI LUAR</th></tr>
                            </thead>
                            <tbody id="body-dapur">
                                <?php 
                                $dapurs = [];
                                if(isset($draft_json['dapur_nama'])) {
                                    foreach($draft_json['dapur_nama'] as $i => $nm) {
                                        $dapurs[] = ['n' => $nm, 'd' => $draft_json['dapur_dalam'][$i]??0, 'l' => $draft_json['dapur_luar'][$i]??0];
                                    }
                                }
                                if(empty($dapurs)) $dapurs[] = ['n'=>'', 'd'=>0, 'l'=>0];
                                foreach($dapurs as $d): ?>
                                <tr>
                                    <td><input type="text" name="dapur_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Ruang" value="<?= htmlspecialchars($d['n']) ?>"></td>
                                    <td><input type="number" name="dapur_dalam[]" class="form-control form-control-sm input-num calc" value="<?= $d['d'] ?>" min="0"></td>
                                    <td class="d-flex gap-1">
                                        <input type="number" name="dapur_luar[]" class="form-control form-control-sm input-num calc" value="<?= $d['l'] ?>" min="0">
                                        <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- KLINIK -->
            <div class="col-md-6">
                <div class="card card-blok">
                    <div class="header-blok d-flex justify-content-between align-items-center">
                        <div>
                            <span>KLINIK</span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 ms-2 bg-white fw-bold" onclick="addRowKlinik()" <?= $is_locked ? 'disabled' : '' ?>>+ Baris</button>
                        </div>
                        <span class="badge bg-primary total-blok-badge" id="total-KLINIK">0</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <thead class="table-light text-center small">
                                <tr><th width="50%">SUB-RUANG</th><th width="50%">DI DALAM</th></tr>
                            </thead>
                            <tbody id="body-klinik">
                                <?php 
                                $kliniks = [];
                                if(isset($draft_json['klinik_nama'])) {
                                    foreach($draft_json['klinik_nama'] as $i => $nm) {
                                        $kliniks[] = ['n' => $nm, 'd' => $draft_json['klinik_dalam'][$i]??0];
                                    }
                                }
                                if(empty($kliniks)) $kliniks[] = ['n'=>'', 'd'=>0];
                                foreach($kliniks as $k): ?>
                                <tr>
                                    <td><input type="text" name="klinik_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Kamar" value="<?= htmlspecialchars($k['n']) ?>"></td>
                                    <td class="d-flex gap-1">
                                        <input type="number" name="klinik_dalam[]" class="form-control form-control-sm input-num calc" value="<?= $k['d'] ?>" min="0">
                                        <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <div class="card card-blok p-4">
            <h6 class="fw-bold border-bottom pb-2">KLASIFIKASI & KETERANGAN</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="small fw-bold">TOTAL NARAPIDANA</label><input type="number" name="final_napi" id="final_napi" class="form-control border-primary" value="<?= val('final_napi', '', $draft_json) ?>" required></div>
                <div class="col-md-3"><label class="small fw-bold">TOTAL TAHANAN</label><input type="number" name="final_tahanan" id="final_tahanan" class="form-control border-primary" value="<?= val('final_tahanan', '', $draft_json) ?>" required></div>
                <div class="col-md-6"><label class="small fw-bold">KETERANGAN KHUSUS (BEBAS/MUTASI/DLL)</label><textarea name="keterangan" class="form-control" rows="2"><?= val('keterangan', '', $draft_json) ?></textarea></div>
            </div>
        </div>

        <div class="sticky-summary mt-4">
            <div class="summary-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="row text-center">
                            <div class="col-4 border-end border-white border-opacity-25">
                                <small class="d-block opacity-75">TOTAL DI DALAM</small>
                                <h3 class="fw-bold mb-0" id="display-dalam">0</h3>
                                <input type="hidden" name="final_dalam" id="hidden-dalam" value="<?= val('final_dalam', '0', $draft_json) ?>">
                            </div>
                            <div class="col-4 border-end border-white border-opacity-25">
                                <small class="d-block opacity-75">TOTAL DI LUAR</small>
                                <h3 class="fw-bold mb-0" id="display-luar">0</h3>
                                <input type="hidden" name="final_luar" id="hidden-luar" value="<?= val('final_luar', '0', $draft_json) ?>">
                            </div>
                            <div class="col-4">
                                <small class="d-block opacity-75">TOTAL KESELURUHAN</small>
                                <h3 class="fw-bold mb-0 text-warning" id="display-total">0</h3>
                                <input type="hidden" name="final_total" id="hidden-total" value="<?= val('final_total', '0', $draft_json) ?>">
                            </div>
                        </div>
                    </div>
                    <?php if (!$is_locked): ?>
                    <div class="col-md-4 text-end border-start border-white border-opacity-25">
                        <button type="button" id="btnSahkan" class="btn btn-warning btn-lg fw-bold rounded-pill px-5 shadow">SAHKAN LAPORAN <i class="bi bi-shield-lock"></i></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        </fieldset>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// =========================================================================
// PENYEDOT DATA MANUAL: Menggunakan .serialize() agar array bertingkat aman!
// =========================================================================
function autoSave() {
    <?php if ($is_locked) echo "return;"; ?>
    
    // Serialize() adalah cara paling aman untuk menyedot input name="array[X][Y]"
    let draftData = $('#formPenghuni').serialize() + '&is_ajax_draft_sekarang=1';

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

// Trigger AutoSave saat ada yang mengetik
$(document).on('change keyup', '#formPenghuni input, #formPenghuni select, #formPenghuni textarea', function() {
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

function addRowMapenaling() {
    $('#body-mapenaling').append(`
        <tr>
            <td><input type="text" name="mapenaling_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Kamar"></td>
            <td><input type="number" name="mapenaling_dalam[]" class="form-control form-control-sm input-num calc" value="0" min="0"></td>
            <td class="d-flex gap-1">
                <input type="number" name="mapenaling_luar[]" class="form-control form-control-sm input-num calc" value="0" min="0">
                <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal(); autoSave();"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `);
    autoSave();
}

function addRowCellStrip() {
    $('#body-cellstrip').append(`
        <tr>
            <td><input type="text" name="cellstrip_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Sel"></td>
            <td><input type="number" name="cellstrip_dalam[]" class="form-control form-control-sm input-num calc" value="0" min="0"></td>
            <td class="d-flex gap-1">
                <input type="number" name="cellstrip_luar[]" class="form-control form-control-sm input-num calc" value="0" min="0">
                <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal(); autoSave();"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `);
    autoSave();
}

function addRowDapur() {
    $('#body-dapur').append(`
        <tr>
            <td><input type="text" name="dapur_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Ruang"></td>
            <td><input type="number" name="dapur_dalam[]" class="form-control form-control-sm input-num calc" value="0" min="0"></td>
            <td class="d-flex gap-1">
                <input type="number" name="dapur_luar[]" class="form-control form-control-sm input-num calc" value="0" min="0">
                <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal(); autoSave();"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `);
    autoSave();
}

function addRowKlinik() {
    $('#body-klinik').append(`
        <tr>
            <td><input type="text" name="klinik_nama[]" class="form-control form-control-sm text-center" placeholder="Nama Kamar"></td>
            <td class="d-flex gap-1">
                <input type="number" name="klinik_dalam[]" class="form-control form-control-sm input-num calc" value="0" min="0">
                <button type="button" class="btn btn-sm text-danger px-1" onclick="$(this).closest('tr').remove(); hitungTotal(); autoSave();"><i class="bi bi-trash"></i></button>
            </td>
        </tr>
    `);
    autoSave();
}

function hitungTotal() {
    let totalDalam = 0; let totalLuar = 0;
    
    // Hitung Blok Standar
    <?php foreach($struktur_rutan as $blok => $kamars): ?>
        let blokDalam_<?= $blok ?> = 0; let blokLuar_<?= $blok ?> = 0;
        $('input[name^="kamar_data[<?= $blok ?>]"]').each(function() {
            let val = parseInt($(this).val()) || 0;
            if($(this).attr('name').includes('[dalam]')) blokDalam_<?= $blok ?> += val;
            else blokLuar_<?= $blok ?> += val;
        });
        $('#total-<?= $blok ?>').text(blokDalam_<?= $blok ?> + blokLuar_<?= $blok ?>);
        totalDalam += blokDalam_<?= $blok ?>; totalLuar += blokLuar_<?= $blok ?>;
    <?php endforeach; ?>

    // Hitung Mapenaling
    let dMap = 0; let lMap = 0;
    $('input[name="mapenaling_dalam[]"]').each(function() { dMap += parseInt($(this).val())||0; });
    $('input[name="mapenaling_luar[]"]').each(function() { lMap += parseInt($(this).val())||0; });
    $('#total-MAPENALING').text(dMap + lMap);
    totalDalam += dMap; totalLuar += lMap;

    // Hitung Cell Strip
    let dCell = 0; let lCell = 0;
    $('input[name="cellstrip_dalam[]"]').each(function() { dCell += parseInt($(this).val())||0; });
    $('input[name="cellstrip_luar[]"]').each(function() { lCell += parseInt($(this).val())||0; });
    $('#total-CELLSTRIP').text(dCell + lCell);
    totalDalam += dCell; totalLuar += lCell;

    // Hitung Dapur
    let dDap = 0; let lDap = 0;
    $('input[name="dapur_dalam[]"]').each(function() { dDap += parseInt($(this).val())||0; });
    $('input[name="dapur_luar[]"]').each(function() { lDap += parseInt($(this).val())||0; });
    $('#total-DAPUR').text(dDap + lDap);
    totalDalam += dDap; totalLuar += lDap;

    // Hitung Klinik
    let dKli = 0;
    $('input[name="klinik_dalam[]"]').each(function() { dKli += parseInt($(this).val())||0; });
    $('#total-KLINIK').text(dKli);
    totalDalam += dKli;

    $('#display-dalam').text(totalDalam); $('#display-luar').text(totalLuar); $('#display-total').text(totalDalam + totalLuar);
    $('#hidden-dalam').val(totalDalam); $('#hidden-luar').val(totalLuar); $('#hidden-total').val(totalDalam + totalLuar);
}

$(document).on('input', '.calc', function() { hitungTotal(); });

// PENTING: Panggil hitungTotal() saat pertama kali dimuat agar draft menjumlah ulang angkanya
$(document).ready(function() {
    hitungTotal();
});

$('#btnSahkan').on('click', function() {
    let isValid = true;
    if($('#final_napi').val() == '' || $('#final_tahanan').val() == '') { isValid = false; Swal.fire('Data Belum Lengkap', 'Klasifikasi Napi & Tahanan wajib diisi!', 'warning'); return; }

    Swal.fire({
        title: 'Konfirmasi Penghuni', text: 'Masukkan Password Akun Anda untuk finalisasi:', input: 'password', showCancelButton: true, confirmButtonColor: '#1a237e', confirmButtonText: 'Sahkan Sekarang'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#formPenghuni');
            $('<input>').attr({type: 'hidden', name: 'simpan_penghuni', value: '1'}).appendTo('#formPenghuni');
            $('#formPenghuni').submit();
        }
    });
});
</script>
</body>
</html>