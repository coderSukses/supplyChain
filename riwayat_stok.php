<?php
require_once __DIR__ . '/includes/layout.php';
require_login(['Gudang']);
$jenis = $_GET['jenis'] ?? ''; $dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$sql = "SELECT t.*, u.nama, la.nama_lokasi asal, lt.nama_lokasi tujuan,
  GROUP_CONCAT(CONCAT(b.nama_barang,' ×',d.jumlah,' ',b.satuan) SEPARATOR ', ') item
  FROM transaksi_stok t JOIN user u ON u.id_user=t.id_user
  LEFT JOIN lokasi la ON la.id_lokasi=t.lokasi_asal JOIN lokasi lt ON lt.id_lokasi=t.lokasi_tujuan
  JOIN detail_transaksi d ON d.id_transaksi=t.id_transaksi JOIN barang b ON b.kode_barang=d.kode_barang WHERE 1=1";
$p = [];
if (in_array($jenis, ['Masuk','Keluar','Pindah'], true)) { $sql .= ' AND t.jenis_transaksi=?'; $p[] = $jenis; }
if ($dari !== '') { $sql .= ' AND DATE(t.tanggal)>=?'; $p[] = $dari; }
if ($sampai !== '') { $sql .= ' AND DATE(t.tanggal)<=?'; $p[] = $sampai; }
$st = db()->prepare($sql . ' GROUP BY t.id_transaksi, u.nama, la.nama_lokasi, lt.nama_lokasi ORDER BY t.id_transaksi DESC'); $st->execute($p); $rows = $st->fetchAll();
render_header('Riwayat Stok Gudang');
?>
<div class="toolbar"><form method="get">
  <select name="jenis" style="width:auto"><option value="">Semua jenis</option><?php foreach (['Masuk','Keluar'] as $j): ?><option <?= $jenis === $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?></select>
  <input type="date" name="dari" value="<?= e($dari) ?>" style="width:auto"><input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:auto"><button class="btn">Filter</button></form></div>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Belum ada transaksi stok.</div><?php else: ?>
<table class="tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th>Referensi</th><th>Dari → Ke</th><th>Bahan</th><th>Petugas</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= tglwaktu($r['tanggal']) ?></td><td><?= badge($r['jenis_transaksi']) ?></td><td><?= e($r['referensi'] ?? '-') ?></td>
  <td><?= e($r['asal'] ?? 'Supplier') ?> → <?= e($r['tujuan']) ?></td><td><?= e($r['item']) ?></td><td><?= e($r['nama']) ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
