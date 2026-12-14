<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
render_header('Panduan Penggunaan');
?>
<div class="card guide">
<h2>Alur kerja utama</h2>
<ol>
  <li><b>Kitchen</b> kekurangan bahan → membuat <b>Request Order (RO)</b> ke Gudang.</li>
  <li><b>Gudang</b> memeriksa RO → <b>Setujui</b> atau <b>Tolak</b> (dengan catatan) → <b>Catat Bahan Keluar</b> agar stok berpindah ke Kitchen dan RO berstatus Selesai.</li>
  <li>Jika stok Gudang menipis, Gudang membuat <b>Purchase Order (PO)</b> ke Pengadaan.</li>
  <li><b>Pengadaan</b> memproses PO → memilih supplier & harga → pemesanan berstatus <i>Dipesan</i>, lalu <i>Dikirim</i>.</li>
  <li>Saat bahan tiba, <b>Gudang</b> memilih <b>Catat Bahan Masuk</b>; stok Gudang bertambah dan PO Selesai. Selisih jumlah dicatat otomatis.</li>
</ol>
<h2>Panduan per peran</h2>
<?php if ($u['role'] === 'Kitchen'): ?>
<ul><li><b>Stok Kitchen</b>: lihat stok dapur &amp; ketersediaan di Gudang; cari berdasarkan kode/nama.</li>
<li><b>Buat Request Order</b>: pilih bahan, isi jumlah, klik Kirim RO. Gunakan “+ Tambah baris” untuk banyak bahan.</li>
<li><b>Riwayat Request</b>: pantau status (Menunggu / Disetujui / Ditolak / Selesai) dan catatan penolakan.</li></ul>
<?php elseif ($u['role'] === 'Gudang'): ?>
<ul><li><b>Data Bahan Baku</b>: tambah, ubah, hapus bahan serta batas stok minimum (Low Stock Alert).</li>
<li><b>List Request Order</b>: Periksa RO → Setujui/Tolak → Kirim bahan (Catat Bahan Keluar).</li>
<li><b>Purchase Order</b>: ajukan kebutuhan ke Pengadaan; setelah barang tiba, klik “Catat Bahan Masuk”.</li>
<li><b>Riwayat Stok / Riwayat Purchase / Laporan</b>: telusuri transaksi dan cetak laporan.</li></ul>
<?php else: ?>
<ul><li><b>List Purchase Order</b>: lihat PO dari Gudang, klik Proses untuk memilih supplier &amp; harga.</li>
<li><b>List Supplier</b>: tambah, ubah, hapus data supplier.</li>
<li><b>Histori</b>: riwayat pemesanan; buka detail untuk menandai “sudah dikirim”.</li>
<li><b>Stok Gudang</b>: pantau stok sebelum memesan.</li></ul>
<?php endif; ?>
<h2>Keamanan</h2>
<p>Password disimpan ter-hash (bcrypt), hak akses dibatasi menurut peran, dan setiap aktivitas penting dicatat di Log Aktivitas.</p>
</div>
<?php render_footer();
