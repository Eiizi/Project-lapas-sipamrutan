<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL (SEMUA REGU BERBAGI DRAFT YANG SAMA)
// =====================================================================
$kunci_global = 'BUKU_MUTASI_GLOBAL';

// =====================================================================
// 🚀 BLOK API DRAFT
// =====================================================================
if (isset($_POST['is_ajax_draft_sekarang'])) {
    header('Content-Type: application/json');
    $user_id = $_SESSION['id'] ?? 0;
    $nama_user = $_SESSION['nama'] ?? '';
    
    if ($user_id != 0) {
        // Bersihkan data sebelum dibungkus
        unset($_POST['is_ajax_draft_sekarang']);
        unset($_POST['regu_sync']);

        $data_json = json_encode($_POST);

        // UPDATE data JSON langsung ke LACI GLOBAL
        $stmt_draft_save = $conn->prepare("INSERT INTO draft_mutasi (regu, last_user, data_json) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data_json = VALUES(data_json), last_user = VALUES(last_user)");
        if ($stmt_draft_save) {
            $stmt_draft_save->bind_param("sss", $kunci_global, $nama_user, $data_json);
            $stmt_draft_save->execute();
        }
    }
    echo json_encode(['status' => 'sukses']);
    exit; 
}
// =====================================================================

if (!isset($_SESSION['id']) || !isset($_SESSION['nama'])) {
    header("Location: login");
    exit();
}

$user_id    = $_SESSION['id'];
$nama_user  = $_SESSION['nama'];
$raw_regu   = $_SESSION['regu'] ?? '';
$user_regu  = ($raw_regu == '-' || empty($raw_regu)) ? '' : $raw_regu;

$id_edit = $_GET['id'] ?? null;
$mode_edit = false;
$data_revisi = null;

if ($id_edit && !empty($user_regu)) {
    $stmt_edit = $conn->prepare("SELECT * FROM buku_mutasi WHERE id = ? AND regu = ? AND catatan_tolak IS NOT NULL");
    $stmt_edit->bind_param("is", $id_edit, $user_regu);
    $stmt_edit->execute();
    $res_edit = $stmt_edit->get_result();
    if ($data_revisi = $res_edit->fetch_assoc()) { 
        $mode_edit = true; 
    }
}

// ==========================================================
// FITUR AMBIL ALIH PAKSA (MENGGUNAKAN KUNCI GLOBAL)
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    // Bersihkan URL dan Muat Ulang Halaman
    echo "<script>window.location.href='buku_mutasi';</script>";
    exit();
}
// ==========================================================

$is_locked = false;
$locked_by = "";
$draft_json = [];

// ==========================================================
// RADAR PENARIK DRAFT (MENARIK DARI LACI GLOBAL)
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


function val($field, $default = '', $draft_json, $data_revisi) {
    if (isset($draft_json[$field]) && $draft_json[$field] !== '') return htmlspecialchars($draft_json[$field]);
    if (isset($data_revisi[$field]) && $data_revisi[$field] !== '') return htmlspecialchars($data_revisi[$field]);
    return $default;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_mutasi'])) {
    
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
            
            $luar_napi     = (int)($_POST['luar_napi'] ?? 0);
            $luar_tahanan  = (int)($_POST['luar_tahanan'] ?? 0);
            $luar_titipan  = (int)($_POST['luar_titipan'] ?? 0);
            $dalam_napi    = (int)($_POST['dalam_napi'] ?? 0);
            $dalam_tahanan = (int)($_POST['dalam_tahanan'] ?? 0);
            $dalam_titipan = (int)($_POST['dalam_titipan'] ?? 0);
            
            $info_penting = $_POST['informasi_penting'] ?? '';
            $inst_pimpinan = $_POST['instruksi_pimpinan'] ?? '';
            $inst_lainnya = $_POST['instruksi_lainnya'] ?? '';

            $sql_main = "INSERT INTO buku_mutasi (
                            regu, hari, tanggal, jam_mulai, jam_akhir, petugas_nama,
                            luar_napi, luar_tahanan, luar_titipan,
                            dalam_napi, dalam_tahanan, dalam_titipan,
                            informasi_penting, instruksi_pimpinan, instruksi_lainnya,
                            status_koma, status_kpr, status_karutan, status_sah
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum', 'Belum', 'Belum', 'Belum')";
            
            $stmt_main = $conn->prepare($sql_main);
            $stmt_main->bind_param("ssssssiiiiiisss", 
                $user_regu, $hari, $tgl, $jam_m, $jam_a, $nama_user,
                $luar_napi, $luar_tahanan, $luar_titipan,
                $dalam_napi, $dalam_tahanan, $dalam_titipan,
                $info_penting, $inst_pimpinan, $inst_lainnya
            );
            $stmt_main->execute();
            $mutasi_id = $conn->insert_id;

            if (isset($_POST['status_barang'])) {
                $stmt_inv = $conn->prepare("INSERT INTO mutasi_inventaris (mutasi_id, barang_id, status, keterangan) VALUES (?, ?, ?, ?)");
                foreach ($_POST['status_barang'] as $barang_id => $status) {
                    $ket = $_POST['ket_barang'][$barang_id] ?? '';
                    $stmt_inv->bind_param("iiss", $mutasi_id, $barang_id, $status, $ket);
                    $stmt_inv->execute();
                }
            }

            if (isset($_POST['uraian_kegiatan'])) {
                $stmt_keg = $conn->prepare("INSERT INTO mutasi_kegiatan (mutasi_id, jam_mulai, jam_akhir, uraian_kegiatan) VALUES (?, ?, ?, ?)");
                foreach ($_POST['uraian_kegiatan'] as $key => $uraian) {
                    if (!empty($uraian)) {
                        $jm = $_POST['jam_mulai_kegiatan'][$key];
                        $ja = $_POST['jam_akhir_kegiatan'][$key];
                        $stmt_keg->bind_param("isss", $mutasi_id, $jm, $ja, $uraian);
                        $stmt_keg->execute();
                    }
                }
            }

            if (isset($_POST['personel_id'])) {
                $stmt_pers = $conn->prepare("INSERT INTO mutasi_personel (mutasi_id, user_id, nama_personel, jabatan, jam_masuk, jam_pulang, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($_POST['personel_id'] as $k => $pid) {
                    $pn = $_POST['personel_nama'][$k];
                    $pr = $_POST['personel_role'][$k];
                    $jm = $_POST['personel_jam_masuk'][$k];
                    $jp = $_POST['personel_jam_pulang'][$k];
                    $ket = $_POST['personel_keterangan'][$k];
                    
                    $stmt_pers->bind_param("iisssss", $mutasi_id, $pid, $pn, $pr, $jm, $jp, $ket);
                    $stmt_pers->execute();
                }
            }

            // Hapus Data Draft Global Setelah Laporan Berhasil Dikirim
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");
            
            $conn->commit();

            echo "<script>alert('Laporan Berhasil Dikirim ke Pimpinan!'); window.location.href='index';</script>";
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
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Buku Mutasi - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --core-blue: #1a237e; --core-gold: #c6a700; --bg-body: #f4f7fa; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar-p2u { background: var(--core-blue); border-bottom: 5px solid var(--core-gold); color: white; }
        
        .menu-card-tab {
            border: none; border-radius: 20px; background: white;
            padding: 25px 10px; transition: 0.3s; box-shadow: 0 6px 18px rgba(0,0,0,0.04);
            width: 100%; height: 100%; display: flex; flex-direction: column;
            align-items: center; justify-content: center; color: #495057; cursor: pointer;
        }
        .menu-card-tab:hover { background: #f8f9fa; transform: translateY(-5px); }
        .menu-card-tab.active {
            background: var(--core-blue); color: white !important;
            box-shadow: 0 10px 25px rgba(26, 35, 126, 0.3); transform: translateY(-5px);
        }
        .menu-card-tab .icon-box { font-size: 2.5rem; margin-bottom: 12px; }
        .menu-card-tab.active .icon-box { color: var(--core-gold) !important; }
        
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .table-input-custom input { border: 1px solid #ced4da; }
        input:disabled, select:disabled, button:disabled:not(.btn-close), textarea:disabled { background-color: #e9ecef !important; opacity: 1; cursor: not-allowed; }
    </style>
</head>
<body>

<nav class="navbar-p2u py-3 mb-5 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-light btn-sm text-dark fw-bold me-3 shadow-sm" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <span class="fw-bold d-none d-md-inline"><i class="bi bi-shield-lock-fill me-2"></i> PENGISIAN BUKU MUTASI</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <!-- LAYAR MONITOR -->
            <div class="badge <?= $status_tarik == 'KOSONG' ? 'bg-danger' : 'bg-warning text-dark' ?> p-2 fs-6 border border-dark fw-bold">
                <i class="bi bi-cpu-fill me-1"></i> <?= $status_tarik ?>
            </div>
            
            <span id="statusDraft" class="ms-2 me-3 small fw-bold bg-white px-2 py-1 rounded shadow-sm text-muted">Aman</span>
            
            <?php if (!$is_locked): ?>
                <button type="button" class="btn btn-warning btn-sm fw-bold shadow-sm" onclick="serahkanAkses()">
                    <i class="bi bi-arrow-left-right me-1"></i> Estafet Lintas Regu
                </button>
            <?php endif; ?>
            <div class="badge bg-light text-dark p-2 fs-6 border">REGU: <?= $user_regu ?: '-' ?></div>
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

    <form id="mainFormMutasi" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        <input type="hidden" name="regu_sync" value="<?= $user_regu ?>">
        
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-5" role="tablist">
            <div class="col" role="presentation"><button class="menu-card-tab active" data-bs-toggle="pill" data-bs-target="#step1" type="button"><i class="bi bi-person-vcard-fill icon-box text-primary"></i><span class="fw-bold text-uppercase" style="font-size: 0.8rem;">1. Info & Regu</span></button></div>
            <div class="col" role="presentation"><button class="menu-card-tab" data-bs-toggle="pill" data-bs-target="#step2" type="button"><i class="bi bi-building-fill-lock icon-box text-danger"></i><span class="fw-bold text-uppercase" style="font-size: 0.8rem;">2. Isi Tahanan</span></button></div>
            <div class="col" role="presentation"><button class="menu-card-tab" data-bs-toggle="pill" data-bs-target="#step3" type="button"><i class="bi bi-box-seam-fill icon-box text-success"></i><span class="fw-bold text-uppercase" style="font-size: 0.8rem;">3. Inventaris</span></button></div>
            <div class="col" role="presentation"><button class="menu-card-tab" data-bs-toggle="pill" data-bs-target="#step4" type="button"><i class="bi bi-card-checklist icon-box text-info"></i><span class="fw-bold text-uppercase" style="font-size: 0.8rem;">4. Kegiatan</span></button></div>
            <div class="col" role="presentation"><button class="menu-card-tab" data-bs-toggle="pill" data-bs-target="#step5" type="button"><i class="bi bi-shield-fill-check icon-box text-warning"></i><span class="fw-bold text-uppercase" style="font-size: 0.8rem;">5. Finalisasi</span></button></div>
        </div>

        <div class="tab-content" id="mutasiTabContent">
            
            <div class="tab-pane fade show active" id="step1" role="tabpanel">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-primary"><i class="bi bi-person-vcard-fill me-2"></i>Laporan Serah Terima Satgas P2U</h5>
                    <div class="row g-3 mb-5">
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">HARI</label>
                            <select name="hari" class="form-select bg-light">
                                <?php 
                                $days = ["Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"];
                                $current_day_idx = date('w');
                                foreach($days as $h) {
                                    $sel = val('hari', $days[$current_day_idx], $draft_json, $data_revisi) == $h ? 'selected' : '';
                                    echo "<option value='$h' $sel>$h</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">TANGGAL</label>
                            <input type="date" name="tanggal" class="form-control bg-light" value="<?= val('tanggal', date('Y-m-d'), $draft_json, $data_revisi) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">JAM MULAI TUGAS</label>
                            <input type="time" name="jam_mulai" class="form-control bg-light" value="<?= val('jam_mulai', '08:00', $draft_json, $data_revisi) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold text-muted">JAM SELESAI TUGAS</label>
                            <input type="time" name="jam_akhir" class="form-control bg-light" value="<?= val('jam_akhir', '20:00', $draft_json, $data_revisi) ?>">
                        </div>
                    </div>

                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-primary d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-people-fill me-2"></i>Daftar Nama Satgas P2U</span>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambahPersonel" <?= $is_locked ? 'disabled' : '' ?>>
                            <i class="bi bi-plus-lg"></i> Tambah
                        </button>
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center table-input-custom">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" class="align-middle">Nama Personel</th>
                                    <th colspan="1">Masuk</th>
                                    <th colspan="1">Pulang</th>
                                    <th rowspan="2" class="align-middle">Keterangan</th>
                                    <th rowspan="2" class="align-middle" width="50">Hapus</th>
                                </tr>
                                <tr>
                                    <th>Jam</th>
                                    <th>Jam</th>
                                </tr>
                            </thead>
                            <tbody id="listPersonel">
                                <?php 
                                $personels = [];
                                if(isset($draft_json['personel_id'])) {
                                    foreach($draft_json['personel_id'] as $k => $pid) {
                                        $personels[] = [
                                            'user_id' => $pid, 
                                            'nama' => $draft_json['personel_nama'][$k], 
                                            'role' => $draft_json['personel_role'][$k] ?? '-',
                                            'jm' => $draft_json['personel_jam_masuk'][$k] ?? '08:00',
                                            'jp' => $draft_json['personel_jam_pulang'][$k] ?? '20:00',
                                            'ket' => $draft_json['personel_keterangan'][$k] ?? 'Hadir'
                                        ];
                                    }
                                }
                                foreach($personels as $p): ?>
                                    <tr id="personel_row_<?= htmlspecialchars($p['user_id']) ?>">
                                        <td class="fw-bold text-start ps-3">
                                            <input type="hidden" name="personel_id[]" value="<?= htmlspecialchars($p['user_id']) ?>">
                                            <input type="hidden" name="personel_nama[]" value="<?= htmlspecialchars($p['nama']) ?>">
                                            <input type="hidden" name="personel_role[]" value="<?= htmlspecialchars($p['role']) ?>">
                                            <?= htmlspecialchars($p['nama']) ?>
                                        </td>
                                        <td><input type="time" name="personel_jam_masuk[]" class="form-control form-control-sm text-center mx-auto" style="width:100px;" value="<?= htmlspecialchars($p['jm']) ?>"></td>
                                        <td><input type="time" name="personel_jam_pulang[]" class="form-control form-control-sm text-center mx-auto" style="width:100px;" value="<?= htmlspecialchars($p['jp']) ?>"></td>
                                        <td><input type="text" name="personel_keterangan[]" class="form-control form-control-sm text-center mx-auto" style="width:120px;" value="<?= htmlspecialchars($p['ket']) ?>"></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-light text-danger rounded-circle shadow-sm" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash-fill"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step2" role="tabpanel">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-primary"><i class="bi bi-building-fill-lock me-2"></i>Rincian Isi Penghuni (WBP)</h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="p-4 border border-primary border-opacity-25 rounded-4 bg-primary bg-opacity-10 h-100">
                                <h6 class="fw-bold text-primary mb-3 text-center"><i class="bi bi-building me-2"></i>Di Dalam Rutan</h6>
                                <div class="row g-3">
                                    <div class="col-12"><label class="small fw-bold">Narapidana</label><input type="number" name="dalam_napi" class="form-control form-control-lg" value="<?= val('dalam_napi', 0, $draft_json, $data_revisi) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Tahanan</label><input type="number" name="dalam_tahanan" class="form-control form-control-lg" value="<?= val('dalam_tahanan', 0, $draft_json, $data_revisi) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Titipan (Anak/Dll)</label><input type="number" name="dalam_titipan" class="form-control form-control-lg" value="<?= val('dalam_titipan', 0, $draft_json, $data_revisi) ?>"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-4 border border-danger border-opacity-25 rounded-4 bg-danger bg-opacity-10 h-100">
                                <h6 class="fw-bold text-danger mb-3 text-center"><i class="bi bi-truck me-2"></i>Di Luar Rutan</h6>
                                <div class="row g-3">
                                    <div class="col-12"><label class="small fw-bold">Narapidana</label><input type="number" name="luar_napi" class="form-control form-control-lg" value="<?= val('luar_napi', 0, $draft_json, $data_revisi) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Tahanan</label><input type="number" name="luar_tahanan" class="form-control form-control-lg" value="<?= val('luar_tahanan', 0, $draft_json, $data_revisi) ?>"></div>
                                    <div class="col-12"><label class="small fw-bold">Titipan</label><input type="number" name="luar_titipan" class="form-control form-control-lg" value="<?= val('luar_titipan', 0, $draft_json, $data_revisi) ?>"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step3" role="tabpanel">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-3 mb-4 text-primary"><i class="bi bi-box-seam-fill me-2"></i>Daftar Barang Inventaris</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-dark">
                                <tr class="text-center">
                                    <th>Nama Barang Inventaris</th><th width="100">Jml Std</th><th width="90">Baik</th><th width="90">Rusak</th><th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $res_b = $conn->query("SELECT id, nama_barang, jumlah_default FROM master_inventaris");
                                while($b = $res_b->fetch_assoc()): 
                                    $b_id = $b['id'];
                                    $status_val = $draft_json["status_barang"][$b_id] ?? 'Baik';
                                    $ket_val = $draft_json["ket_barang"][$b_id] ?? '';
                                ?>
                                <tr>
                                    <td class="fw-bold ps-3 text-dark"><?= $b['nama_barang'] ?></td>
                                    <td class="text-center fw-bold text-primary bg-light"><?= $b['jumlah_default'] ?></td>
                                    <td class="text-center bg-success bg-opacity-10">
                                        <input class="form-check-input fs-5 mt-0" type="radio" name="status_barang[<?= $b_id ?>]" value="Baik" <?= $status_val=='Baik'?'checked':'' ?>>
                                    </td>
                                    <td class="text-center bg-danger bg-opacity-10">
                                        <input class="form-check-input fs-5 mt-0" type="radio" name="status_barang[<?= $b_id ?>]" value="Rusak" <?= $status_val=='Rusak'?'checked':'' ?>>
                                    </td>
                                    <td><input type="text" name="ket_barang[<?= $b_id ?>]" class="form-control form-control-sm" placeholder="Ada/Tidak ada..." value="<?= htmlspecialchars($ket_val) ?>"></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step4" role="tabpanel">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-card-checklist me-2"></i>Uraian Kegiatan Tugas</h5>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" onclick="addRow()" <?= $is_locked ? 'disabled' : '' ?>>
                            <i class="bi bi-plus-lg"></i> Tambah
                        </button>
                    </div>
                    
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="100" class="text-center">Mulai</th>
                                    <th width="100" class="text-center">Akhir</th>
                                    <th>Rincian Pelaksanaan Kegiatan</th>
                                    <th width="60" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="bodyKegiatan">
                                <?php 
                                $kegs = [];
                                if(isset($draft_json['uraian_kegiatan'])) {
                                    foreach($draft_json['uraian_kegiatan'] as $k => $ur) {
                                        $kegs[] = ['m' => $draft_json['jam_mulai_kegiatan'][$k], 'a' => $draft_json['jam_akhir_kegiatan'][$k], 'u' => $ur];
                                    }
                                }
                                if(empty($kegs)) $kegs[] = ['m' => '07:45', 'a' => '', 'u' => 'Pelaksanaan Apel Pagi Dilanjutkan Dengan Serah Terima Tugas P2U...'];
                                
                                foreach($kegs as $kg): ?>
                                <tr>
                                    <td><input type="time" name="jam_mulai_kegiatan[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($kg['m']) ?>"></td>
                                    <td><input type="time" name="jam_akhir_kegiatan[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($kg['a']) ?>"></td>
                                    <td><input type="text" name="uraian_kegiatan[]" class="form-control form-control-sm" value="<?= htmlspecialchars($kg['u']) ?>"></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash-fill"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold text-dark mt-2 border-bottom pb-2"><i class="bi bi-journal-text me-2"></i>Catatan Tambahan</h6>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="small fw-bold">Informasi Penting:</label>
                            <textarea name="informasi_penting" class="form-control bg-light" rows="2"><?= val('informasi_penting', '', $draft_json, $data_revisi) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">Instruksi Pimpinan:</label>
                            <textarea name="instruksi_pimpinan" class="form-control bg-light" rows="2"><?= val('instruksi_pimpinan', '', $draft_json, $data_revisi) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">Instruksi Lainnya:</label>
                            <textarea name="instruksi_lainnya" class="form-control bg-light" rows="2"><?= val('instruksi_lainnya', '', $draft_json, $data_revisi) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="step5" role="tabpanel">
                <div class="card card-custom p-5 text-center">
                    <i class="bi bi-shield-check text-success" style="font-size: 5rem;"></i>
                    <h3 class="fw-bold mt-3 text-dark">Finalisasi & Kirim Laporan</h3>
                    <p class="text-muted mb-5">Demikian Berita Acara serah terima tugas ini dibuat menurut keadaan sebenarnya. Silakan masukkan Passphrase Anda sebagai pengganti tanda tangan elektronik.</p>
                    
                    <?php if (!$is_locked): ?>
                    <div class="row justify-content-center">
                        <div class="col-md-6">
                            <div class="p-4 border border-primary border-2 border-opacity-50 rounded-4 bg-primary bg-opacity-10">
                                <h6 class="fw-bold mb-3"><i class="bi bi-pen-fill me-2"></i>Otorisasi Pengiriman</h6>
                                <div class="input-group input-group-lg shadow-sm">
                                    <input type="password" name="passphrase" class="form-control border-primary fs-6" placeholder="Masukkan Passphrase Anda..." required>
                                    <button type="button" id="btnSahkan" class="btn btn-primary fw-bold px-4 fs-6">SAHKAN</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        </fieldset>
    </form>
</div>

<div class="modal fade" id="modalTambahPersonel" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-primary text-white border-0 rounded-top-4">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Pilih Anggota Regu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <select id="selectUser" class="form-select form-select-lg bg-light border-0">
                    <option value="">-- Pilih Nama Petugas --</option>
                    <?php 
                    $sql_u = $conn->query("SELECT id, nama_lengkap, role FROM users WHERE status_akun = 'Aktif' ORDER BY nama_lengkap ASC");
                    while($u = $sql_u->fetch_assoc()) {
                        echo "<option value='{$u['id']}' data-nama='{$u['nama_lengkap']}' data-role='{$u['role']}'>{$u['nama_lengkap']} - {$u['role']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-primary w-100 rounded-pill fw-bold" onclick="addPersonelToTable()">Tambahkan ke Tabel</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// =========================================================================
// PENYEDOT DATA MANUAL: SEMUA INPUT TERMASUK REGU & HIDDEN INPUT!
// =========================================================================
function getFormDataAgresif() {
    var data = {};
    $('input, select, textarea').not('[type="hidden"]').each(function() {
        var name = $(this).attr('name');
        if (!name) return; 
        
        if ($(this).attr('type') === 'radio' && !$(this).is(':checked')) {
            return; 
        }
        
        if (name.endsWith('[]')) {
            if (!data[name]) data[name] = [];
            data[name].push($(this).val());
        } else {
            data[name] = $(this).val();
        }
    });

    $('input[type="hidden"]').each(function() {
        var name = $(this).attr('name');
        // JANGAN abaikan regu_sync, biarkan dia terbaca! walau sekarang kita pakai kunci_global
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
        error: function(xhr, status, error) {
            $('#statusDraft').html('<span class="text-danger fw-bold"><i class="bi bi-wifi-off"></i> Gagal Koneksi</span>');
        }
    });
}

$(document).on('change keyup', 'input, select, textarea', function() {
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
        confirmButtonText: 'Ya, Lanjutkan!'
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
            window.location.href = 'index'; // Ubah redirect ke dashboard agar keluar dari form
        }
    });
}

function addRow() {
    let row = `<tr>
        <td><input type="time" name="jam_mulai_kegiatan[]" class="form-control form-control-sm text-center"></td>
        <td><input type="time" name="jam_akhir_kegiatan[]" class="form-control form-control-sm text-center"></td>
        <td><input type="text" name="uraian_kegiatan[]" class="form-control form-control-sm" placeholder="Uraikan kegiatan..."></td>
        <td class="text-center"><button type="button" class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" onclick="$(this).closest('tr').remove(); autoSave();"><i class="bi bi-trash-fill"></i></button></td>
    </tr>`;
    $('#bodyKegiatan').append(row);
    autoSave();
}

function addPersonelToTable() {
    let sel = $('#selectUser');
    let userId = sel.val();
    let nama = sel.find(':selected').data('nama');
    let role = sel.find(':selected').data('role');

    if (!userId) return;
    if ($(`#personel_row_${userId}`).length > 0) return Swal.fire('Error', 'Petugas sudah ada.', 'error');

    let row = `<tr id="personel_row_${userId}">
        <td class="fw-bold text-start ps-3">
            <input type="hidden" name="personel_id[]" value="${userId}">
            <input type="hidden" name="personel_nama[]" value="${nama}">
            <input type="hidden" name="personel_role[]" value="${role}">
            ${nama}
        </td>
        <td><input type="time" name="personel_jam_masuk[]" class="form-control form-control-sm text-center mx-auto" style="width:100px;" value="08:00"></td>
        <td><input type="time" name="personel_jam_pulang[]" class="form-control form-control-sm text-center mx-auto" style="width:100px;" value="20:00"></td>
        <td><input type="text" name="personel_keterangan[]" class="form-control form-control-sm text-center mx-auto" style="width:120px;" value="Hadir"></td>
        <td><button type="button" class="btn btn-sm btn-light text-danger rounded-circle shadow-sm" onclick="$(this).closest('tr').remove(); autoSave();"><i class="bi bi-trash-fill"></i></button></td>
    </tr>`;
    $('#listPersonel').append(row);
    $('#modalTambahPersonel').modal('hide');
    autoSave();
}

$('#btnSahkan').on('click', function() {
    let isValid = true;

    $('#mainFormMutasi').find('input[type="text"], input[type="number"], input[type="time"], textarea').not('[readonly]').each(function() {
        let namaAtribut = $(this).attr('name');
        
        let bolehKosong = [
            'keterangan_inv[]', 
            'keterangan[]', 
            'catatan', 
            'jam_mulai_kegiatan[]', 
            'jam_akhir_kegiatan[]'
        ]; 

        if (namaAtribut && !bolehKosong.includes(namaAtribut)) {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('is-invalid border-danger border-2');
            } else {
                $(this).removeClass('is-invalid border-danger border-2');
            }
        } else {
            $(this).removeClass('is-invalid border-danger border-2');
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
        Swal.fire({
            icon: 'warning',
            title: 'Tunggu Dulu!',
            text: 'Masih ada kolom wajib yang kosong. Silakan periksa kembali semua Tab (kolom yang belum diisi akan berwarna merah).',
            confirmButtonColor: '#0d47a1'
        });
        return false; 
    }

    Swal.fire({
        title: 'Konfirmasi Pengiriman',
        icon: 'question',
        input: 'password',
        inputLabel: 'Masukkan Password Login Anda',
        showCancelButton: true,
        confirmButtonColor: '#0d47a1',
        confirmButtonText: 'Kirim Laporan'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#mainFormMutasi');
            $('<input>').attr({type: 'hidden', name: 'simpan_mutasi', value: '1'}).appendTo('#mainFormMutasi');
            $('#mainFormMutasi').submit();
        } else if (res.isConfirmed && !res.value) {
            Swal.fire('Error', 'Password tidak boleh kosong!', 'error');
        }
    });
});

$(document).ready(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const step = urlParams.get('step');
    if(step) {
        let tabId = '#step' + step;
        let triggerEl = document.querySelector('button[data-bs-target="' + tabId + '"]');
        if(triggerEl) {
            bootstrap.Tab.getOrCreateInstance(triggerEl).show();
        }
    }
});
</script>
</body>
</html>