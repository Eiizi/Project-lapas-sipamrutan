<?php
include 'cek_sesi.php';
require_once 'config/koneksi.php';
require_once 'vendor/autoload.php'; 

use Dompdf\Dompdf;
use Dompdf\Options;

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $sql = "SELECT * FROM penggeledahan WHERE id = '$id'";
    $res = $conn->query($sql);
    $data = $res->fetch_assoc();

    if (!$data) { die("Data tidak ditemukan."); }
    $sql_barang = "SELECT * FROM barang_sitaan WHERE penggeledahan_id = '$id'";
    $res_barang = $conn->query($sql_barang);
    $html = '
    <html>
    <head>
        <style>
            body { font-family: "Helvetica", sans-serif; font-size: 11pt; color: #333; }
            .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
            .instansi { font-size: 14pt; font-weight: bold; margin: 0; }
            .alamat { font-size: 9pt; font-style: italic; margin: 0; }
            .judul-ba { text-align: center; text-decoration: underline; font-weight: bold; font-size: 13pt; margin-top: 20px; }
            .nomor-ba { text-align: center; margin-top: 5px; margin-bottom: 30px; }
            .table-isi { width: 100%; margin-bottom: 20px; }
            .table-isi td { vertical-align: top; padding: 4px 0; }
            .table-barang { width: 100%; border-collapse: collapse; margin-top: 10px; }
            .table-barang th, .table-barang td { border: 1px solid #000; padding: 8px; font-size: 10pt; }
            .table-barang th { background-color: #f0f0f0; text-align: center; }
            .img-bukti { width: 100px; height: 100px; object-fit: cover; border-radius: 5px; }
            .footer-container { margin-top: 40px; width: 100%; }
            .qr-section { float: left; width: 40%; text-align: center; }
            .ttd-section { float: right; width: 40%; text-align: center; }
            .qr-img { width: 110px; margin-bottom: 5px; }
            .clear { clear: both; }
        </style>
    </head>
    <body>
        <div class="kop-surat">
            <p class="instansi">KEMENTERIAN HUKUM DAN HAK ASASI MANUSIA RI</p>
            <p class="instansi">KANTOR WILAYAH MALUKU</p>
            <p class="instansi">RUMAH TAHANAN NEGARA KELAS IIA AMBON</p>
            <p class="alamat">Jl. Laksdya Leo Wattimena No. 1, Ambon, Maluku</p>
        </div>

        <div class="judul-ba">BERITA ACARA PENGGELEDAHAN</div>
        <div class="nomor-ba">Nomor: W28.PAS.PAS.1.PK.01.04.01-'.str_pad($data['id'], 3, "0", STR_PAD_LEFT).'</div>

        <p>Pada hari ini <strong>' . date('l', strtotime($data['tanggal'])) . '</strong> tanggal <strong>' . date('d F Y', strtotime($data['tanggal'])) . '</strong>, telah dilaksanakan penggeledahan dengan rincian sebagai berikut:</p>

        <table class="table-isi">
            <tr>
                <td width="30%">Waktu Pelaksanaan</td>
                <td width="2%">:</td>
                <td>' . $data['waktu'] . ' WIT</td>
            </tr>
            <tr>
                <td>Lokasi / Titik Geledah</td>
                <td>:</td>
                <td>' . $data['lokasi_geledah'] . '</td>
            </tr>
            <tr>
                <td>WBP Terkait</td>
                <td>:</td>
                <td>' . $data['nama_wbp'] . '</td>
            </tr>
            <tr>
                <td>Jenis Penggeledahan</td>
                <td>:</td>
                <td>' . $data['jenis_geledah'] . '</td>
            </tr>
            <tr>
                <td>Keterangan</td>
                <td>:</td>
                <td>' . ($data['keterangan'] ? $data['keterangan'] : '-') . '</td>
            </tr>
        </table>

        <p><strong>Daftar Barang Bukti Hasil Penggeledahan:</strong></p>
        <table class="table-barang">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="30%">Nama Barang</th>
                    <th width="10%">Qty</th>
                    <th width="30%">Keterangan Temuan</th>
                    <th width="25%">Foto Bukti</th>
                </tr>
            </thead>
            <tbody>';
            
            $no = 1;
            while($item = $res_barang->fetch_assoc()) {
                $html .= '<tr>
                    <td align="center">' . $no++ . '</td>
                    <td>' . $item['nama_barang'] . '</td>
                    <td align="center">' . $item['jumlah'] . '</td>
                    <td>' . $item['keterangan_barang'] . '</td>
                    <td align="center">';
                    if (!empty($item['foto_barang']) && file_exists('uploads/' . $item['foto_barang'])) {
                        $path = realpath('uploads/' . $item['foto_barang']);
                        $html .= '<img src="' . $path . '" class="img-bukti">';
                    } else {
                        $html .= '<i style="font-size: 8pt; color: #999;">Tidak ada foto</i>';
                    }
                $html .= '</td>
                </tr>';
            }
            if($no == 1) {
                $html .= '<tr><td colspan="5" align="center">Nihil / Tidak ditemukan barang terlarang</td></tr>';
            }

    $html .= '
            </tbody>
        </table>

        <div class="footer-container">
            <div class="qr-section">
                <p>Verifikasi Keaslian Dokumen:</p>
                <img src="' . realpath('temp_qrcode/' . $data['passphrase_verif'] . '.png') . '" class="qr-img">
                <br><small>Code: ' . $data['passphrase_verif'] . '</small>
            </div>

            <div class="ttd-section">
                <p>Ambon, ' . date('d F Y') . '</p>
                <p>Petugas Pelapor,</p>
                <br><br><br><br>
                <p><strong>( ' . $data['nama_petugas'] . ' )</strong></p>
                <p>ID Petugas: ' . $data['petugas_id'] . '</p>
            </div>
            <div class="clear"></div>
        </div>
    </body>
    </html>';

    // 4. Konfigurasi Dompdf
    $options = new Options();
    $options->set('isRemoteEnabled', true); 
    $options->set('defaultFont', 'Helvetica');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // 5. Output ke Browser
    $dompdf->stream("BA_Geledah_" . $data['passphrase_verif'] . ".pdf", ["Attachment" => false]);
}
?>