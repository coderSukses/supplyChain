<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
$pdo = db();
$q = fn(string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); })();

$totalGudang = (int)$q('SELECT COALESCE(SUM(jumlah),0) FROM stok WHERE id_lokasi=?', [ID_GUDANG]);
$totalKitchen = (int)$q('SELECT COALESCE(SUM(jumlah),0) FROM stok WHERE id_lokasi=?', [ID_KITCHEN]);
$lowG = low_stock(ID_GUDANG);
$lowK = low_stock(ID_KITCHEN);

render_header('Dashboard');
?>
<div class="grid">
  <?php if ($u['role'] !== 'Kitchen'): ?>
    <div class="stat"><small>Total stok Gudang (unit)</small><b><?= number_format($totalGudang) ?></b></div>
    <div class="stat <?= $lowG ? 'alert-s' : '' ?>"><small>Stok Gudang menipis</small><b><?= count($lowG) ?></b></div>
  <?php endif; ?>
  <?php if ($u['role'] !== 'Pengadaan'): ?>
    <div class="stat"><small>Total stok Kitchen (unit)</small><b><?= number_format($totalKitchen) ?></b></div>
    <div class="stat <?= $lowK ? 'alert-s' : '' ?>"><small>Stok Kitchen menipis</small><b><?= count($lowK) ?></b></div>
  <?php endif; ?>
  <?php if ($u['role'] === 'Kitchen'): ?>
    <div class="stat"><small>RO saya menunggu</small><b><?= (int)$q("SELECT COUNT(*) FROM request_bahan WHERE status='Menunggu' AND id_user=?", [$u['id_user']]) ?></b></div>
    <div class="stat"><small>RO siap diterima / disetujui</small><b><?= (int)$q("SELECT COUNT(*) FROM request_bahan WHERE status='Disetujui' AND id_user=?", [$u['id_user']]) ?></b></div>
  <?php elseif ($u['role'] === 'Gudang'): ?>
    <div class="stat"><small>RO masuk (menunggu)</small><b><?= (int)$q("SELECT COUNT(*) FROM request_bahan WHERE status='Menunggu'") ?></b></div>
    <div class="stat"><small>RO disetujui (belum dikirim)</small><b><?= (int)$q("SELECT COUNT(*) FROM request_bahan WHERE status='Disetujui'") ?></b></div>
    <div class="stat"><small>Pesanan menunggu diterima</small><b><?= (int)$q("SELECT COUNT(*) FROM purchase_order WHERE status IN ('Dipesan','Dikirim')") ?></b></div>
  <?php else: ?>
    <div class="stat"><small>PO masuk (menunggu)</small><b><?= (int)$q("SELECT COUNT(*) FROM permintaan_pengadaan WHERE status='Menunggu'") ?></b></div>
    <div class="stat"><small>Pemesanan berjalan</small><b><?= (int)$q("SELECT COUNT(*) FROM purchase_order WHERE status IN ('Dipesan','Dikirim')") ?></b></div>
    <div class="stat"><small>Jumlah supplier</small><b><?= (int)$q('SELECT COUNT(*) FROM supplier') ?></b></div>
  <?php endif; ?>
</div>

<?php
$blocks = [];
if ($u['role'] !== 'Kitchen') $blocks[] = ['Low Stock Alert — Gudang', $lowG];
if ($u['role'] !== 'Pengadaan') $blocks[] = ['Low Stock Alert — Kitchen', $lowK];
foreach ($blocks as [$judul, $rows]): ?>
<div class="card">
  <h2><?= e($judul) ?></h2>
  <?php if (!$rows): ?><div class="empty">Semua stok di atas batas minimum.</div><?php else: ?>
  <div class="tablewrap"><table class="tbl">
    <thead><tr><th>Kode</th><th>Bahan baku</th><th class="num">Stok</th><th class="num">Minimum</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td>
          <td class="num low"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td><td class="num"><?= (int)$r['stok_minimum'] ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php render_footer();
