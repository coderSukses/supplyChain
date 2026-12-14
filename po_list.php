<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Pengadaan']);
$rows = db()->query("SELECT p.*, u.nama, (SELECT COUNT(*) FROM detail_permintaan d WHERE d.id_permintaan=p.id_permintaan) n_item
  FROM permintaan_pengadaan p JOIN user u ON u.id_user=p.id_user ORDER BY FIELD(p.status,'Menunggu','Diproses','Selesai'), p.id_permintaan DESC")->fetchAll();
render_header('List Purchase Order dari Gudang');
?>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Belum ada PO masuk dari Gudang.</div><?php else: ?>
<table class="tbl"><thead><tr><th>No. PO</th><th>Tanggal</th><th>Dari</th><th>Item</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>PR-<?= (int)$r['id_permintaan'] ?></td><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['nama']) ?></td><td><?= (int)$r['n_item'] ?></td><td><?= badge($r['status']) ?></td>
  <td class="actions"><a class="btn small ghost" href="permintaan_detail.php?id=<?= (int)$r['id_permintaan'] ?>">Detail</a>
  <?php if ($r['status'] === 'Menunggu'): ?><a class="btn small" href="pemesanan_buat.php?id=<?= (int)$r['id_permintaan'] ?>">Proses</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
