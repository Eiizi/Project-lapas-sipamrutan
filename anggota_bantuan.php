<?php
error_reporting(0);
session_start();
require_once 'config/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================================
// 🚀 KUNCI SAKTI: LACI GLOBAL KHUSUS ANGGOTA BANTUAN
// =====================================================================
$kunci_global = 'ANGGOTA_BANTUAN_GLOBAL';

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
    
    echo "<script>window.location.href='anggota_bantuan';</script>"; 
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

// PROSES SIMPAN DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_bantuan'])) {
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
            $regu_dari  = $_POST['regu_dari'];
            $regu_ke    = $_POST['regu_ke'];
            $p2u        = $_POST['satgas_p2u'];
            $kes        = $_POST['petugas_kesehatan'];
            
            $dalam_napi    = (int)($_POST['dalam_napi'] ?? 0);
            $dalam_tahanan = (int)($_POST['dalam_tahanan'] ?? 0);
            $dalam_titipan = (int)($_POST['dalam_titipan'] ?? 0);
            $luar_napi     = (int)($_POST['luar_napi'] ?? 0);
            $luar_tahanan  = (int)($_POST['luar_tahanan'] ?? 0);
            $luar_titipan  = (int)($_POST['luar_titipan'] ?? 0);

            $sql_main = "INSERT INTO anggota_bantuan (
                            hari, tanggal, regu_dari, regu_ke, satgas_p2u, petugas_kesehatan,
                            dalam_napi, dalam_tahanan, dalam_titipan, luar_napi, luar_tahanan, luar_titipan,
                            petugas_entry, status_koma, status_kpr, status_sah
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum', 'Belum', 'Proses')";
            
            $stmt_main = $conn->prepare($sql_main);
            $stmt_main->bind_param("ssssssiiiiiis", 
                $hari, $tgl, $regu_dari, $regu_ke, $p2u, $kes,
                $dalam_napi, $dalam_tahanan, $dalam_titipan, $luar_napi, $luar_tahanan, $luar_titipan,
                $nama_user
            );
            $stmt_main->execute();
            $bantuan_id = $conn->insert_id;

            if (isset($_POST['p_nama'])) {
                $stmt_p = $conn->prepare("INSERT INTO anggota_bantuan_personel (bantuan_id, nama, nip, pangkat_golongan, kehadiran, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($_POST['p_nama'] as $k => $nama) {
                    $nip = $_POST['p_nip'][$k];
                    $pkt = $_POST['p_pangkat'][$k];
                    $khd = $_POST['p_hadir'][$k];
                    $ket = $_POST['p_ket'][$k];
                    $stmt_p->bind_param("isssss", $bantuan_id, $nama, $nip, $pkt, $khd, $ket);
                    $stmt_p->execute();
                }
            }

            if (isset($_POST['u_kegiatan'])) {
                $stmt_u = $conn->prepare("INSERT INTO anggota_bantuan_uraian (bantuan_id, jam_masuk, jam_keluar, uraian) VALUES (?, ?, ?, ?)");
                foreach ($_POST['u_kegiatan'] as $k => $uraian) {
                    if (!empty($uraian)) {
                        $jm = $_POST['u_masuk'][$k];
                        $jk = $_POST['u_keluar'][$k];
                        $stmt_u->bind_param("isss", $bantuan_id, $jm, $jk, $uraian);
                        $stmt_u->execute();
                    }
                }
            }

            // BERSIHKAN DRAFT GLOBAL KETIKA BERHASIL
            $conn->query("DELETE FROM draft_mutasi WHERE regu = '$kunci_global'");

            $conn->commit();
            echo "<script>alert('Laporan Anggota Bantuan Berhasil Dikirim!'); window.location.href='index';</script>";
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
    <title>Laporan Anggota Bantuan - SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root { --core-blue: #1a237e; --core-green: #2e7d32; --bg-body: #f4f7fa; }
        body { background-color: var(--bg-body); font-family: 'Inter', sans-serif; }
        .navbar-p2u { background: var(--core-blue); border-bottom: 5px solid #ffca28; color: white; }
        .nav-wizard .nav-link {
            background: white; border: 2px solid #eee; border-radius: 12px; color: #888;
            padding: 12px; margin-bottom: 10px; transition: 0.3s;
        }
        .nav-wizard .nav-link.active { background: var(--core-green); color: white; border-color: var(--core-green); }
        .card-form { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<nav class="navbar-p2u py-3 mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="menu_mutasi" class="btn btn-light btn-sm fw-bold me-3 shadow-sm" style="border-radius: 8px;"><i class="bi bi-arrow-left"></i> Kembali</a>
            <span class="fw-bold"><i class="bi bi-people-fill me-2"></i> LAPORAN ANGGOTA BANTUAN</span>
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

    <form id="formBantuan" method="POST">
        <fieldset <?= $is_locked ? 'disabled' : '' ?>>

        <ul class="nav nav-pills nav-wizard flex-column flex-sm-row gap-2 mb-4" id="pills-tab" role="tablist">
            <li class="nav-item flex-fill"><button class="nav-link active w-100" data-bs-toggle="pill" data-bs-target="#tab1" type="button"><b>1. Info Umum</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab2" type="button"><b>2. Personel</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab3" type="button"><b>3. Isi Rutan</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab4" type="button"><b>4. Uraian Tugas</b></button></li>
            <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="pill" data-bs-target="#tab5" type="button"><b>5. Finalisasi</b></button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab1">
                <div class="card card-form p-4">
                    <h6 class="fw-bold mb-4 text-success border-bottom pb-2">Keterangan Waktu & Regu</h6>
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
                        <div class="col-md-3">
                            <label class="small fw-bold">TANGGAL</label>
                            <input type="date" name="tanggal" class="form-control bg-light" value="<?= val('tanggal', date('Y-m-d'), $draft_json) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold">DARI REGU</label>
                            <input type="text" name="regu_dari" class="form-control bg-light" placeholder="Regu Pengamanan A" value="<?= val('regu_dari', '', $draft_json) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="small fw-bold">KEPADA REGU</label>
                            <input type="text" name="regu_ke" class="form-control bg-light" placeholder="Regu Pengamanan B" value="<?= val('regu_ke', '', $draft_json) ?>">
                        </div>
                    </div>
                    <h6 class="fw-bold mb-3 text-success border-bottom pb-2">Petugas Khusus</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="small fw-bold">SATGAS P2U</label>
                            <input type="text" name="satgas_p2u" class="form-control" placeholder="Nama Petugas P2U" value="<?= val('satgas_p2u', '', $draft_json) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">PETUGAS KESEHATAN</label>
                            <input type="text" name="petugas_kesehatan" class="form-control" placeholder="Nama Petugas Kesehatan" value="<?= val('petugas_kesehatan', '', $draft_json) ?>">
                        </div>
                    </div>
                    <div class="text-end mt-4"><button type="button" class="btn btn-dark rounded-pill px-4" onclick="switchTab('#tab2')">Lanjut Tahap 2 <i class="bi bi-arrow-right"></i></button></div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab2">
                <div class="card card-form p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                        <h6 class="fw-bold mb-0 text-success">Daftar Anggota Bantuan</h6>
                        <button type="button" class="btn btn-sm btn-success rounded-pill" onclick="addRowP()" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-plus-circle"></i> Tambah Anggota</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light text-center small fw-bold">
                                <tr><th>NAMA</th><th>NIP</th><th>PANGKAT/GOL</th><th>KEHADIRAN</th><th>KETERANGAN</th><th width="50">#</th></tr>
                            </thead>
                            <tbody id="bodyP">
                                <?php 
                                $personels = [];
                                if(isset($draft_json['p_nama'])) {
                                    foreach($draft_json['p_nama'] as $k => $nm) {
                                        $personels[] = [
                                            'nama' => $nm,
                                            'nip' => $draft_json['p_nip'][$k] ?? '',
                                            'pangkat' => $draft_json['p_pangkat'][$k] ?? '',
                                            'hadir' => $draft_json['p_hadir'][$k] ?? 'Hadir',
                                            'ket' => $draft_json['p_ket'][$k] ?? ''
                                        ];
                                    }
                                }
                                if(empty($personels)) $personels[] = ['nama'=>'', 'nip'=>'', 'pangkat'=>'', 'hadir'=>'Hadir', 'ket'=>''];
                                
                                foreach($personels as $p): ?>
                                <tr>
                                    <td><input type="text" name="p_nama[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['nama']) ?>" required></td>
                                    <td><input type="text" name="p_nip[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['nip']) ?>"></td>
                                    <td><input type="text" name="p_pangkat[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['pangkat']) ?>"></td>
                                    <td>
                                        <select name="p_hadir[]" class="form-select form-select-sm">
                                            <option value="Hadir" <?= $p['hadir']=='Hadir' ? 'selected' : '' ?>>Hadir</option>
                                            <option value="Izin" <?= $p['hadir']=='Izin' ? 'selected' : '' ?>>Izin</option>
                                            <option value="Sakit" <?= $p['hadir']=='Sakit' ? 'selected' : '' ?>>Sakit</option>
                                            <option value="TK" <?= $p['hadir']=='TK' ? 'selected' : '' ?>>Tanpa Keterangan</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="p_ket[]" class="form-control form-control-sm" value="<?= htmlspecialchars($p['ket']) ?>"></td>
                                    <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button></td>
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
                    <h6 class="fw-bold mb-4 text-success border-bottom pb-2">Kekuatan Isi Rutan</h6>
                    <div class="row g-4">
                        <div class="col-md-6 border-end">
                            <h6 class="small fw-bold text-center bg-light p-2 rounded">DIDALAM RUTAN</h6>
                            <div class="mb-3"><label class="small fw-bold">NARAPIDANA</label><input type="number" name="dalam_napi" class="form-control" value="<?= val('dalam_napi', '', $draft_json) ?>"></div>
                            <div class="mb-3"><label class="small fw-bold">TAHANAN</label><input type="number" name="dalam_tahanan" class="form-control" value="<?= val('dalam_tahanan', '', $draft_json) ?>"></div>
                            <div class="mb-3"><label class="small fw-bold">TITIPAN</label><input type="number" name="dalam_titipan" class="form-control" value="<?= val('dalam_titipan', '', $draft_json) ?>"></div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="small fw-bold text-center bg-light p-2 rounded">DILUAR RUTAN</h6>
                            <div class="mb-3"><label class="small fw-bold">NARAPIDANA</label><input type="number" name="luar_napi" class="form-control" value="<?= val('luar_napi', '', $draft_json) ?>"></div>
                            <div class="mb-3"><label class="small fw-bold">TAHANAN</label><input type="number" name="luar_tahanan" class="form-control" value="<?= val('luar_tahanan', '', $draft_json) ?>"></div>
                            <div class="mb-3"><label class="small fw-bold">TITIPAN</label><input type="number" name="luar_titipan" class="form-control" value="<?= val('luar_titipan', '', $draft_json) ?>"></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab2')">Kembali</button>
                        <button type="button" class="btn btn-dark rounded-pill px-4" onclick="switchTab('#tab4')">Lanjut Tahap 4 <i class="bi bi-arrow-right"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab4">
                <div class="card card-form p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                        <h6 class="fw-bold mb-0 text-success">Situasi Pelaksanaan Tugas</h6>
                        <button type="button" class="btn btn-sm btn-success rounded-pill" onclick="addRowU()" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-plus-circle"></i> Tambah Baris</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light text-center small fw-bold">
                                <tr><th width="120">MASUK</th><th width="120">KELUAR</th><th>URAIAN TUGAS / KEGIATAN</th><th width="50">#</th></tr>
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
                                    <td><input type="time" name="u_masuk[]" class="form-control" value="<?= htmlspecialchars($ur['masuk']) ?>"></td>
                                    <td><input type="time" name="u_keluar[]" class="form-control" value="<?= htmlspecialchars($ur['keluar']) ?>"></td>
                                    <td><input type="text" name="u_kegiatan[]" class="form-control" placeholder="Contoh: Piket hadir melaksanakan tugas..." value="<?= htmlspecialchars($ur['uraian']) ?>"></td>
                                    <td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest('tr').remove(); autoSave();" <?= $is_locked ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab3')">Kembali</button>
                        <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="switchTab('#tab5')">Finalisasi Laporan <i class="bi bi-shield-check"></i></button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab5">
                <div class="card card-form p-5 text-center">
                    <i class="bi bi-patch-check-fill text-success" style="font-size: 5rem;"></i>
                    <h4 class="fw-bold mt-3">Validasi Akhir Laporan</h4>
                    <p class="text-muted">Masukkan Passphrase sebagai tanda tangan elektronik Anda.</p>
                    
                    <?php if (!$is_locked): ?>
                    <div class="row justify-content-center mt-4">
                        <div class="col-md-5">
                            <div class="input-group input-group-lg shadow-sm border border-success border-2 rounded-3">
                                <input type="password" name="passphrase" class="form-control border-0" placeholder="Passphrase Anda..." required>
                                <button type="button" id="btnKirim" class="btn btn-success px-4 fw-bold">SAHKAN</button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-5 text-start"><button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="switchTab('#tab4')">Cek Ulang Uraian</button></div>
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
    $('#formBantuan').find('input, select, textarea').not('[type="hidden"]').each(function() {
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

    $('#formBantuan').find('input[type="hidden"]').each(function() {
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

$(document).on('change keyup', '#formBantuan input, #formBantuan select, #formBantuan textarea', function() {
    clearTimeout(window.saveTimeout);
    window.saveTimeout = setTimeout(autoSave, 1000);
});

function ambilAlihPaksa() {
    Swal.fire({
        title: 'Ambil Alih Formulir Lintas Regu?',
        text: "Anda akan melanjutkan ketikan dari rekan Anda. Lanjutkan?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2e7d32',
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

function switchTab(target) {
    var trg = document.querySelector('button[data-bs-target="' + target + '"]');
    bootstrap.Tab.getOrCreateInstance(trg).show();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function addRowP() {
    $('#bodyP').append('<tr><td><input type="text" name="p_nama[]" class="form-control form-control-sm" required></td><td><input type="text" name="p_nip[]" class="form-control form-control-sm"></td><td><input type="text" name="p_pangkat[]" class="form-control form-control-sm"></td><td><select name="p_hadir[]" class="form-select form-select-sm"><option value="Hadir">Hadir</option><option value="Izin">Izin</option><option value="Sakit">Sakit</option><option value="TK">Tanpa Keterangan</option></select></td><td><input type="text" name="p_ket[]" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest(\'tr\').remove(); autoSave();"><i class="bi bi-trash"></i></button></td></tr>');
    autoSave();
}

function addRowU() {
    $('#bodyU').append('<tr><td><input type="time" name="u_masuk[]" class="form-control"></td><td><input type="time" name="u_keluar[]" class="form-control"></td><td><input type="text" name="u_kegiatan[]" class="form-control"></td><td><button type="button" class="btn btn-sm text-danger" onclick="$(this).closest(\'tr\').remove(); autoSave();"><i class="bi bi-trash"></i></button></td></tr>');
    autoSave();
}

$('#btnKirim').on('click', function() {
    let isValid = true;
    $('#formBantuan').find('input[type="text"], input[type="number"], input[type="time"]').not('[readonly]').each(function() {
        let namaAtribut = $(this).attr('name');
        let bolehKosong = ['p_ket[]', 'u_keluar[]']; 

        if (namaAtribut && !bolehKosong.includes(namaAtribut)) {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('is-invalid border-danger border-2');
            } else {
                $(this).removeClass('is-invalid border-danger border-2');
            }
        }
    });

    if (!isValid) {
        Swal.fire({ icon: 'warning', title: 'Tunggu Dulu!', text: 'Masih ada kolom wajib yang kosong (berwarna merah).', confirmButtonColor: '#2e7d32' });
        return false;
    }

    Swal.fire({
        title: 'Konfirmasi Kirim', text: 'Masukkan Password Login untuk keamanan final:', input: 'password', showCancelButton: true, confirmButtonColor: '#2e7d32', confirmButtonText: 'Kirim Sekarang'
    }).then((res) => {
        if(res.isConfirmed && res.value) {
            $('<input>').attr({type: 'hidden', name: 'password_verifikasi_final', value: res.value}).appendTo('#formBantuan');
            $('<input>').attr({type: 'hidden', name: 'simpan_bantuan', value: '1'}).appendTo('#formBantuan');
            $('#formBantuan').submit();
        }
    });
});
</script>
</body>
</html>