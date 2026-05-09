<?php
session_start();
require_once 'config/koneksi.php';
require_once 'phpqrcode/qrlib.php'; 

if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silahkan login terlebih dahulu'); window.location='login';</script>";
    exit();
}

$id_laporan = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_laporan']) ? intval($_POST['id_laporan']) : 0);

if ($id_laporan <= 0) {
    echo "<script>alert('ID Laporan tidak valid'); window.location='rekap_laporan?type=p2u';</script>";
    exit();
}

// 1. AMBIL DATA UTAMA BUKU MUTASI
$stmt_utama = $conn->prepare("SELECT * FROM buku_mutasi WHERE id = ?");
$stmt_utama->bind_param("i", $id_laporan);
$stmt_utama->execute();
$data = $stmt_utama->get_result()->fetch_assoc();

if (!$data) {
    echo "<script>alert('Data mutasi tidak ditemukan!'); window.location='rekap_laporan?type=p2u';</script>";
    exit();
}

// =========================================================================
// LOGIKA VERIFIKASI BERJENJANG (Komandan -> KPR -> Karutan)
// =========================================================================
// FIX: Memasukkan role "Petugas" agar akun Penjaga biasa bisa verifikasi terima
$valid_roles = [
    'Petugas P2U'            => ['status' => 'status_koma',    'nama_kolom' => 'nama_pengesah_koma'],
    'Satgas P2U'             => ['status' => 'status_koma',    'nama_kolom' => 'nama_pengesah_koma'],
    'P2U'                    => ['status' => 'status_koma',    'nama_kolom' => 'nama_pengesah_koma'],
    'Anggota Jaga'           => ['status' => 'status_koma',    'nama_kolom' => 'nama_pengesah_koma'],
    'Petugas'                => ['status' => 'status_koma',    'nama_kolom' => 'nama_pengesah_koma'], // <--- DITAMBAHKAN
    'KPR'                    => ['status' => 'status_kpr',     'nama_kolom' => 'nama_pengesah_kpr'],
    'Ka. KPR'                => ['status' => 'status_kpr',     'nama_kolom' => 'nama_pengesah_kpr'],
    'Karutan'                => ['status' => 'status_karutan', 'nama_kolom' => 'nama_pengesah_karutan'],
    'Ka. Rutan'              => ['status' => 'status_karutan', 'nama_kolom' => 'nama_pengesah_karutan']
];

if (isset($_POST['verifikasi_laporan'])) {
    $role_session = $_SESSION['role'];
    if(isset($valid_roles[$role_session])) {
        $my_role_map  = $valid_roles[$role_session];
        $kolom_status = $my_role_map['status'];
        $kolom_nama   = $my_role_map['nama_kolom'];

        $pass_input = $_POST['passphrase']; 
        $password_akun_input = $_POST['password_verifikasi_final'] ?? '';
        
        $stmt_user = $conn->prepare("SELECT password, passphrase_verif FROM users WHERE id = ?");
        $stmt_user->bind_param("i", $_SESSION['id']);
        $stmt_user->execute();
        $u_data = $stmt_user->get_result()->fetch_assoc();

        if (password_verify($pass_input, $u_data['passphrase_verif']) && password_verify($password_akun_input, $u_data['password'])) {
            $stmt_upd = $conn->prepare("UPDATE buku_mutasi SET $kolom_status = 'Terverifikasi', $kolom_nama = ? WHERE id = ?");
            $stmt_upd->bind_param("si", $_SESSION['nama'], $id_laporan);
            
            if ($stmt_upd->execute()) {
                if ($role_session == 'Karutan' || $role_session == 'Ka. Rutan') {
                    $conn->query("UPDATE buku_mutasi SET status_sah = 'Sah', status_karutan = 'Sah' WHERE id = $id_laporan");
                }
                echo "<script>alert('Laporan Mutasi Berhasil Disahkan!'); window.location='verifikasi_laporan?id=$id_laporan';</script>";
                exit();
            }
        } else {
            echo "<script>alert('Passphrase atau Password Akun Salah!');</script>";
        }
    }
}

// =========================================================================
// PERSIAPAN QR CODE & PENARIKAN NAMA PEJABAT
// =========================================================================
$tempDir = "temp_qrcode/";
if (!file_exists($tempDir)) mkdir($tempDir, 0775, true);

function get_verification_qr($data, $role_label, $key, $tempDir) {
    if (isset($data[$key]) && ($data[$key] == 'Terverifikasi' || $data[$key] == 'Sah')) {
        $qrContent = "SAH\nMutasi P2U\n$role_label\nID: " . $data['id'];
        $filePath = $tempDir . 'QR_P2U_' . $data['id'] . '_' . $key . '.png';
        if (!file_exists($filePath)) QRcode::png($qrContent, $filePath, QR_ECLEVEL_L, 3);
        return $filePath;
    }
    return null;
}

function getPejabatDetail($conn, $role_name) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE role LIKE ? LIMIT 1");
    $search_role = "%" . $role_name . "%";
    $stmt->bind_param("s", $search_role);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) { return $res->fetch_assoc()['nama_lengkap']; }
    return 'PEJABAT BERWENANG';
}

if (!function_exists('getNipByName')) {
    function getNipByName($conn, $nama) {
        if (empty($nama) || $nama == '==========================' || $nama == 'MENUNGGU...') return '........................';
        $stmt = $conn->prepare("SELECT nip FROM users WHERE nama_lengkap = ? LIMIT 1");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $res = $stmt->get_result();
        return ($res->num_rows > 0) ? ($res->fetch_assoc()['nip'] ?: '........................') : '........................';
    }
}

$nama_pelapor = $data['petugas_nama'] ?? 'PETUGAS ENTRY'; 
$nama_koma    = !empty($data['nama_pengesah_koma']) ? $data['nama_pengesah_koma'] : (($data['status_koma'] == 'Terverifikasi' || $data['status_koma'] == 'Sah') ? getPejabatDetail($conn, 'Komandan') : '==========================');
$nama_kpr     = !empty($data['nama_pengesah_kpr']) ? $data['nama_pengesah_kpr'] : (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') ? getPejabatDetail($conn, 'KPR') : '==========================');
$nama_karutan = !empty($data['nama_pengesah_karutan']) ? $data['nama_pengesah_karutan'] : (($data['status_karutan'] == 'Terverifikasi' || $data['status_karutan'] == 'Sah') ? getPejabatDetail($conn, 'Karutan') : '==========================');

$nip_pelapor = getNipByName($conn, $nama_pelapor);
$nip_koma    = getNipByName($conn, $nama_koma);
$nip_kpr     = getNipByName($conn, $nama_kpr);
$nip_karutan = getNipByName($conn, $nama_karutan);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="uploads/url.jpg">
    <title>Review Mutasi P2U ID <?= $id_laporan ?> | SIPAMRUTAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #525659; font-family: 'Times New Roman', serif; }
        .paper { background: white; width: 210mm; min-height: 297mm; padding: 12mm 15mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        .table-laporan { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 15px; }
        .table-laporan th, .table-laporan td { border: 1px solid black; padding: 5px; }
        .table-laporan th { background-color: #e9ecef; text-align: center; }
        .stamp-box { text-align: center; font-size: 12px; display: flex; flex-direction: column; justify-content: space-between; height: 160px; }
        .wbp-box { font-size: 13px; line-height: 1.5; page-break-inside: avoid; break-inside: avoid; }
        .box-info { border: 1px solid black; padding: 8px; font-size: 12px; min-height: 50px; margin-bottom: 10px; page-break-inside: avoid; break-inside: avoid; }
        @media print { body { background: none; } .paper { margin: 0; padding: 10mm; box-shadow: none; border: none; width: 100%; } .d-print-none { display: none !important; } }
    </style>
</head>
<body>

<div class="container d-print-none py-3 text-center">
    <div class="btn-group shadow">
        <button onclick="window.history.back()" class="btn text-white fw-bold" style="background-color: #0d47a1;">Kembali</button>
        <button onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
    </div>
</div>

<div class="paper">
    <h5 class="text-center fw-bold mb-0">LAPORAN SERAH TERIMA SATGAS P2U</h5>
    <h6 class="text-center fw-bold text-decoration-underline mb-3">AWAL MENJALANKAN TUGAS</h6>

    <div style="font-size: 13px; text-align: justify; line-height: 1.6;" class="mb-3">
        Pada hari ini <b><?= htmlspecialchars($data['hari'] ?? '') ?></b> tanggal <b><?= date('d F Y', strtotime($data['tanggal'])) ?></b> mulai jam <b><?= htmlspecialchars($data['jam_mulai'] ?? '') ?></b> s/d <b><?= htmlspecialchars($data['jam_akhir'] ?? '') ?></b> WIT, kami SATGAS P2U melaksanakan tugas pengamanan pada Rutan Kelas IIA Ambon khususnya Pintu Utama (Portir) dengan hasil yang tertera di bawah ini:
    </div>

    <!-- 1. TABEL PERSONEL -->
    <div class="fw-bold text-center" style="font-size: 12px;">DAFTAR NAMA SATGAS P2U</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th rowspan="2" width="5%">NO</th>
                <th rowspan="2" width="30%">NAMA</th>
                <th colspan="2">MASUK</th>
                <th colspan="2">PULANG</th>
                <th rowspan="2" width="20%">KETERANGAN</th>
            </tr>
            <tr>
                <th width="10%">JAM</th><th width="10%">PARAF</th>
                <th width="10%">JAM</th><th width="10%">PARAF</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_p = $conn->prepare("SELECT * FROM mutasi_personel WHERE mutasi_id = ?");
            $stmt_p->bind_param("i", $id_laporan);
            $stmt_p->execute();
            $res_p = $stmt_p->get_result();
            if ($res_p->num_rows > 0) {
                $no = 1;
                while($p = $res_p->fetch_assoc()) {
                    echo "<tr>
                            <td class='text-center'>{$no}</td>
                            <td>" . htmlspecialchars($p['nama_personel']) . "</td>
                            <td class='text-center'>" . htmlspecialchars($p['jam_masuk']) . "</td><td class='text-center'><i class='bi bi-check-lg'></i></td>
                            <td class='text-center'>" . htmlspecialchars($p['jam_pulang']) . "</td><td class='text-center'><i class='bi bi-check-lg'></i></td>
                            <td class='text-center'>" . htmlspecialchars($p['keterangan'] ?? 'Hadir') . "</td>
                          </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='7' class='text-center text-muted'>Tidak ada data personel</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <!-- 2. TABEL INVENTARIS -->
    <div class="fw-bold text-center mt-3" style="font-size: 12px;">DAFTAR BARANG INVENTARIS</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th width="5%">NO</th>
                <th width="35%">NAMA BARANG</th>
                <th width="15%">JUMLAH (Std)</th>
                <th width="10%">BAIK</th>
                <th width="10%">RUSAK</th>
                <th width="25%">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_i = $conn->prepare("SELECT i.*, m.nama_barang, m.jumlah_default FROM mutasi_inventaris i JOIN master_inventaris m ON i.barang_id = m.id WHERE i.mutasi_id = ?");
            $stmt_i->bind_param("i", $id_laporan);
            $stmt_i->execute();
            $res_i = $stmt_i->get_result();
            if ($res_i->num_rows > 0) {
                $no = 1;
                while($i = $res_i->fetch_assoc()) {
                    $ck_baik = ($i['status'] == 'Baik') ? "<i class='bi bi-check-lg fw-bold'></i>" : "";
                    $ck_rusak = ($i['status'] == 'Rusak') ? "<i class='bi bi-check-lg fw-bold'></i>" : "";
                    echo "<tr>
                            <td class='text-center'>{$no}</td>
                            <td>" . htmlspecialchars($i['nama_barang']) . "</td>
                            <td class='text-center'>" . htmlspecialchars($i['jumlah_default']) . "</td>
                            <td class='text-center'>{$ck_baik}</td>
                            <td class='text-center'>{$ck_rusak}</td>
                            <td class='text-center'>" . htmlspecialchars($i['keterangan'] ?? '-') . "</td>
                          </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='6' class='text-center text-muted'>Tidak ada rincian barang inventaris</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <!-- 3. TABEL URAIAN KEGIATAN -->
    <div class="fw-bold text-center mt-3" style="font-size: 12px;">URAIAN KEGIATAN SELAMA TUGAS (JAM <?= htmlspecialchars($data['jam_mulai']) ?> s/d <?= htmlspecialchars($data['jam_akhir']) ?> WIT)</div>
    <table class="table-laporan">
        <thead>
            <tr>
                <th colspan="2" width="15%">JAM</th>
                <th rowspan="2" width="85%">RINCIAN PELAKSANAAN KEGIATAN TUGAS</th>
            </tr>
            <tr>
                <th width="7%">Mulai</th>
                <th width="7%">Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_k = $conn->prepare("SELECT * FROM mutasi_kegiatan WHERE mutasi_id = ? ORDER BY jam_mulai ASC, id ASC");
            $stmt_k->bind_param("i", $id_laporan);
            $stmt_k->execute();
            $res_k = $stmt_k->get_result();
            if ($res_k->num_rows > 0) {
                while($k = $res_k->fetch_assoc()) {
                    $jam_a = (!empty($k['jam_akhir']) && $k['jam_akhir'] != '00:00') ? htmlspecialchars($k['jam_akhir']) : '-';
                    $jam_m = (!empty($k['jam_mulai']) && $k['jam_mulai'] != '00:00') ? htmlspecialchars($k['jam_mulai']) : '-';
                    
                    echo "<tr>
                            <td class='text-center'>{$jam_m}</td>
                            <td class='text-center'>{$jam_a}</td>
                            <td>" . nl2br(htmlspecialchars($k['uraian_kegiatan'])) . "</td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='3' class='text-center text-muted'>Tidak ada uraian kegiatan</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <!-- 4. CATATAN TAMBAHAN (INFO & INSTRUKSI) -->
    <div class="row g-2 mt-3">
        <div class="col-12">
            <div class="box-info"><b>Informasi Penting:</b><br><?= nl2br(htmlspecialchars($data['informasi_penting'] ?? 'Nihil')) ?></div>
        </div>
        <div class="col-12">
            <div class="box-info"><b>Instruksi Pimpinan:</b><br><?= nl2br(htmlspecialchars($data['instruksi_pimpinan'] ?? 'Nihil')) ?></div>
        </div>
        <div class="col-12">
            <div class="box-info"><b>Instruksi Lainnya:</b><br><?= nl2br(htmlspecialchars($data['instruksi_lainnya'] ?? 'Nihil')) ?></div>
        </div>
    </div>

    <!-- 5. KEKUATAN PENGHUNI -->
    <div class="wbp-box mt-3 d-flex justify-content-between px-3 border border-dark p-2">
        <?php 
        $dalam_total = ($data['dalam_napi']??0) + ($data['dalam_tahanan']??0) + ($data['dalam_titipan']??0);
        $luar_total = ($data['luar_napi']??0) + ($data['luar_tahanan']??0) + ($data['luar_titipan']??0);
        ?>
        <div>
            <b><u>Di Dalam Rutan:</u></b><br>
            Narapidana &nbsp;&nbsp;&nbsp;= <?= $data['dalam_napi'] ?? 0 ?> Orang<br>
            Tahanan &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $data['dalam_tahanan'] ?? 0 ?> Orang<br>
            Titipan &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $data['dalam_titipan'] ?? 0 ?> Orang<br>
            <b>Jumlah &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $dalam_total ?> Orang</b>
        </div>
        <div>
            <b><u>Di Luar Rutan:</u></b><br>
            Narapidana &nbsp;&nbsp;&nbsp;= <?= $data['luar_napi'] ?? 0 ?> Orang<br>
            Tahanan &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $data['luar_tahanan'] ?? 0 ?> Orang<br>
            Titipan &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $data['luar_titipan'] ?? 0 ?> Orang<br>
            <b>Jumlah &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;= <?= $luar_total ?> Orang</b>
        </div>
    </div>

    <div style="font-size: 13px; text-align: justify; line-height: 1.6;" class="mt-3 mb-4">
        Demikian Berita Acara serah terima tugas SATGAS P2U ini dibuat menurut keadaan yang sebenarnya dan dapat dipertanggung jawabkan.
    </div>

   
   <!-- 6. TANDA TANGAN FORMAT 2x2  -->
    <div class="row mt-5" style="page-break-inside: avoid;">
      
        <!-- KIRI ATAS: Yang Menerima (Regu Pengganti) -->
        <div class="col-6 text-center mb-4">
            <div class="stamp-box border-0">
                <span style="font-size: 13px;">Yang Menerima<br><b>SATGAS P2U</b></span>
                <div class="my-3">
                    <?php $qr_koma = get_verification_qr($data, 'Satgas P2U', 'status_koma', $tempDir); ?>
                    <?php if($qr_koma): ?> <img src="<?= $qr_koma ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><u><?= $nama_koma == '==========================' ? '.......................................................' : strtoupper($nama_koma) ?></u></b><br>
                    <span style="font-size: 12px;">NIP. <?= $nip_koma ?></span>
                </div>
            </div>
        </div>

        <!-- KANAN ATAS: Yang Menyerahkan (Pembuat Laporan) -->
        <div class="col-6 text-center mb-4">
            <div class="stamp-box border-0">
                <span style="font-size: 13px;">Yang Menyerahkan<br><b>SATGAS P2U</b></span>
                <div class="my-3">
                    <i class="bi bi-qr-code text-primary" style="font-size: 3rem;"></i><br>
                    <span class="text-primary fw-bold" style="font-size: 9px;">DIGITAL SIGNED</span>
                </div>
                <div>
                    <b><u><?= strtoupper($nama_pelapor) ?></u></b><br>
                    <span style="font-size: 12px;">NIP. <?= $nip_pelapor ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3" style="page-break-inside: avoid;">
        <!-- KIRI BAWAH: Kepala Rutan -->
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <span style="font-size: 13px;">Mengetahui / Disahkan<br><b>KEPALA RUTAN</b></span>
                <div class="my-3">
                    <?php $qr_krt = get_verification_qr($data, 'Karutan', 'status_karutan', $tempDir); ?>
                    <?php if($qr_krt): ?> <img src="<?= $qr_krt ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><u><?= $nama_karutan == '==========================' ? '.......................................................' : strtoupper($nama_karutan) ?></u></b><br>
                    <span style="font-size: 12px;">NIP. <?= $nip_karutan ?></span>
                </div>
            </div>
        </div>

        <!-- KANAN BAWAH: Ka. KPR -->
        <div class="col-6 text-center">
            <div class="stamp-box border-0">
                <span style="font-size: 13px;">Diteliti / Diperiksa oleh<br><b>Ka. KPR</b></span>
                <div class="my-3">
                    <?php $qr_kpr = get_verification_qr($data, 'Ka. KPR', 'status_kpr', $tempDir); ?>
                    <?php if($qr_kpr): ?> <img src="<?= $qr_kpr ?>" width="75">
                    <?php else: ?> <div class="text-muted py-4">MENUNGGU...</div> <?php endif; ?>
                </div>
                <div>
                    <b><u><?= $nama_kpr == '==========================' ? '.......................................................' : strtoupper($nama_kpr) ?></u></b><br>
                    <span style="font-size: 12px;">NIP. <?= $nip_kpr ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- FORM OTORISASI BERJENJANG -->
    <?php 
    $role_session = $_SESSION['role'] ?? '';
    $tampil_form = false;
    $pesan_blokir = ""; // Variabel untuk Pembatasan Vision

    // FIX: Memasukkan role "Petugas" di sini juga
    $role_p2u = ['Petugas P2U', 'P2U', 'Satgas P2U', 'Anggota Jaga', 'Petugas'];
    $role_kpr = ['KPR', 'Ka. KPR', 'Kepala KPR'];
    $role_karutan = ['Karutan', 'Ka. Rutan', 'Kepala Rutan'];

    // LOGIKA PEMBATASAN VISION (ANTI-SELF SIGN) - KHUSUS UNTUK YANG BUTUH PENYERAH & PENERIMA (2 ORANG)
    if (in_array($role_session, $role_p2u)) {
        if ($data['status_koma'] == 'Belum') {
            if ($data['petugas_nama'] == $_SESSION['nama']) {
                // JIKA DIA ADALAH PEMBUAT LAPORAN (PENYERAH) -> BLOKIR FORM VERIFIKASINYA
                $pesan_blokir = "Anda adalah Petugas Penyerah. Anda tidak bisa mengesahkan laporan ini. Silakan tunggu Regu Penerima untuk melakukan validasi serah terima.";
            } else {
                // JIKA DIA BUKAN PEMBUAT (PENERIMA / REGU LAIN) -> TAMPILKAN FORM
                $tampil_form = true;
            }
        }
    } else if (in_array($role_session, $role_kpr)) {
        if (($data['status_koma'] == 'Terverifikasi' || $data['status_koma'] == 'Sah') && $data['status_kpr'] == 'Belum') $tampil_form = true;
    } else if (in_array($role_session, $role_karutan)) {
        if (($data['status_kpr'] == 'Terverifikasi' || $data['status_kpr'] == 'Sah') && ($data['status_karutan'] == 'Belum' || $data['status_karutan'] == '')) $tampil_form = true;
    }
    ?>

    <?php if ($pesan_blokir != ""): ?>
    <div class="mt-5 p-4 border-top border-warning border-3 bg-warning bg-opacity-10 rounded d-print-none shadow-sm text-center">
        <h6 class="fw-bold text-warning"><i class="bi bi-hourglass-split me-2"></i>MENUNGGU PENERIMA</h6>
        <p class="mb-0 text-muted"><?= $pesan_blokir ?></p>
    </div>
    <?php endif; ?>

    <?php if ($tampil_form): ?>
    <div class="mt-5 p-4 border-top border-primary border-3 bg-primary bg-opacity-10 rounded d-print-none shadow-sm text-center">
        <form action="" method="POST" id="formVerifikasiLaporan">
            <h6 class="fw-bold mb-2 text-primary"><i class="bi bi-shield-lock-fill me-2"></i>OTORISASI SERAH TERIMA P2U</h6>
            <p class="small text-muted mb-3">Masukkan Passphrase Anda untuk menerima dan mensahkan laporan ini.</p>
            <input type="hidden" name="id_laporan" value="<?= $id_laporan ?>">
            <input type="hidden" name="verifikasi_laporan" value="1">
            <div class="input-group justify-content-center" style="max-width: 500px; margin: 0 auto;">
                <input type="password" name="passphrase" id="passphraseField" class="form-control border-primary" placeholder="Ketik Passphrase Anda..." required>
                <button type="button" id="btnVerifikasi" class="btn btn-primary fw-bold"><i class="bi bi-check-circle me-1"></i> SAHKAN B.A.P</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('btnVerifikasi')?.addEventListener('click', function() {
    let ps = document.getElementById('passphraseField').value;
    if(!ps) return Swal.fire('Error', 'Passphrase wajib diisi!', 'error');

    Swal.fire({
        title: 'Validasi Ganda', 
        text: 'Masukkan Password Akun Anda untuk konfirmasi akhir:', 
        input: 'password', 
        showCancelButton: true, 
        confirmButtonColor: '#0d47a1', 
        confirmButtonText: 'Sahkan B.A.P',
        preConfirm: (pwd) => { if (!pwd) Swal.showValidationMessage('Password Akun wajib diisi!'); return pwd; }
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.getElementById('formVerifikasiLaporan');
            const i = document.createElement('input'); 
            i.type = 'hidden'; 
            i.name = 'password_verifikasi_final'; 
            i.value = result.value;
            f.appendChild(i); 
            f.submit();
        }
    });
});
</script>
</body>
</html>