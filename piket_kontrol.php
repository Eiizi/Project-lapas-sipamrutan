<?php
error_reporting(0);
session_start();
require_once 'config/koneksi.php';

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS PIKET KONTROL
// =====================================================================
$kunci_global = 'PIKET_KONTROL_GLOBAL';

// =====================================================================
// 🚀 BLOK API DRAFT LINTAS REGU
// =====================================================================
if (isset($_POST['is_ajax_draft_sekarang'])) {
    header('Content-Type: application/json');
    $user_id = $_SESSION['id'] ?? 0;
    $nama_user = $_SESSION['nama'] ?? '';
    
    if ($user_id != 0) {
        unset($_POST['is_ajax_draft_sekarang']);
        unset($_POST['regu_sync']);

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

// ==========================================================
// FITUR AMBIL ALIH PAKSA
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    echo "<script>window.location.href='piket_kontrol';</script>"; 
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

function val($field, $default = '', $draft_json, $data_revisi = null) {
    if (isset($draft_json[$field]) && $draft_json[$field] !== '') return htmlspecialchars($draft_json[$field]);
    return $default;
}

// PROSES SIMPAN DATA KE DATABASE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_piket'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $user_id);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            $hari    = $_POST['hari'];
            $tgl     = $_POST['tanggal'];
            $jam_m   = $_POST['jam_mulai'];
            $jam_a   = $_POST['jam_akhir'];
            
            $dalam_napi    = (int)($_POST['dalam_napi'] ?? 0);
            $dalam_tahanan = (int)($_POST['dalam_tahanan'] ?? 0);
            $dalam_titipan = (int)($_POST['dalam_titipan'] ?? 0);
            $luar_napi     = (int)($_POST['luar_napi'] ?? 0);
            $luar_tahanan  = (int)($_POST['luar_tahanan'] ?? 0);
            $luar_titipan  = (int)($_POST['luar_titipan'] ?? 0);
            
            $inst_pimpinan = $_POST['instruksi_pimpinan'] ?? '';
            $inst_lainnya  = $_POST['instruksi_lainnya'] ?? '';

            $sql_main = "INSERT INTO piket_kontrol (
                            hari, tanggal, jam_mulai, jam_akhir, 
                            dalam_napi, dalam_tahanan, dalam_titipan,
                            luar_napi, luar_tahanan, luar_titipan,
                            instruksi_pimpinan, instruksi_lainnya, petugas_entry,
                            status_kpr, status_karutan, status_sah
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum', 'Belum', 'Belum')";
            
            $stmt_main = $conn->prepare($sql_main);
            $stmt_main->bind_param("ssssiiiiiisss", 
                $hari, $tgl, $jam_m, $jam_a, 
                $dalam_napi, $dalam_tahanan, $dalam_titipan,
                $luar_napi, $luar_tahanan, $luar_titipan,
                $inst_pimpinan, $inst_lainnya, $nama_user
            );
            $stmt_main->execute();
            $piket_id = $conn->insert_id;

            if (isset($_POST['personel_nama'])) {
                $stmt_pers = $conn->prepare("INSERT INTO piket_kontrol_personel (piket_id, nama, nip, pangkat_golongan, keterangan) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['personel_nama'] as $k => $pn) {
                    $nip = $_POST['personel_nip'][$k];
                    $pkt = $_POST['personel_pangkat'][$k];
                    $ket = $_POST['personel_ket'][$k];
                    $stmt_pers->bind_param("issss", $piket_id, $pn, $nip, $pkt, $ket);
                    $stmt_pers->execute();
                }
            }

            if (isset($_POST['uraian_kegiatan'])) {
                $stmt_keg = $conn->prepare("INSERT INTO piket_kontrol_uraian (piket_id, jam_masuk, jam_keluar, uraian) VALUES (?, ?, ?, ?)");
                foreach ($_POST['uraian_kegiatan'] as $key => $uraian) {
                    if (!empty($uraian)) {
                        $jm = $_POST['jam_masuk_kegiatan'][$key];
                        $jk = $_POST['jam_keluar_kegiatan'][$key];
                        $stmt_keg->bind_param("isss", $piket_id, $jm, $jk, $uraian);
                        $stmt_keg->execute();
                    }
                }
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Piket Kontrol Berhasil Disahkan!'); window.location.href='index';</script>";
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('GAGAL SIMPAN DATABASE! Error: " . addslashes($e->getMessage()) . "');</script>";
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piket Kontrol Pejabat - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --core-blue: #1a237e; --core-gold: #c6a700; --bg-body: #f4f7fa; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar-p2u { background: var(--core-blue); border-bottom: 5px solid var(--core-gold); color: white; }
        
        .nav-wizard .nav-item { flex: 1; }
        .nav-wizard .nav-link {
            background: white; border: 2px solid #e9ecef; border-radius: 15px;
            color: #6c757d; padding: 15px 10px; text-align: center;
            transition: all 0.3s ease; height: 100%; display: flex;
            flex-direction: column; align-items: center; justify-content: center;
        }
        .nav-wizard .nav-link .icon-box { font-size: 2rem; margin-bottom: 5px; }
        .nav-wizard .nav-link.active {
            background: #d32f2f; border-color: #d32f2f; color: white;
            box-shadow: 0 10px 20px rgba(211, 47, 47, 0.2); transform: translateY(-5px);
        }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<nav class="navbar-p2u py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-light btn-sm text-dark fw-bold me-3 shadow-sm" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <span class="fw-bold d-none d-md-inline"><i class="bi bi-building-fill-lock me-2"></i> LAPORAN PIKET KONTROL</span>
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

    <form id="formPiketKontrol" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>

        <ul class="nav nav-pills nav-wizard gap-2 mb-4" id="piketTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active w-100" data-bs-toggle="pill" data-bs-target="#step1" type="button"><span class="icon-box"><i class="bi bi-person-badge"></i></span><span class="fw-bold text-uppercase" style="font-size: 0.75rem;">1. Data Pejabat</span></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#step2" type="button"><span class="icon-box"><i class="bi bi-people-fill"></i></span><span class="fw-bold text-uppercase" style="font-size: 0.75rem;">2. Isi Penghuni</span></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#step3" type="button"><span class="icon-box"><i class="bi bi-card-checklist"></i></span><span class="fw-bold text-uppercase" style="font-size: 0.75rem;">3. Uraian & Instruksi</span></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#step4" type="button"><span class="icon-box"><i class="bi bi-shield-check"></i></span><span class="fw-bold text-uppercase" style="font-size: 0.75rem;">4. Finalisasi</span></button>
            </li>
        </ul>

        <div class="tab-content">
            
            <div class="tab-pane fade show active" id="step1" role="tabpanel">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-danger"><i class="bi bi-clock-history me-2"></i>Waktu Pelaksanaan Piket Kontrol</h5>
                    <div class="row g-3 mb-5">
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">HARI</label>
                            <select name="hari" class="form-select bg-light">
                                <?php 
                                $days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
                                foreach($days as $h) {
                                    $sel = val('hari', date('l'), $draft_json, null) == $h ? 'selected' : '';
                                    echo "<option value='$h' $sel>$h</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">TANGGAL</label>
                            <input type="date" name="tanggal" class="form-control bg-light" value="<?= val('tanggal', date('Y-m-d'), $draft_json, null) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">JAM MULAI S/D</label>
                            <input type="time" name="jam_mulai" class="form-control bg-light" value="<?= val('jam_mulai', '20:00', $draft_json, null) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">JAM SELESAI WIT</label>
                            <input type="time" name="jam_akhir" class="form-control bg-light" value="<?= val('jam_akhir', '00:00', $draft_json, null) ?>">
                        </div>
                    </div>

                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-danger d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-badge me-2"></i>Daftar Petugas Inspeksi</span>
                        <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" onclick="addPejabat()" <?= $is_locked ? 'disabled' : '' ?>>
                            <i class="bi bi-plus-lg"></i> Tambah Pejabat
                        </button>
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Pejabat</th>
                                    <th>NIP</th>
                                    <th>Pangkat/Golongan</th>
                                    <th>Keterangan</th>
                                    <th width="50">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="bodyPejabat">
                                <?php 
                                $pejabats = [];
                                if(isset($draft_json['personel_nama'])) {
                                    foreach($draft_json['personel_nama'] as $k => $pn) {
                                        $pejabats[] = [
                                            'nama' => $pn,
                                            'nip' => $draft_json['personel_nip'][$k] ?? '',
                                            'pangkat' => $draft_json['personel_pangkat'][$k] ?? '',
                                            'ket' => $draft_json['personel_ket'][$k] ?? 'Hadir'
                                        ];
                                    }
                                }
                                if(empty($pejabats)) $pejabats[] = ['nama'=>'', 'nip'=>'', 'pangkat'=>'', 'ket'=>'Hadir'];
                                
                                foreach($pejabats as $pj): ?>
                                <tr>
                                    <td><input type="text" name="personel_nama[]" class="form-control" placeholder="M. Rifky..." value="<?= htmlspecialchars($pj['nama']) ?>" required></td>
                                    <td><input type="text" name="personel_nip[]" class="form-control text-center" placeholder="1986050..." value="<?= htmlspecialchars($pj['nip']) ?>"></td>
                                    <td><input type="text" name="personel_pangkat[]" class="form-control text-center" placeholder="II/a..." value="<?= htmlspecialchars($pj['pangkat']) ?>"></td>
                                    <td><input type="text" name="personel_ket[]" class="form-control text-center" value="<?= htmlspecialchars($pj['ket']) ?>"></td>
                                    <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash-fill"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-4">
                        <button type="button" class="btn btn-dark rounded-pill px-4" onclick="nextTab('#step2')">Lanjut Tahap 2 <i class="bi bi-arrow-right ms-1"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step2" role="tabpanel">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-danger"><i class="bi bi-people-fill me-2"></i>Rincian Isi Penghuni</h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="p-4 border border-secondary border-opacity-25 rounded-4 bg-light h-100">
                                <h6 class="fw-bold mb-3 text-center"><i class="bi bi-building me-2"></i>Di Dalam Rutan</h6>
                                <div class="row g-3">
                                    <div class="col-12"><label class="small fw-bold">Narapidana</label><input type="number" name="dalam_napi" class="form-control" value="<?= val('dalam_napi', '', $draft_json) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Tahanan</label><input type="number" name="dalam_tahanan" class="form-control" value="<?= val('dalam_tahanan', '', $draft_json) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Titipan (Anak/Dll)</label><input type="number" name="dalam_titipan" class="form-control" value="<?= val('dalam_titipan', '', $draft_json) ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-4 border border-secondary border-opacity-25 rounded-4 bg-light h-100">
                                <h6 class="fw-bold mb-3 text-center"><i class="bi bi-truck me-2"></i>Di Luar Rutan</h6>
                                <div class="row g-3">
                                    <div class="col-12"><label class="small fw-bold">Narapidana</label><input type="number" name="luar_napi" class="form-control" value="<?= val('luar_napi', '', $draft_json) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Tahanan</label><input type="number" name="luar_tahanan" class="form-control" value="<?= val('luar_tahanan', '', $draft_json) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Titipan</label><input type="number" name="luar_titipan" class="form-control" value="<?= val('luar_titipan', '', $draft_json) ?>"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="nextTab('#step1')"><i class="bi bi-arrow-left me-1"></i> Kembali</button>
                        <button type="button" class="btn btn-dark rounded-pill px-4" onclick="nextTab('#step3')">Lanjut Tahap 3 <i class="bi bi-arrow-right ms-1"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step3" role="tabpanel">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-card-checklist me-2"></i>Uraian Kegiatan Kontrol</h5>
                        <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" onclick="addUraian()" <?= $is_locked ? 'disabled' : '' ?>>
                            <i class="bi bi-plus-lg"></i> Tambah Baris
                        </button>
                    </div>
                    
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2">JAM</th>
                                    <th rowspan="2" class="align-middle text-start ps-3">U R A I A N</th>
                                    <th rowspan="2" width="60" class="align-middle">Hapus</th>
                                </tr>
                                <tr>
                                    <th width="100">MSK</th>
                                    <th width="100">KLR</th>
                                </tr>
                            </thead>
                            <tbody id="bodyUraian">
                                <?php 
                                $uraians = [];
                                if(isset($draft_json['uraian_kegiatan'])) {
                                    foreach($draft_json['uraian_kegiatan'] as $k => $ur) {
                                        $uraians[] = [
                                            'masuk' => $draft_json['jam_masuk_kegiatan'][$k] ?? '',
                                            'keluar' => $draft_json['jam_keluar_kegiatan'][$k] ?? '',
                                            'uraian' => $ur
                                        ];
                                    }
                                }
                                if(empty($uraians)) $uraians[] = ['masuk'=>'20:00', 'keluar'=>'', 'uraian'=>'Piket hadir di kantor, untuk melaksanakan tugas.'];
                                
                                foreach($uraians as $ur): ?>
                                <tr>
                                    <td><input type="time" name="jam_masuk_kegiatan[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($ur['masuk']) ?>"></td>
                                    <td><input type="time" name="jam_keluar_kegiatan[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($ur['keluar']) ?>"></td>
                                    <td><input type="text" name="uraian_kegiatan[]" class="form-control form-control-sm" placeholder="Piket hadir di kantor..." value="<?= htmlspecialchars($ur['uraian']) ?>"></td>
                                    <td><button type="button" class="btn btn-light text-danger btn-sm rounded-circle" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash-fill"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold text-dark mt-2 border-bottom pb-2">Catatan Tambahan</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="small fw-bold">Instruksi Pimpinan:</label>
                            <textarea name="instruksi_pimpinan" class="form-control bg-light" rows="3" placeholder="Kosongkan jika tidak ada..."><?= val('instruksi_pimpinan', '', $draft_json) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">Instruksi Lainnya:</label>
                            <textarea name="instruksi_lainnya" class="form-control bg-light" rows="3" placeholder="Kosongkan jika tidak ada..."><?= val('instruksi_lainnya', '', $draft_json) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="nextTab('#step2')"><i class="bi bi-arrow-left me-1"></i> Kembali Cek Uraian</button>
                        <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="nextTab('#step4')">Ke Tahap Akhir <i class="bi bi-check-circle-fill ms-1"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step4" role="tabpanel">
                <div class="card card-custom p-5 text-center">
                    <i class="bi bi-shield-lock-fill text-danger" style="font-size: 5rem;"></i>
                    <h3 class="fw-bold mt-3 text-dark">Otorisasi Petugas Inspeksi</h3>
                    <p class="text-muted mb-5">Sebagai Petugas Inspeksi, silakan masukkan Passphrase Anda sebagai pengganti tanda tangan elektronik (Paraf). Dokumen akan diteruskan ke Ka. KPR dan Karutan.</p>
                    
                    <?php if (!$is_locked): ?>
                    <div class="row justify-content-center">
                        <div class="col-md-6">
                            <div class="p-4 border border-danger border-2 border-opacity-50 rounded-4 bg-danger bg-opacity-10">
                                <h6 class="fw-bold mb-3"><i class="bi bi-pen-fill me-2"></i>Tanda Tangan Digital</h6>
                                <div class="input-group input-group-lg shadow-sm">
                                    <input type="password" name="passphrase" class="form-control border-danger fs-6" placeholder="Masukkan Passphrase Anda..." required>
                                    <button type="button" id="btnSahkan" class="btn btn-danger fw-bold px-4 fs-6">SAHKAN LAPORAN</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-5 text-start">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="nextTab('#step3')"><i class="bi bi-arrow-left me-1"></i> Kembali Cek Uraian</button>
                    </div>
                </div>
            </div>

        </div>
        </fieldset>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// =========================================================================
// PENYEDOT DATA MANUAL
// =========================================================================
function getFormDataAgresif() {
    var data = {};
    $('#formPiketKontrol').find('input, select, textarea').not('[type="hidden"]').each(function() {
        var name = $(this).attr('name');
        if (!name) return; 
        if ($(this).attr('type') === 'radio' && !$(this).is(':checked')) return; 
        
        if (name.endsWith('[]')) {
            if (!data[name]) data[name] = [];
            data[name].push($(this).val());
        } else {
            data[name] = $(this).val();
        }
    });

    $('#formPiketKontrol').find('input[type="hidden"]').each(function() {
        var name = $(this).attr('name');
        if (!name) return; 
        if (name.endsWith('[]')) {
            if (!data[name]) data[name] = [];
            data[name].push($(this).val());
        } else {
            data[name] = $(this).val();
        }
    });

    data['is_ajax_draft_sekarang'] = '1';
    return data;
}

function autoSave() {
    <?php if ($is_locked) echo "return;"; ?>
    let draftData = getFormDataAgresif();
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

$(document).on('change keyup', '#formPiketKontrol input, #formPiketKontrol select, #formPiketKontrol textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Formulir Lintas Regu?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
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
        confirmButtonColor: '#f59e0b',
        confirmButtonText: 'Ya, Serahkan'
    }).then((res) => {
        if (res.isConfirmed) {
            autoSave();
            window.location.href = 'menu_mutasi'; 
        }
    });
}

function nextTab(tabId) {
    var triggerEl = document.querySelector('button[data-bs-target="' + tabId + '"]');
    bootstrap.Tab.getOrCreateInstance(triggerEl).show();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function addPejabat() {
    let row = `<tr>
        <td><input type="text" name="personel_nama[]" class="form-control" placeholder="Nama..." required></td>
        <td><input type="text" name="personel_nip[]" class="form-control text-center" placeholder="NIP..."></td>
        <td><input type="text" name="personel_pangkat[]" class="form-control text-center" placeholder="Golongan..."></td>
        <td><input type="text" name="personel_ket[]" class="form-control text-center" value="Hadir"></td>
        <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();"><i class="bi bi-trash-fill"></i></button></td>
    </tr>`;
    $('#bodyPejabat').append(row);
    autoSave();
}

function addUraian() {
    let row = `<tr>
        <td><input type="time" name="jam_masuk_kegiatan[]" class="form-control form-control-sm text-center"></td>
        <td><input type="time" name="jam_keluar_kegiatan[]" class="form-control form-control-sm text-center"></td>
        <td><input type="text" name="uraian_kegiatan[]" class="form-control form-control-sm" placeholder="Uraikan hasil kontrol..."></td>
        <td><button type="button" class="btn btn-light text-danger btn-sm rounded-circle" onclick="$(this).closest('tr').remove(); autoSave();"><i class="bi bi-trash-fill"></i></button></td>
    </tr>`;
    $('#bodyUraian').append(row);
    autoSave();
}

$('#btnSahkan').on('click', function() {
    let isValid = true;
    $('#formPiketKontrol').find('input[type="text"], input[type="number"], input[type="time"], textarea').not('[readonly]').each(function() {
        let namaAtribut = $(this).attr('name');
        let bolehKosong = ['personel_nip[]', 'personel_pangkat[]', 'instruksi_pimpinan', 'instruksi_lainnya', 'jam_keluar_kegiatan[]']; 

        if (namaAtribut && !bolehKosong.includes(namaAtribut)) {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('is-invalid border-danger border-2');
            } else {
                $(this).removeClass('is-invalid border-danger border-2');
            }
        }
    });

    let ps = $('input[name="passphrase"]').val();
    if(!ps) {
        isValid = false;
        $('input[name="passphrase"]').addClass('is-invalid border-danger border-2');
    } else {
        $('input[name="passphrase"]').removeClass('is-invalid border-danger border-2');
    }

    if (!isValid) {
        Swal.fire({ icon: 'warning', title: 'Tunggu Dulu!', text: 'Masih ada kolom wajib yang kosong (berwarna merah).', confirmButtonColor: '#d32f2f' });
        return false;
    }

    Swal.fire({
        title: 'Konfirmasi Pengiriman', icon: 'warning', input: 'password', inputLabel: 'Masukkan Password Login Anda', showCancelButton: true, confirmButtonColor: '#d32f2f', confirmButtonText: 'Kirim Laporan'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#formPiketKontrol');
            $('<input>').attr({type: 'hidden', name: 'simpan_piket', value: '1'}).appendTo('#formPiketKontrol');
            $('#formPiketKontrol').submit();
        }
    });
});
</script>
</body>
</html>