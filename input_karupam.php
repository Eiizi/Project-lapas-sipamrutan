<?php
// MATIKAN ERROR PHP AGAR JSON TIDAK RUSAK
error_reporting(0);
session_start();
require_once 'config/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS KARUPAM
// =====================================================================
$kunci_global = 'KARUPAM_GLOBAL';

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

// 30 Daftar Inventaris Standar Karupam
$daftar_barang = [
    "Kotak Kunci", "Anak Kunci", "KotakKunci Duplikat", "Pistol", "Peluru", "Minyak Senjata", "Bendera + Genset", "Amplifier + Mic", "Toa + Televisi", "Metal Detector", 
    "Tongkat Listrik", "Lemari Regu", "Meja Tulis + Kursi", "Rompi PHH", "Fire Block", "HT + AlatCas HT", "Aipon + Telepon", "Jam Dinding", "Lampu Emergency", "Lonceng Isyarat", 
    "Payung + Mantel", "Senter + Sepatu Lars", "Bangku Panjang", "Papan Pengumuman", "Papan Pembagian Tgs", "Papan Data Penghuni", "Dispenser", "Tongkat Karet", "Helm + Tameng PHH", "Borgol + kunci"
];

// ==========================================================
// FITUR AMBIL ALIH PAKSA
// ==========================================================
if (isset($_GET['ambil_alih']) && $_GET['ambil_alih'] == '1') {
    $lock_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt_force = $conn->prepare("UPDATE draft_mutasi SET last_user = ?, lock_until = ? WHERE regu = ?");
    $stmt_force->bind_param("sss", $nama_user, $lock_expiry, $kunci_global);
    $stmt_force->execute();
    
    echo "<script>window.location.href='input_karupam';</script>"; 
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_karupam'])) {
    $password_verif = $_POST['password_verifikasi_final'] ?? '';
    
    $stmt_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pass->bind_param("i", $_SESSION['id']);
    $stmt_pass->execute();
    $res_pass = $stmt_pass->get_result()->fetch_assoc();

    if (password_verify($password_verif, $res_pass['password'])) {
        $conn->begin_transaction();
        try {
            $sql_h = "INSERT INTO laporan_karupam (
                        hari, tanggal, regu_jaga, jam_mulai, nama_karupam,
                        awal_dalam_napi, awal_dalam_tahan, awal_dalam_titip, awal_luar_napi, awal_luar_tahan_pn, awal_luar_tahan_pengalihan, awal_luar_tahan_rekon, awal_luar_tahan_rsu, awal_luar_tahan_dls,
                        akhir_hari, akhir_tanggal, akhir_jam, akhir_regu_penerima, akhir_keadaan,
                        akhir_dalam_napi, akhir_dalam_tahan, akhir_dalam_titip, akhir_luar_napi, akhir_luar_tahan_rs, akhir_luar_tahan_polda, akhir_luar_tahan_polres, akhir_luar_tahan_bnn, akhir_luar_tahan_polsek, akhir_luar_tahan_ditnar, akhir_luar_tahan_sidang,
                        instruksi_karutan, instruksi_kpr, info_penting
                      ) VALUES (?,?,?,?,?, ?,?,?,?,?,?,?,?,?, ?,?,?,?,?, ?,?,?,?,?,?,?,?,?,?,?, ?,?,?)"; // 33 parameter
            
            $stmt_h = $conn->prepare($sql_h);
            if (!$stmt_h) { throw new Exception("Error SQL Utama: " . $conn->error); }

            $stmt_h->bind_param("sssssiiiiiiiiisssssiiiiiiiiiiisss", 
                $_POST['hari'], $_POST['tanggal'], $regu_user, $_POST['jam_mulai'], $nama_user,
                $_POST['aw_d_napi'], $_POST['aw_d_tahan'], $_POST['aw_d_titip'], $_POST['aw_l_napi'], $_POST['aw_l_pn'], $_POST['aw_l_alih'], $_POST['aw_l_rekon'], $_POST['aw_l_rsu'], $_POST['aw_l_dls'],
                $_POST['ak_hari'], $_POST['ak_tanggal'], $_POST['ak_jam'], $_POST['ak_penerima'], $_POST['ak_keadaan'],
                $_POST['ak_d_napi'], $_POST['ak_d_tahan'], $_POST['ak_d_titip'], $_POST['ak_l_napi'], $_POST['ak_l_rs'], $_POST['ak_l_polda'], $_POST['ak_l_polres'], $_POST['ak_l_bnn'], $_POST['ak_l_polsek'], $_POST['ak_l_ditnar'], $_POST['ak_l_sidang'],
                $_POST['ins_karutan'], $_POST['ins_kpr'], $_POST['info_penting']
            );
            $stmt_h->execute();
            $lap_id = $conn->insert_id;

            // 2. Simpan Personel
            if (isset($_POST['p_nama'])) {
                $stmt_p = $conn->prepare("INSERT INTO karupam_personel (laporan_id, nama_petugas, jam_masuk, jam_pulang, tempat_tugas, ket) VALUES (?,?,?,?,?,?)");
                foreach ($_POST['p_nama'] as $key => $val) {
                    if(!empty($val)) {
                        $stmt_p->bind_param("isssss", $lap_id, $val, $_POST['p_masuk'][$key], $_POST['p_pulang'][$key], $_POST['p_tempat'][$key], $_POST['p_ket'][$key]);
                        $stmt_p->execute();
                    }
                }
            }

            // 3. Simpan Inventaris (30 Item)
            if (isset($_POST['i_nama'])) {
                $stmt_i = $conn->prepare("INSERT INTO karupam_inventaris (laporan_id, nama_barang, awal, kondisi_baik, kondisi_rusak, tambah_kurang, ket) VALUES (?,?,?,?,?,?,?)");
                foreach ($_POST['i_nama'] as $key => $val) {
                    $b = isset($_POST['i_baik'][$key]) ? 'V' : '-';
                    $r = isset($_POST['i_rusak'][$key]) ? 'V' : '-';
                    $stmt_i->bind_param("issssss", $lap_id, $val, $_POST['i_awal'][$key], $b, $r, $_POST['i_takur'][$key], $_POST['i_ket'][$key]);
                    $stmt_i->execute();
                }
            }

            // 4. Simpan Uraian
            if (isset($_POST['u_uraian'])) {
                $stmt_u = $conn->prepare("INSERT INTO karupam_uraian (laporan_id, jam_masuk, jam_keluar, uraian) VALUES (?,?,?,?)");
                foreach ($_POST['u_uraian'] as $key => $val) {
                    if(!empty($val)) {
                        $stmt_u->bind_param("isss", $lap_id, $_POST['u_masuk'][$key], $_POST['u_keluar'][$key], $val);
                        $stmt_u->execute();
                    }
                }
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Karupam Berhasil Dikirim!'); window.location.href='index';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Gagal Simpan: " . $e->getMessage() . "');</script>";
        }
    } else {
        echo "<script>alert('Autentikasi Gagal! Password Akun Salah.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Karupam - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .nav-karupam { background: #b71c1c; color: white; border-bottom: 4px solid #f57f17; }
        .card-custom { border: none; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px;}
        .card-header-custom { background-color: #b71c1c; color: white; border-radius: 10px 10px 0 0 !important; font-weight: bold; }
        .form-control-sm { border-radius: 4px; }
        .table-custom thead { background: #f8f9fa; font-size: 0.8rem; }
        input:disabled, textarea:disabled, button:disabled { background-color: #e9ecef !important; cursor: not-allowed; }
    </style>
</head>
<body>

<nav class="nav-karupam py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-outline-light btn-sm fw-bold px-3 me-3"><i class="bi bi-arrow-left"></i> KEMBALI</a>
            <span class="fw-bold fs-5 d-none d-md-inline"><i class="bi bi-star-badge-fill me-2"></i> SERAH TERIMA KARUPAM</span>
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
            <div class="badge bg-warning text-dark p-2 shadow-sm border ms-2">REGU: <?= $regu_user ?></div>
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

    <form id="formKarupam" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>
        
        <div class="card card-custom">
            <div class="card-header card-header-custom">I. AWAL MENJALANKAN TUGAS</div>
            <div class="card-body row g-3">
                <div class="col-md-3"><label class="small fw-bold text-muted">HARI *</label><input type="text" name="hari" class="form-control" value="<?= date('l') ?>" readonly required></div>
                <div class="col-md-3"><label class="small fw-bold text-muted">TANGGAL *</label><input type="date" name="tanggal" class="form-control" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>" required></div>
                <div class="col-md-3"><label class="small fw-bold text-muted">MULAI JAM *</label><input type="time" name="jam_mulai" class="form-control" value="<?= val('jam_mulai', '08:00', $draft_json) ?>" required></div>
                <div class="col-md-3"><label class="small fw-bold text-muted">KEPALA REGU</label><input type="text" class="form-control bg-light" value="<?= $nama_user ?>" readonly></div>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                <span>II. DAFTAR PETUGAS PENGAMANAN</span>
                <button type="button" class="btn btn-sm btn-light text-danger fw-bold" onclick="addRowPersonel()">+ Tambah</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered align-middle mb-0" id="tablePersonel">
                    <thead class="text-center table-light">
                        <tr>
                            <th>Nama Petugas *</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Tempat Tugas *</th><th>Ket</th><th>#</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $personels = [];
                        if(isset($draft_json['p_nama'])) {
                            foreach($draft_json['p_nama'] as $k => $nm) {
                                $personels[] = [
                                    'nama' => $nm,
                                    'jm' => $draft_json['p_masuk'][$k] ?? '',
                                    'jp' => $draft_json['p_pulang'][$k] ?? '',
                                    'pos' => $draft_json['p_tempat'][$k] ?? '',
                                    'ket' => $draft_json['p_ket'][$k] ?? ''
                                ];
                            }
                        }
                        if(empty($personels)) $personels[] = ['nama'=>'', 'jm'=>'', 'jp'=>'', 'pos'=>'', 'ket'=>''];
                        
                        foreach($personels as $p): ?>
                        <tr>
                            <td><input type="text" name="p_nama[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['nama']) ?>" required></td>
                            <td><input type="time" name="p_masuk[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['jm']) ?>"></td>
                            <td><input type="time" name="p_pulang[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['jp']) ?>"></td>
                            <td><input type="text" name="p_tempat[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['pos']) ?>" required></td>
                            <td><input type="text" name="p_ket[]" class="form-control form-control-sm" placeholder="Hadir/Cuti" value="<?= htmlspecialchars($p['ket']) ?>"></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-danger py-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header card-header-custom">III. JUMLAH PENGHUNI (HASIL APEL AWAL)</div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6 border-end">
                        <h6 class="fw-bold text-primary border-bottom pb-2">A. DI DALAM RUTAN</h6>
                        <div class="row mb-2"><label class="col-sm-4 col-form-label small">1. Narapidana</label><div class="col-sm-8"><input type="number" name="aw_d_napi" class="form-control form-control-sm" value="<?= val('aw_d_napi', 0, $draft_json) ?>" required></div></div>
                        <div class="row mb-2"><label class="col-sm-4 col-form-label small">2. Tahanan</label><div class="col-sm-8"><input type="number" name="aw_d_tahan" class="form-control form-control-sm" value="<?= val('aw_d_tahan', 0, $draft_json) ?>" required></div></div>
                        <div class="row mb-2"><label class="col-sm-4 col-form-label small">3. Titipan</label><div class="col-sm-8"><input type="number" name="aw_d_titip" class="form-control form-control-sm" value="<?= val('aw_d_titip', 0, $draft_json) ?>" required></div></div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary border-bottom pb-2">B. DI LUAR RUTAN</h6>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small">1. Narapidana</label><div class="col-sm-8"><input type="number" name="aw_l_napi" class="form-control form-control-sm" value="<?= val('aw_l_napi', 0, $draft_json) ?>" required></div></div>
                        <label class="col-form-label small fw-bold text-muted">2. Tahanan :</label>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small ps-4">a. Sidang PN</label><div class="col-sm-8"><input type="number" name="aw_l_pn" class="form-control form-control-sm" value="<?= val('aw_l_pn', 0, $draft_json) ?>"></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small ps-4">b. Pengalihan</label><div class="col-sm-8"><input type="number" name="aw_l_alih" class="form-control form-control-sm" value="<?= val('aw_l_alih', 0, $draft_json) ?>"></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small ps-4">c. Rekonstruksi</label><div class="col-sm-8"><input type="number" name="aw_l_rekon" class="form-control form-control-sm" value="<?= val('aw_l_rekon', 0, $draft_json) ?>"></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small ps-4">d. RSU</label><div class="col-sm-8"><input type="number" name="aw_l_rsu" class="form-control form-control-sm" value="<?= val('aw_l_rsu', 0, $draft_json) ?>"></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small ps-4">e. DLS</label><div class="col-sm-8"><input type="number" name="aw_l_dls" class="form-control form-control-sm" value="<?= val('aw_l_dls', 0, $draft_json) ?>"></div></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header card-header-custom">IV. BARANG INVENTARIS PENGAMANAN YANG DITERIMA</div>
            <div class="card-body p-0 table-responsive" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 13px;">
                    <thead class="text-center table-light sticky-top">
                        <tr><th rowspan="2" width="5%">No</th><th rowspan="2" width="30%">Nama Barang</th><th rowspan="2" width="10%">Awal</th><th colspan="2">Kondisi</th><th rowspan="2" width="10%">Tmb/Krg</th><th rowspan="2">Ket</th></tr>
                        <tr><th>Baik</th><th>Rusak</th></tr>
                    </thead>
                    <tbody>
                        <?php $no_i=1; foreach($daftar_barang as $k => $item): 
                            $awal = isset($draft_json['i_awal'][$k]) ? $draft_json['i_awal'][$k] : '';
                            $takur = isset($draft_json['i_takur'][$k]) ? $draft_json['i_takur'][$k] : '';
                            $ket = isset($draft_json['i_ket'][$k]) ? $draft_json['i_ket'][$k] : '';
                            
                            // Jika data draft ada, dan value nya '1' berarti di ceklis. Jika tidak ada data draft, default ceklis 'Baik'
                            $isBaik = (isset($draft_json['i_baik'][$k]) || empty($draft_json)) ? 'checked' : '';
                            $isRusak = isset($draft_json['i_rusak'][$k]) ? 'checked' : '';
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $no_i++ ?></td>
                            <td><input type="hidden" name="i_nama[]" value="<?= $item ?>"><?= $item ?></td>
                            <td><input type="text" name="i_awal[]" class="form-control form-control-sm text-center" value="<?= htmlspecialchars($awal) ?>"></td>
                            <td class="text-center"><input class="form-check-input" type="checkbox" name="i_baik[<?= $k ?>]" value="1" <?= $isBaik ?>></td>
                            <td class="text-center"><input class="form-check-input" type="checkbox" name="i_rusak[<?= $k ?>]" value="1" <?= $isRusak ?>></td>
                            <td><input type="text" name="i_takur[]" class="form-control form-control-sm" value="<?= htmlspecialchars($takur) ?>"></td>
                            <td><input type="text" name="i_ket[]" class="form-control form-control-sm" value="<?= htmlspecialchars($ket) ?>"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                <span>V. URAIAN KEGIATAN SELAMA TUGAS</span>
                <button type="button" class="btn btn-sm btn-light text-danger fw-bold" onclick="addRowUraian()">+ Tambah</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered align-middle mb-0" id="tableUraian">
                    <thead class="text-center table-light"><tr><th width="10%">M</th><th width="10%">K</th><th>Uraian Pelaksanaan *</th><th width="5%">#</th></tr></thead>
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
                        if(empty($uraians)) $uraians[] = ['masuk'=>'', 'keluar'=>'', 'uraian'=>'Tugas dan tanggung jawab pengamanan kami terima dari Regu Pengamanan sebelumnya dalam keadaan AMAN.'];
                        
                        foreach($uraians as $ur): ?>
                        <tr>
                            <td><input type="time" name="u_masuk[]" class="form-control form-control-sm" value="<?= htmlspecialchars($ur['masuk']) ?>"></td>
                            <td><input type="time" name="u_keluar[]" class="form-control form-control-sm" value="<?= htmlspecialchars($ur['keluar']) ?>"></td>
                            <td><textarea name="u_uraian[]" class="form-control form-control-sm" rows="1" required><?= htmlspecialchars($ur['uraian']) ?></textarea></td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-danger py-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-custom p-3">
            <label class="small fw-bold mb-1">INSTRUKSI KARUTAN</label><textarea name="ins_karutan" class="form-control mb-3" rows="2"><?= val('ins_karutan', '', $draft_json) ?></textarea>
            <label class="small fw-bold mb-1">INSTRUKSI KA. KPR</label><textarea name="ins_kpr" class="form-control mb-3" rows="2"><?= val('ins_kpr', '', $draft_json) ?></textarea>
            <label class="small fw-bold mb-1">INFORMASI PENTING (FORTING)</label><textarea name="info_penting" class="form-control" rows="2"><?= val('info_penting', '', $draft_json) ?></textarea>
        </div>

        <div class="card card-custom border-danger border-2">
            <div class="card-header bg-danger text-white fw-bold">AKHIR MENJALANKAN TUGAS (SERAH TERIMA)</div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-2"><label class="small fw-bold">HARI</label><input type="text" name="ak_hari" class="form-control" value="<?= val('ak_hari', '', $draft_json) ?>" required></div>
                    <div class="col-md-3"><label class="small fw-bold">TANGGAL</label><input type="date" name="ak_tanggal" class="form-control" value="<?= val('ak_tanggal', date('Y-m-d'), $draft_json) ?>" required></div>
                    <div class="col-md-2"><label class="small fw-bold">JAM</label><input type="time" name="ak_jam" class="form-control" value="<?= val('ak_jam', '', $draft_json) ?>" required></div>
                    <div class="col-md-5"><label class="small fw-bold">DISERAHKAN KEPADA REGU</label><input type="text" name="ak_penerima" class="form-control" placeholder="Contoh: REGU I (SIANG)" value="<?= val('ak_penerima', '', $draft_json) ?>" required></div>
                    <div class="col-md-12"><label class="small fw-bold">DALAM KEADAAN</label><input type="text" name="ak_keadaan" class="form-control" placeholder="Aman, Lengkap dan Terkendali" value="<?= val('ak_keadaan', '', $draft_json) ?>" required></div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6 border-end">
                        <h6 class="fw-bold text-danger border-bottom pb-2">A. DI DALAM RUTAN (AKHIR)</h6>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small">1. Narapidana</label><div class="col-sm-8"><input type="number" name="ak_d_napi" class="form-control form-control-sm" value="<?= val('ak_d_napi', 0, $draft_json) ?>" required></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small">2. Tahanan</label><div class="col-sm-8"><input type="number" name="ak_d_tahan" class="form-control form-control-sm" value="<?= val('ak_d_tahan', 0, $draft_json) ?>" required></div></div>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small">3. Titipan</label><div class="col-sm-8"><input type="number" name="ak_d_titip" class="form-control form-control-sm" value="<?= val('ak_d_titip', 0, $draft_json) ?>" required></div></div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-danger border-bottom pb-2">B. DI LUAR RUTAN (AKHIR)</h6>
                        <div class="row mb-1"><label class="col-sm-4 col-form-label small">1. Narapidana</label><div class="col-sm-8"><input type="number" name="ak_l_napi" class="form-control form-control-sm" value="<?= val('ak_l_napi', 0, $draft_json) ?>" required></div></div>
                        <label class="col-form-label small fw-bold text-muted">2. Tahanan :</label>
                        <div class="row mb-1"><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">RS</span><input type="number" name="ak_l_rs" class="form-control" value="<?= val('ak_l_rs', 0, $draft_json) ?>"></div></div><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">POLDA</span><input type="number" name="ak_l_polda" class="form-control" value="<?= val('ak_l_polda', 0, $draft_json) ?>"></div></div></div>
                        <div class="row mb-1"><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">POLRES</span><input type="number" name="ak_l_polres" class="form-control" value="<?= val('ak_l_polres', 0, $draft_json) ?>"></div></div><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">BNN</span><input type="number" name="ak_l_bnn" class="form-control" value="<?= val('ak_l_bnn', 0, $draft_json) ?>"></div></div></div>
                        <div class="row mb-1"><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">POLSEK</span><input type="number" name="ak_l_polsek" class="form-control" value="<?= val('ak_l_polsek', 0, $draft_json) ?>"></div></div><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">DITNAR</span><input type="number" name="ak_l_ditnar" class="form-control" value="<?= val('ak_l_ditnar', 0, $draft_json) ?>"></div></div></div>
                        <div class="row mb-1"><div class="col-sm-6"><div class="input-group input-group-sm"><span class="input-group-text w-50">SIDANG</span><input type="number" name="ak_l_sidang" class="form-control" value="<?= val('ak_l_sidang', 0, $draft_json) ?>"></div></div></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BLOK PASSPHRASE -->
        <div class="card card-custom p-5 text-center mb-4">
            <i class="bi bi-shield-check text-danger" style="font-size: 4rem;"></i>
            <h4 class="fw-bold mt-3 text-danger">Validasi Akhir Karupam</h4>
            <p class="text-muted">Masukkan Passphrase sebagai tanda tangan elektronik Anda.</p>

            <?php if (!$is_locked): ?>
            <div class="row justify-content-center mt-3">
                <div class="col-md-5">
                    <div class="input-group input-group-lg shadow-sm border border-danger border-2 rounded-3">
                        <input type="password" name="passphrase" id="inputPassphrase" class="form-control border-0" placeholder="Passphrase Anda..." required>
                        <button type="button" id="btnSubmitKarupam" class="btn btn-danger px-4 fw-bold">SAHKAN LENGKAP</button>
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
    
    // Serialize() akan otomatis merekam semua input, textarea, termasuk CHECKBOX (kondisi barang)
    let draftData = $('#formKarupam').serialize() + '&is_ajax_draft_sekarang=1';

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

$(document).on('change keyup', '#formKarupam input:not(#inputPassphrase), #formKarupam textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Laporan?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#b71c1c',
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
    $('#tablePersonel tbody').append(`<tr>
        <td><input type="text" name="p_nama[]" class="form-control form-control-sm" required></td>
        <td><input type="time" name="p_masuk[]" class="form-control form-control-sm"></td>
        <td><input type="time" name="p_pulang[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="p_tempat[]" class="form-control form-control-sm" required></td>
        <td><input type="text" name="p_ket[]" class="form-control form-control-sm" placeholder="Hadir/Cuti"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-danger py-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`);
    autoSave();
}
function addRowUraian() {
    $('#tableUraian tbody').append(`<tr>
        <td><input type="time" name="u_masuk[]" class="form-control form-control-sm"></td>
        <td><input type="time" name="u_keluar[]" class="form-control form-control-sm"></td>
        <td><textarea name="u_uraian[]" class="form-control form-control-sm" rows="1" required></textarea></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-danger py-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
    </tr>`);
    autoSave();
}
function removeRow(btn) { 
    $(btn).closest('tr').remove(); 
    autoSave();
}

$('#btnSubmitKarupam').on('click', function() {
    if (!$('#formKarupam')[0].checkValidity()) { 
        $('#formKarupam')[0].reportValidity(); 
        return; 
    }

    let ps = $('#inputPassphrase').val();
    if(!ps) {
        Swal.fire('Data Belum Lengkap', 'Passphrase wajib diisi untuk otorisasi laporan!', 'warning');
        return;
    }

    Swal.fire({
        title: 'Verifikasi Komandan', 
        text: 'Apakah Anda yakin mensahkan laporan Karupam ini?', 
        icon: 'question', 
        showCancelButton: true, 
        confirmButtonColor: '#b71c1c', 
        confirmButtonText: 'Ya, Kirim Laporan'
    }).then((res) => {
        if (res.isConfirmed) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: ps}).appendTo('#formKarupam');
            $('<input>').attr({type: 'hidden', name: 'simpan_karupam', value: '1'}).appendTo('#formKarupam');
            $('#formKarupam').submit();
        }
    });
});
</script>
</body>
</html>