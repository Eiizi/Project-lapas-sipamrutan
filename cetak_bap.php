<?php
require_once 'dompdf/autoload.inc.php';
require_once 'config.php';
require_once 'phpqrcode/qrlib.php'; 

use Dompdf\Dompdf;

$id = $_GET['id'];

$sql = "SELECT p.*, u.nama_lengkap as nama_petugas 
        FROM penggeledahan p 
        JOIN users u ON p.petugas_id = u.id 
        WHERE p.id = $id";
$res = $conn->query($sql);
$data = $res->fetch_assoc();

$barang = $conn->query("SELECT * FROM barang_sitaan WHERE penggeledahan_id = $id");

$path = 'temp_qr/';
if (!file_exists($path)) mkdir($path, 0777, true);

$ttd_pimpinan = "";
if (isset($data['status_sah']) && $data['status_sah'] == 'Sah') {
    $file_name = $path . 'qr_sah_bap_' . $id . '.png';
    $isi_qr = "BAP Sah: Disahkan oleh " . $data['disahkan_oleh'] . " pada " . $data['tgl_sah'];
    QRcode::png($isi_qr, $file_name, QR_ECLEVEL_L, 3);
    $type = pathinfo($file_name, PATHINFO_EXTENSION);
    $img_data = file_get_contents($file_name);
    $base64_qr = 'data:image/' . $type . ';base64,' . base64_encode($img_data);
    $ttd_pimpinan = '<img src="'.$base64_qr.'" width="80"><br>
                     <b>'.$data['disahkan_oleh'].'</b><br>
                     <small>NIP. '.$data['nip_pimpinan'].'</small>';
} else {
    $ttd_pimpinan = '<br><br><br><span style="color:red; font-weight:bold;">BELUM DISAHKAN</span>';
}
$html = '
<style>
    body { font-family: "Times New Roman", Times, serif; font-size: 11pt; line-height: 1.4; }
    .header { text-align: center; text-transform: uppercase; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid black; padding-bottom: 10px; }
    .judul { text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 15px; font-size: 13pt; }
    .isi { margin-bottom: 10px; text-align: justify; }
    table.data-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
    table.data-table th, table.data-table td { border: 1px solid black; padding: 6px; }
    .ttd-table { width: 100%; margin-top: 30px; text-align: center; border: none; }
    .ttd-table td { border: none; vertical-align: top; width: 33%; }
</style>

<div class="header">
    KEMENTERIAN HUKUM DAN HAK ASASI MANUSIA RI<br>
    KANTOR WILAYAH MALUKU<br>
    RUMAH TAHANAN NEGARA KELAS IIA AMBON
</div>

<div class="judul">BERITA ACARA PENYITAAN BARANG TERLARANG</div>

<div class="isi">
    Pada hari ini <b>'.date('l', strtotime($data['tanggal'])).'</b>, tanggal <b>'.date('d F Y', strtotime($data['tanggal'])).'</b>, 
    bertempat di <b>'.$data['lokasi_geledah'].'</b>, kami petugas Rutan Kelas IIA Ambon telah melakukan tindakan penggeledahan 
    dan penyitaan terhadap barang-barang yang dilarang berada di dalam Rutan dari Warga Binaan atas nama <b>'.$data['nama_wbp'].'</b>.
</div>

<div class="isi">Adapun rincian barang yang disita adalah sebagai berikut:</div>

<table class="data-table">
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th width="5%">No</th>
            <th>Nama Barang</th>
            <th width="15%">Jumlah</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>';
    $no = 1;
    while($b = $barang->fetch_assoc()) {
        $html .= '<tr>
            <td style="text-align:center;">'.$no++.'</td>
            <td>'.$b['nama_barang'].'</td>
            <td style="text-align:center;">'.$b['jumlah'].'</td>
            <td>'.$b['keterangan_barang'].'</td>
        </tr>';
    }
$html .= '</tbody>
</table>

<div class="isi">
    Demikian Berita Acara ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
</div>

<table class="ttd-table">
    <tr>
        <td>Warga Binaan,<br><br><br><br><br><b>( '.$data['nama_wbp'].' )</b></td>
        <td>Petugas Pelapor,<br><br><br><br><br><b>( '.$data['nama_petugas'].' )</b></td>
        <td>Mengesahkan,<br>Ka.KPR / Karutan<br>'.$ttd_pimpinan.'</td>
    </tr>
</table>
';

// 5. Eksekusi Render PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Bersihkan file QR sementara
if(isset($file_name) && file_exists($file_name)) unlink($file_name);

$dompdf->stream("BAP_".$data['nama_wbp'].".pdf", ["Attachment" => false]);
?>