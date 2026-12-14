<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Kitchen']);
$st = db()->prepare("SELECT r.*, (SELECT COUNT(*) FROM detail_request d WHERE d.id_request=r.id_request) AS n_item
  FROM request_bahan r WHERE r.id_user=? ORDER BY r.id_request DESC");
$st->execute([$u['id_user']]); $rows = $st->fetchAll();
render_header('Riwayat Request Order');
?>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Belum ada Request Order. <a href="ro_buat.php">Buat RO pertama</a>.</div><?php else: ?>
<table class="tbl"><thead><tr><th>No. RO</th><th>Tanggal</th><th>Jumlah item</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>RO-<?= (int)$r['id_request'] ?></td><td><?= tgl($r['tanggal']) ?></td><td><?= (int)$r['n_item'] ?></td><td><?= badge($r['status']) ?></td>
  <td><a class="btn small ghost" href="ro_detail.php?id=<?= (int)$r['id_request'] ?>">Detail / status</a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
