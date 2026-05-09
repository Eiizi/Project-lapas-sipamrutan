<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS POS ATAS
// =====================================================================
$kunci_global = 'POS_ATAS_GLOBAL';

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
    
    echo "<script>window.location.href='pos_atas';</script>"; 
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pos'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $user_id);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            $hari       = $_POST['hari'];
            $tgl        = $_POST['tanggal'];
            $jam_m      = $_POST['jam_mulai'];
            $nama_pos   = $_POST['nama_pos'];
            $penerima   = $_POST['petugas_penerima'];
            $status_pos = isset($_POST['pos_kosong']) ? 'Kosong' : 'Terisi';
            $info       = $_POST['info_penting'];
            $inst_pim   = $_POST['instruksi_pimpinan'];
            $inst_lain  = $_POST['instruksi_lainnya'];

            $sql_main = "INSERT INTO pos_atas (
                            hari, tanggal, jam_mulai, nama_pos, petugas_penyerah, petugas_penerima, 
                            status_pos, info_penting, instruksi_pimpinan, instruksi_lainnya,
                            status_penerima, status_koma, status_kpr, status_sah
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum', 'Belum', 'Belum', 'Proses')";
            $stmt_main = $conn->prepare($sql_main);
            $stmt_main->bind_param("ssssssssss", $hari, $tgl, $jam_m, $nama_pos, $nama_user, $penerima, $status_pos, $info, $inst_pim, $inst_lain);
            $stmt_main->execute();
            $pos_id = $conn->insert_id;

            if (isset($_POST['p_nama']) && $status_pos == 'Terisi') {
                $stmt_p = $conn->prepare("INSERT INTO pos_atas_personel (pos_id, nama_petugas, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?)");
                foreach ($_POST['p_nama'] as $k => $nama) {
                    if(!empty($nama)){
                        $jm = $_POST['p_jam_m'][$k]; $js = $_POST['p_jam_s'][$k];
                        $stmt_p->bind_param("isss", $pos_id, $nama, $jm, $js);
                        $stmt_p->execute();
                    }
                }
            }

            if (isset($_POST['inv_nama'])) {
                $stmt_i = $conn->prepare("INSERT INTO pos_atas_inventaris (pos_id, nama_barang, jumlah, kondisi, keterangan) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['inv_nama'] as $k => $brg) {
                    if(!empty($brg)){
                        $jml = $_POST['inv_jml'][$k]; $kon = $_POST['inv_kondisi'][$k]; $ket = $_POST['inv_ket'][$k];
                        $stmt_i->bind_param("issss", $pos_id, $brg, $jml, $kon, $ket);
                        $stmt_i->execute();
                    }
                }
            }

            if (isset($_POST['u_kegiatan'])) {
                $stmt_u = $conn->prepare("INSERT INTO pos_atas_uraian (pos_id, jam_masuk, jam_keluar, uraian) VALUES (?, ?, ?, ?)");
                foreach ($_POST['u_kegiatan'] as $k => $uraian) {
                    if (!empty($uraian)) {
                        $jm = $_POST['u_masuk'][$k]; $jk = $_POST['u_keluar'][$k];
                        $stmt_u->bind_param("isss", $pos_id, $jm, $jk, $uraian);
                        $stmt_u->execute();
                    }
                }
            }

            // BERSIHKAN DRAFT GLOBAL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Pos Atas Berhasil Dikirim!'); window.location.href='index';</script>";
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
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
    <title>Pos Atas - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --core-blue: #1a237e; --core-teal: #00897b; --bg-body: #f4f7fa; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar-p2u { background: var(--core-blue); border-bottom: 5px solid var(--core-teal); color: white; }
        .nav-wizard .nav-link { background: white; border: 2px solid #eee; border-radius: 12px; color: #888; padding: 12px; margin-bottom: 10px; transition: 0.3s; }
        .nav-wizard .nav-link.active { background: var(--core-teal); color: white; border-color: var(--core-teal); }
        .card-form { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .form-check-input:checked { background-color: #d32f2f; border-color: #d32f2f; }
    </style>
</head>
<body>

<nav class="navbar-p2u py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-light btn-sm fw-bold me-3 shadow-sm" style="border-radius: 8px;"><i class="bi bi-arrow-left"></i> Kembali</a>
            <span class="fw-bold d-none d-md-inline"><i class="bi bi-binoculars-fill me-2"></i> LAPORAN POS ATAS</span>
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

    <form id="formPos" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        
        <ul class="nav nav-pills nav-wizard flex-column flex-sm-row gap-2 mb-4" id="pills-tab" role="tablist">
            <li class="nav-item flex-fill"><button class="nav-link active w-100" data-bs-toggle="pill" data-bs-target="#tab1" type="button"><b>1. Info & Regu</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab2" type="button"><b>2. Inventaris</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab3" type="button"><b>3. Uraian & Catatan</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab4" type="button"><b>4. Finalisasi</b></button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab1">
                <div class="card card-form p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                        <h6 class="fw-bold mb-0" style="color: var(--core-teal);">Informasi Titik Jaga</h6>
                        <div class="form-check form-switch fs-5">
                            <?php $pos_kosong_checked = (isset($draft_json['pos_kosong']) && $draft_json['pos_kosong'] == 'on') ? 'checked' : ''; ?>
                            <input class="form-check-input shadow-sm" type="checkbox" id="checkKosong" name="pos_kosong" onchange="toggleKosong(); autoSave();" <?= $pos_kosong_checked ?>>
                            <label class="form-check-label fw-bold text-danger ms-2 fs-6" for="checkKosong">POS TIDAK DITEMPATI</label>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="small fw-bold">HARI</label>
                            <select name="hari" class="form-select bg-light">
                                <?php 
                                $days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
                                foreach($days as $h) {
                                    $sel = val('hari', date('l'), $draft_json) == $h ? 'selected' : '';
                                    echo "<option value='$h' $sel>$h</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="small fw-bold">TANGGAL</label><input type="date" name="tanggal" class="form-control bg-light" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>"></div>
                        <div class="col-md-3"><label class="small fw-bold">PILIH POS ATAS</label>
                            <select name="nama_pos" class="form-select border-2" style="border-color: var(--core-teal);">
                                <?php $npos = val('nama_pos', 'Pos Atas 1', $draft_json); ?>
                                <option value="Pos Atas 1" <?= $npos=='Pos Atas 1'?'selected':'' ?>>POS ATAS 1</option>
                                <option value="Pos Atas 2" <?= $npos=='Pos Atas 2'?'selected':'' ?>>POS ATAS 2</option>
                                <option value="Pos Atas 3" <?= $npos=='Pos Atas 3'?'selected':'' ?>>POS ATAS 3</option>
                                <option value="Pos Atas 4" <?= $npos=='Pos Atas 4'?'selected':'' ?>>POS ATAS 4</option>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="small fw-bold">JAM MULAI (WIT)</label><input type="time" name="jam_mulai" class="form-control bg-light" value="<?= val('jam_mulai', '08:00', $draft_json) ?>"></div>
                    </div>

                    <div id="areaPersonel">
                        <h6 class="fw-bold mb-3" style="color: var(--core-teal);">Petugas Jaga Pos</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle text-center">
                                <thead class="table-light small fw-bold">
                                    <tr><th>NAMA PETUGAS</th><th width="150">JAM MULAI</th><th width="150">JAM SELESAI</th><th width="50"><button type="button" class="btn btn-sm text-white" style="background: var(--core-teal);" onclick="addRowP()" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-plus"></i></button></th></tr>
                                </thead>
                                <tbody id="bodyP">
                                    <?php 
                                    $personels = [];
                                    if(isset($draft_json['p_nama'])) {
                                        foreach($draft_json['p_nama'] as $k => $nm) {
                                            $personels[] = [
                                                'nama' => $nm,
                                                'jm' => $draft_json['p_jam_m'][$k] ?? '',
                                                'js' => $draft_json['p_jam_s'][$k] ?? ''
                                            ];
                                        }
                                    }
                                    if(empty($personels)) $personels[] = ['nama'=>'', 'jm'=>'', 'js'=>''];
                                    
                                    foreach($personels as $p): ?>
                                    <tr>
                                        <td><input type="text" name="p_nama[]" class="form-control form-control-sm" placeholder="Nama Anggota..." value="<?= htmlspecialchars($p['nama']) ?>"></td>
                                        <td><input type="time" name="p_jam_m[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['jm']) ?>"></td>
                                        <td><input type="time" name="p_jam_s[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['js']) ?>"></td>
                                        <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="text-end mt-4"><button type="button" class="btn btn-dark rounded-pill px-4" onclick="switchTab('#tab2')">Lanjut Tahap 2 <i class="bi bi-arrow-right"></i></button></div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab2">
                <div class="card card-form p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                        <h6 class="fw-bold mb-0" style="color: var(--core-teal);">Daftar Barang Inventaris Pos</h6>
                        <button type="button" class="btn btn-sm text-white rounded-pill" style="background: var(--core-teal);" onclick="addRowI()" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-plus-circle"></i> Tambah Barang</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light small fw-bold">
                                <tr><th>NAMA BARANG</th><th width="120">JUMLAH</th><th width="130">KONDISI</th><th>KETERANGAN</th><th width="50">#</th></tr>
                            </thead>
                            <tbody id="bodyI">
                                <?php 
                                $inv_list = [];
                                if(isset($draft_json['inv_nama'])) {
                                    foreach($draft_json['inv_nama'] as $k => $nm) {
                                        $inv_list[] = [
                                            'nama' => $nm,
                                            'jml' => $draft_json['inv_jml'][$k] ?? '',
                                            'kondisi' => $draft_json['inv_kondisi'][$k] ?? 'Baik',
                                            'ket' => $draft_json['inv_ket'][$k] ?? '',
                                            'readonly' => in_array($nm, ['Senjata/Amunisi', 'Senter', 'Kursi', 'Kotak Senjata']) ? 'readonly' : ''
                                        ];
                                    }
                                }
                                if(empty($inv_list)) {
                                    $inv_list = [
                                        ['nama'=>'Senjata/Amunisi', 'jml'=>'1/5 Buah', 'kondisi'=>'Baik', 'ket'=>'', 'readonly'=>'readonly'],
                                        ['nama'=>'Senter', 'jml'=>'1 Buah', 'kondisi'=>'Baik', 'ket'=>'', 'readonly'=>'readonly'],
                                        ['nama'=>'Kursi', 'jml'=>'1 Buah', 'kondisi'=>'Baik', 'ket'=>'', 'readonly'=>'readonly'],
                                        ['nama'=>'Kotak Senjata', 'jml'=>'1 Buah', 'kondisi'=>'Baik', 'ket'=>'', 'readonly'=>'readonly']
                                    ];
                                }
                                foreach($inv_list as $inv): ?>
                                <tr>
                                    <td><input type="text" name="inv_nama[]" class="form-control form-control-sm <?= $inv['readonly'] ? 'fw-bold' : '' ?>" value="<?= htmlspecialchars($inv['nama']) ?>" <?= $inv['readonly'] ?>></td>
                                    <td><input type="text" name="inv_jml[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($inv['jml']) ?>"></td>
                                    <td><select name="inv_kondisi[]" class="form-select form-select-sm"><option value="Baik" <?= $inv['kondisi']=='Baik'?'selected':'' ?>>Baik</option><option value="Rusak" <?= $inv['kondisi']=='Rusak'?'selected':'' ?>>Rusak</option></select></td>
                                    <td><input type="text" name="inv_ket[]" class="form-control form-control-sm" value="<?= htmlspecialchars($inv['ket']) ?>"></td>
                                    <td>
                                        <?php if($inv['readonly']): ?>
                                            <i class="bi bi-lock-fill text-muted"></i>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab1')">Kembali</button>
                        <button type="button" class="btn btn-dark rounded-pill px-4" onclick="switchTab('#tab3')">Lanjut Tahap 3 <i class="bi bi-arrow-right"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab3">
                <div class="card card-form p-4">
                    <div id="areaUraian">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h6 class="fw-bold mb-0" style="color: var(--core-teal);">Rincian Pelaksanaan Tugas</h6>
                            <button type="button" class="btn btn-sm text-white rounded-pill" style="background: var(--core-teal);" onclick="addRowU()" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-plus-circle"></i> Tambah Uraian</button>
                        </div>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light text-center small fw-bold">
                                    <tr><th width="120">JAM MSK</th><th width="120">JAM KLR</th><th>URAIAN KEGIATAN / KONTROL POS</th><th width="50">#</th></tr>
                                </thead>
                                <tbody id="bodyU">
                                    <?php 
                                    $uraians = [];
                                    if(isset($draft_json['u_kegiatan'])) {
                                        foreach($draft_json['u_kegiatan'] as $k => $ur) {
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
                                        <td><input type="text" name="u_kegiatan[]" class="form-control form-control-sm" placeholder="Memantau area branggang..." value="<?= htmlspecialchars($ur['uraian']) ?>"></td>
                                        <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 mt-2" style="color: var(--core-teal);">Catatan Khusus (Serah Terima)</h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="small fw-bold">INFORMASI PENTING (FORTING)</label>
                            <input type="text" name="info_penting" class="form-control bg-light" placeholder="Nihil..." value="<?= val('info_penting', '', $draft_json) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">INSTRUKSI PIMPINAN</label>
                            <textarea name="instruksi_pimpinan" class="form-control bg-light" rows="2" placeholder="Kosongkan jika nihil..."><?= val('instruksi_pimpinan', '', $draft_json) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">INSTRUKSI LAINNYA</label>
                            <textarea name="instruksi_lainnya" class="form-control bg-light" rows="2" placeholder="Kosongkan jika nihil..."><?= val('instruksi_lainnya', '', $draft_json) ?></textarea>
                        </div>
                        <div class="col-12 border-top pt-3 mt-4">
                            <label class="small fw-bold text-danger">DISERAHKAN KEPADA (Penerima Regu Berikutnya):</label>
                            <input type="text" name="petugas_penerima" class="form-control border-danger border-2 bg-light" placeholder="Ketik nama petugas yang akan menerima pos ini..." value="<?= val('petugas_penerima', '', $draft_json) ?>" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab2')">Kembali</button>
                        <button type="button" class="btn text-white rounded-pill px-4 fw-bold" style="background: var(--core-teal);" onclick="switchTab('#tab4')">Finalisasi Laporan <i class="bi bi-shield-check"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab4">
                <div class="card card-form p-5 text-center">
                    <i class="bi bi-binoculars-fill" style="font-size: 5rem; color: var(--core-teal);"></i>
                    <h4 class="fw-bold mt-3">Validasi Serah Terima Pos</h4>
                    <p class="text-muted">Sebagai Petugas Penyerah, masukkan Passphrase Anda untuk mengesahkan laporan Pos ini.</p>
                    
                    <?php if (!$is_locked): ?>
                    <div class="row justify-content-center mt-4">
                        <div class="col-md-5">
                            <div class="input-group input-group-lg shadow-sm border border-2 rounded-3" style="border-color: var(--core-teal) !important;">
                                <input type="password" name="passphrase" class="form-control border-0" placeholder="Passphrase Anda..." required>
                                <button type="button" id="btnKirim" class="btn text-white px-4 fw-bold" style="background: var(--core-teal);">KIRIM LAPORAN</button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-5 text-start"><button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab3')">Cek Ulang Uraian</button></div>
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
// PENYEDOT DATA MANUAL (DENGAN DUKUNGAN CHECKBOX POS KOSONG)
// =========================================================================
function getFormDataAgresif() {
    var data = {};
    $('#formPos').find('input, select, textarea').not('[type="hidden"]').each(function() {
        var name = $(this).attr('name');
        if (!name) return; 
        
        if ($(this).attr('type') === 'radio' && !$(this).is(':checked')) return; 
        
        if ($(this).attr('type') === 'checkbox') {
            if($(this).is(':checked')) {
                data[name] = 'on';
            }
            return; // Skip assignment di bawah
        }
        
        if (name.endsWith('[]')) {
            if (!data[name]) data[name] = [];
            data[name].push($(this).val());
        } else {
            data[name] = $(this).val();
        }
    });

    $('#formPos').find('input[type="hidden"]').each(function() {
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

$(document).on('change keyup', '#formPos input:not([type="checkbox"]), #formPos select, #formPos textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Formulir Lintas Regu?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#00897b',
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

function switchTab(target) {
    var trg = document.querySelector('button[data-bs-target="' + target + '"]');
    bootstrap.Tab.getOrCreateInstance(trg).show();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function addRowP() {
    $('#bodyP').append('<tr><td><input type="text" name="p_nama[]" class="form-control form-control-sm" placeholder="Nama Anggota..."></td><td><input type="time" name="p_jam_m[]" class="form-control form-control-sm"></td><td><input type="time" name="p_jam_s[]" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest(\'tr\').remove(); autoSave();"><i class="bi bi-trash"></i></button></td></tr>');
    autoSave();
}
function addRowI() {
    $('#bodyI').append('<tr><td><input type="text" name="inv_nama[]" class="form-control form-control-sm"></td><td><input type="text" name="inv_jml[]" class="form-control form-control-sm text-center"></td><td><select name="inv_kondisi[]" class="form-select form-select-sm"><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select></td><td><input type="text" name="inv_ket[]" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest(\'tr\').remove(); autoSave();"><i class="bi bi-trash"></i></button></td></tr>');
    autoSave();
}
function addRowU() {
    $('#bodyU').append('<tr><td><input type="time" name="u_masuk[]" class="form-control form-control-sm"></td><td><input type="time" name="u_keluar[]" class="form-control form-control-sm"></td><td><input type="text" name="u_kegiatan[]" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest(\'tr\').remove(); autoSave();"><i class="bi bi-trash"></i></button></td></tr>');
    autoSave();
}

function toggleKosong() {
    let isKosong = $('#checkKosong').is(':checked');
    if(isKosong) {
        $('#areaPersonel').slideUp();
        $('#areaUraian').slideUp();
        $('input[name="u_kegiatan[]"]').val('');
    } else {
        $('#areaPersonel').slideDown();
        $('#areaUraian').slideDown();
    }
}

// Jalankan toggle saat pertama kali halaman dimuat (untuk menyesuaikan status draf)
$(document).ready(function() {
    toggleKosong();
});

$('#btnKirim').on('click', function() {
    let isValid = true;
    let isPosKosong = $('#checkKosong').is(':checked'); 

    $('#formPos').find('input[type="text"], input[type="number"], input[type="time"]').not('[readonly]').each(function() {
        let namaAtribut = $(this).attr('name');
        let bolehKosong = ['info_penting', 'instruksi_pimpinan', 'instruksi_lainnya', 'inv_ket[]', 'u_keluar[]'];

        let diAreaPersonel = $(this).closest('#areaPersonel').length > 0;
        let diAreaUraian = $(this).closest('#areaUraian').length > 0;

        if (isPosKosong && (diAreaPersonel || diAreaUraian)) {
            return true; 
        }

        if (namaAtribut && !bolehKosong.includes(namaAtribut)) {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('is-invalid border-danger border-2');
            } else {
                $(this).removeClass('is-invalid border-danger border-2');
            }
        }
    });

    let penerima = $('input[name="petugas_penerima"]').val();
    if(penerima.trim() === '') {
        isValid = false;
        $('input[name="petugas_penerima"]').addClass('is-invalid border-danger border-2');
    } else {
        $('input[name="petugas_penerima"]').removeClass('is-invalid border-danger border-2');
    }

    if (!isValid) {
        Swal.fire({
            icon: 'warning',
            title: 'Tunggu Dulu!',
            text: 'Masih ada kolom wajib yang kosong. Silakan periksa kembali Tab 1 sampai Tab 3 (kolom yang kosong akan berwarna merah).',
            confirmButtonColor: '#00897b'
        });
        return false; 
    }

    Swal.fire({
        title: 'Kirim Laporan Pos',
        text: 'Masukkan Password Login Anda untuk memvalidasi:',
        input: 'password',
        showCancelButton: true,
        confirmButtonColor: '#00897b',
        confirmButtonText: 'Kirim Sekarang'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#formPos');
            $('<input>').attr({type: 'hidden', name: 'simpan_pos', value: '1'}).appendTo('#formPos');
            $('#formPos').submit();
        }
    });
});
</script>
</body>
</html>