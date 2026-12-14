<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Gudang']);
$f = $_GET['status'] ?? '';
$sql = "SELECT r.*, u.nama, (SELECT COUNT(*) FROM detail_request d WHERE d.id_request=r.id_request) AS n_item
  FROM request_bahan r JOIN user u ON u.id_user=r.id_user";
$p = [];
if (in_array($f, ['Menunggu','Disetujui','Ditolak','Selesai'], true)) { $sql .= ' WHERE r.status=?'; $p[] = $f; }
$st = db()->prepare($sql . " ORDER BY FIELD(r.status,'Menunggu','Disetujui','Selesai','Ditolak'), r.id_request DESC"); $st->execute($p); $rows = $st->fetchAll();
render_header('List Request Order');
?>
<div class="toolbar"><div class="actions">
  <?php foreach (['' => 'Semua', 'Menunggu' => 'Menunggu', 'Disetujui' => 'Disetujui', 'Selesai' => 'Selesai', 'Ditolak' => 'Ditolak'] as $k => $l): ?>
    <a class="btn small <?= $f === $k ? '' : 'ghost' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div></div>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Tidak ada RO.</div><?php else: ?>
<table class="tbl"><thead><tr><th>No. RO</th><th>Tanggal</th><th>Pemohon</th><th>Item</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>RO-<?= (int)$r['id_request'] ?></td><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['nama']) ?></td><td><?= (int)$r['n_item'] ?></td><td><?= badge($r['status']) ?></td>
  <td><a class="btn small" href="ro_detail.php?id=<?= (int)$r['id_request'] ?>"><?= $r['status'] === 'Menunggu' ? 'Periksa' : ($r['status'] === 'Disetujui' ? 'Kirim bahan' : 'Detail') ?></a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
