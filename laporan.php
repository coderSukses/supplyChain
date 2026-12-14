<?php
require_once __DIR__ . '/includes/layout.php';
require_login(['Gudang', 'Pengadaan']);
$pdo = db();
$tab = $_GET['tab'] ?? 'persediaan';
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d');
$tabs = ['persediaan' => 'Persediaan', 'transaksi' => 'Barang Masuk/Keluar', 'pengadaan' => 'Pengadaan & Penerimaan', 'log' => 'Log Aktivitas'];
if (!isset($tabs[$tab])) $tab = 'persediaan';

render_header('Laporan');
?>
<div class="toolbar"><div class="actions"><?php foreach ($tabs as $k => $l): ?><a class="btn small <?= $tab === $k ? '' : 'ghost' ?>" href="?tab=<?= $k ?>&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>"><?= $l ?></a><?php endforeach; ?></div>
<?php if ($tab !== 'persediaan'): ?><form method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="date" name="dari" value="<?= e($dari) ?>" style="width:auto"><input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:auto"><button class="btn">Terapkan</button></form><?php endif; ?>
<button class="btn ghost small" onclick="window.print()">Cetak</button></div>
<div class="card tablewrap">
<?php if ($tab === 'persediaan'):
  $rows = $pdo->query("SELECT b.kode_barang,b.nama_barang,b.satuan,b.stok_minimum,COALESCE(g.jumlah,0) g,COALESCE(k.jumlah,0) k FROM barang b
    LEFT JOIN stok g ON g.kode_barang=b.kode_barang AND g.id_lokasi=" . ID_GUDANG . " LEFT JOIN stok k ON k.kode_barang=b.kode_barang AND k.id_lokasi=" . ID_KITCHEN . " ORDER BY b.nama_barang")->fetchAll(); ?>
  <h2>Laporan persediaan (Gudang & Kitchen terpisah)</h2>
  <table class="tbl"><thead><tr><th>Kode</th><th>Bahan</th><th class="num">Stok Gudang</th><th class="num">Stok Kitchen</th><th class="num">Minimum</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td>
    <td class="num <?= $r['g'] <= $r['stok_minimum'] ? 'low' : '' ?>"><?= (int)$r['g'] ?> <?= e($r['satuan']) ?></td>
    <td class="num <?= $r['k'] <= $r['stok_minimum'] ? 'low' : '' ?>"><?= (int)$r['k'] ?> <?= e($r['satuan']) ?></td><td class="num"><?= (int)$r['stok_minimum'] ?></td></tr><?php endforeach; ?></tbody></table>

<?php elseif ($tab === 'transaksi'):
  $st = $pdo->prepare("SELECT t.tanggal,t.jenis_transaksi,t.referensi,b.nama_barang,b.satuan,d.jumlah FROM transaksi_stok t
    JOIN detail_transaksi d ON d.id_transaksi=t.id_transaksi JOIN barang b ON b.kode_barang=d.kode_barang
    WHERE DATE(t.tanggal) BETWEEN ? AND ? ORDER BY t.tanggal DESC"); $st->execute([$dari, $sampai]); $rows = $st->fetchAll(); ?>
  <h2>Transaksi barang masuk & keluar · <?= tgl($dari) ?> – <?= tgl($sampai) ?></h2>
  <?php if (!$rows): ?><div class="empty">Tidak ada transaksi pada periode ini.</div><?php else: ?>
  <table class="tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th>Referensi</th><th>Bahan</th><th class="num">Jumlah</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= tglwaktu($r['tanggal']) ?></td><td><?= badge($r['jenis_transaksi']) ?></td><td><?= e($r['referensi']) ?></td><td><?= e($r['nama_barang']) ?></td><td class="num"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

<?php elseif ($tab === 'pengadaan'):
  $st = $pdo->prepare("SELECT o.id_po,o.tanggal_po,o.status,s.nama_supplier,b.nama_barang,b.satuan,d.jumlah,d.jumlah_diterima,d.harga FROM purchase_order o
    JOIN supplier s ON s.id_supplier=o.id_supplier JOIN detail_po d ON d.id_po=o.id_po JOIN barang b ON b.kode_barang=d.kode_barang
    WHERE o.tanggal_po BETWEEN ? AND ? ORDER BY o.id_po DESC"); $st->execute([$dari, $sampai]); $rows = $st->fetchAll(); ?>
  <h2>Pengadaan & penerimaan · <?= tgl($dari) ?> – <?= tgl($sampai) ?></h2>
  <?php if (!$rows): ?><div class="empty">Tidak ada pemesanan pada periode ini.</div><?php else: ?>
  <table class="tbl"><thead><tr><th>PO</th><th>Tanggal</th><th>Supplier</th><th>Bahan</th><th class="num">Dipesan</th><th class="num">Diterima</th><th class="num">Selisih</th><th class="num">Harga</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $sel = $r['jumlah_diterima'] === null ? null : (int)$r['jumlah_diterima'] - (int)$r['jumlah']; ?>
    <tr><td>PO-<?= (int)$r['id_po'] ?></td><td><?= tgl($r['tanggal_po']) ?></td><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['nama_barang']) ?></td>
    <td class="num"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td><td class="num"><?= $r['jumlah_diterima'] === null ? '-' : (int)$r['jumlah_diterima'] ?></td>
    <td class="num <?= $sel ? 'low' : '' ?>"><?= $sel === null ? '-' : $sel ?></td><td class="num"><?= rupiah($r['harga']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

<?php else:
  $st = $pdo->prepare("SELECT l.waktu,l.aksi,u.nama,u.role FROM log_aktivitas l LEFT JOIN user u ON u.id_user=l.id_user WHERE DATE(l.waktu) BETWEEN ? AND ? ORDER BY l.id_log DESC LIMIT 500");
  $st->execute([$dari, $sampai]); $rows = $st->fetchAll(); ?>
  <h2>Log aktivitas pengguna</h2>
  <?php if (!$rows): ?><div class="empty">Tidak ada aktivitas.</div><?php else: ?>
  <table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Peran</th><th>Aktivitas</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= tglwaktu($r['waktu']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['role']) ?></td><td><?= e($r['aksi']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php endif; ?>
</div>
<?php render_footer();
