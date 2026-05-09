<?php
require_once 'vendor/autoload.php'; 
require_once 'phpqrcode/qrlib.php'; 

use Dompdf\Dompdf;
require_once 'config/koneksi.php';

if (!isset($_GET['id'])) die("ID laporan tidak ditemukan.");
$id = (int)$_GET['id'];
$query = "SELECT m.*, u.nama_lengkap as nama_pimpinan, u.regu as regu_pimpinan 
          FROM buku_mutasi m 
          LEFT JOIN users u ON m.disahkan_oleh = u.id 
          WHERE m.id = $id"; 
$mutasi = $conn->query($query)->fetch_assoc();

if (!$mutasi) die("Data laporan tidak ditemukan.");
$path = 'temp_qr/';
if (!file_exists($path)) mkdir($path, 0777, true);
$file_pelapor = $path . 'qr_p_' . $id . '.png';
$isi_pelapor = "Dilaporkan oleh: " . $mutasi['petugas_nama'] . " pada " . $mutasi['tanggal'];
QRcode::png($isi_pelapor, $file_pelapor, QR_ECLEVEL_L, 3);
$base64_pelapor = 'data:image/png;base64,' . base64_encode(file_get_contents($file_pelapor));
$ttd_pimpinan = "";
if ($mutasi['status_sah'] == 'Sah') {
    $file_sah = $path . 'qr_s_' . $id . '.png';
    $isi_sah = "Laporan SAH. Disahkan oleh: " . $mutasi['nama_pimpinan'] . " pada " . $mutasi['tgl_sah'];
    QRcode::png($isi_sah, $file_sah, QR_ECLEVEL_L, 3);
    $base64_sah = 'data:image/png;base64,' . base64_encode(file_get_contents($file_sah));
    
    $ttd_pimpinan = '<img src="'.$base64_sah.'" width="75"><br>
                     <b>'.$mutasi['nama_pimpinan'].'</b><br>
                     <small>Regu: '.$mutasi['regu_pimpinan'].'</small>';
} else {
    $ttd_pimpinan = '<br><br><br><b style="color:red;">BELUM DISAHKAN</b>';
}

$html = '
<style>
    body { font-family: Arial, sans-serif; font-size: 11px; }
    .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #000; padding: 6px; text-align: left; }
    .no-border td { border: none; text-align: center; }
</style>

<div class="header">
    <h2 style="margin:0;">LAPORAN MUTASI HARIAN</h2>
    <p style="margin:0;">RUMAH TAHANAN NEGARA KELAS IIA AMBON</p>
</div>

<p>Tanggal: <b>'.date('d/m/Y', strtotime($mutasi['tanggal'])).'</b> | Petugas: <b>'.$mutasi['petugas_nama'].'</b></p>

<table>
    <tr style="background:#f2f2f2;">
        <th>Keterangan Tugas</th>
        <th>Status Pengesahan</th>
    </tr>
    <tr>
        <td>'.$mutasi['keterangan_petugas'].'</td>
        <td>'.$mutasi['status_sah'].' ('.$mutasi['tgl_sah'].')</td>
    </tr>
</table>

<br><br>
<table class="no-border">
    <tr>
        <td width="50%">
            Petugas Pelapor,<br>
            <img src="'.$base64_pelapor.'" width="75"><br>
            <b>'.$mutasi['petugas_nama'].'</b>
        </td>
        <td width="50%">
            Mengesahkan,<br>
            Ka. KPR / Karutan<br>
            '.$ttd_pimpinan.'
        </td>
    </tr>
</table>';

// Eksekusi Dompdf
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Hapus file QR sementara agar tidak memenuhi hosting
unlink($file_pelapor);
if(isset($file_sah)) unlink($file_sah);

$dompdf->stream("Laporan_Mutasi_".$id.".pdf", ["Attachment" => false]);