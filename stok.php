<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
$isKitchen = $u['role'] === 'Kitchen';
$lokasi = $isKitchen ? ID_KITCHEN : ID_GUDANG;
$cari = trim($_GET['q'] ?? '');

$sql = 'SELECT b.kode_barang, b.nama_barang, b.kategori, b.satuan, b.stok_minimum,
               COALESCE(s.jumlah,0) AS jumlah, s.updated_at, COALESCE(g.jumlah,0) AS jumlah_gudang
        FROM barang b
        LEFT JOIN stok s ON s.kode_barang=b.kode_barang AND s.id_lokasi=?
        LEFT JOIN stok g ON g.kode_barang=b.kode_barang AND g.id_lokasi=?';
$p = [$lokasi, ID_GUDANG];
if ($cari !== '') { $sql .= ' WHERE b.kode_barang LIKE ? OR b.nama_barang LIKE ?'; $p[] = "%$cari%"; $p[] = "%$cari%"; }
$sql .= ' ORDER BY b.nama_barang';
$st = db()->prepare($sql); $st->execute($p);
$rows = $st->fetchAll();

render_header($isKitchen ? 'Stok Kitchen' : 'Stok Gudang');
?>
<div class="toolbar">
  <form method="get"><input name="q" placeholder="Cari kode atau nama bahan baku…" value="<?= e($cari) ?>"><button class="btn">Cari</button>
    <?php if ($cari !== ''): ?><a class="btn ghost" href="stok.php">Reset</a><?php endif; ?></form>
  <?php if ($isKitchen): ?><a class="btn" href="ro_buat.php">+ Buat Request Order</a><?php endif; ?>
  <?php if ($u['role'] === 'Gudang'): ?><a class="btn ghost" href="riwayat_stok.php">Lihat riwayat stok</a><?php endif; ?>
  <?php if ($u['role'] === 'Pengadaan'): ?><a class="btn" href="po_list.php">Lihat PO masuk</a><?php endif; ?>
</div>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Data tidak ditemukan.</div><?php else: ?>
<table class="tbl">
  <thead><tr><th>Kode</th><th>Bahan baku</th><th>Kategori</th><th class="num"><?= $isKitchen ? 'Stok Kitchen' : 'Stok Gudang' ?></th>
    <?php if ($isKitchen): ?><th class="num">Tersedia di Gudang</th><?php endif; ?><th class="num">Minimum</th><th>Status</th><th>Diperbarui</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $low = (int)$r['jumlah'] <= (int)$r['stok_minimum']; ?>
    <tr><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['kategori']) ?></td>
      <td class="num <?= $low ? 'low' : '' ?>"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td>
      <?php if ($isKitchen): ?><td class="num"><?= (int)$r['jumlah_gudang'] ?> <?= e($r['satuan']) ?></td><?php endif; ?>
      <td class="num"><?= (int)$r['stok_minimum'] ?></td>
      <td><?= $low ? '<span class="badge bad">Stok menipis</span>' : '<span class="badge ok">Aman</span>' ?></td>
      <td class="muted"><?= tglwaktu($r['updated_at']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?php render_footer();
