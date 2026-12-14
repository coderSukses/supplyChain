<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Gudang', 'Pengadaan']);
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT p.*, u.nama FROM permintaan_pengadaan p JOIN user u ON u.id_user=p.id_user WHERE p.id_permintaan=?');
$s->execute([$id]); $p = $s->fetch();
if (!$p) { flash('error', 'Data PO tidak ditemukan.'); redirect($u['role'] === 'Gudang' ? 'po_gudang.php' : 'po_list.php'); }
$d = $pdo->prepare('SELECT d.*, b.nama_barang, b.satuan, COALESCE(s.jumlah,0) stok FROM detail_permintaan d JOIN barang b ON b.kode_barang=d.kode_barang
  LEFT JOIN stok s ON s.kode_barang=d.kode_barang AND s.id_lokasi=? WHERE d.id_permintaan=?');
$d->execute([ID_GUDANG, $id]); $details = $d->fetchAll();
$o = $pdo->prepare('SELECT o.*, s.nama_supplier FROM purchase_order o JOIN supplier s ON s.id_supplier=o.id_supplier WHERE o.id_permintaan=?');
$o->execute([$id]); $po = $o->fetch();

render_header('Purchase Order PR-' . $id);
?>
<div class="steps"><?php foreach (['Menunggu','Diproses','Selesai'] as $x): ?><span class="<?= $p['status'] === $x ? 'on' : '' ?>"><?= $x ?></span><?php endforeach; ?></div>
<div class="card">
  <dl class="kv"><dt>Tanggal</dt><dd><?= tgl($p['tanggal']) ?></dd><dt>Diajukan oleh</dt><dd><?= e($p['nama']) ?> (Gudang)</dd>
    <dt>Status</dt><dd><?= badge($p['status']) ?></dd><dt>Catatan</dt><dd><?= $p['catatan'] ? nl2br(e($p['catatan'])) : '<span class="muted">-</span>' ?></dd>
    <?php if ($po): ?><dt>Pemesanan supplier</dt><dd>PO-<?= (int)$po['id_po'] ?> · <?= e($po['nama_supplier']) ?> · <?= badge($po['status']) ?> · <a href="po_detail.php?id=<?= (int)$po['id_po'] ?>">lihat</a></dd><?php endif; ?></dl>
  <div class="tablewrap"><table class="tbl"><thead><tr><th>Bahan baku</th><th class="num">Jumlah diminta</th><th class="num">Stok Gudang saat ini</th></tr></thead><tbody>
  <?php foreach ($details as $r): ?>
    <tr><td><?= e($r['kode_barang'] . ' · ' . $r['nama_barang']) ?></td><td class="num"><?= (int)$r['jumlah_diminta'] ?> <?= e($r['satuan']) ?></td><td class="num"><?= (int)$r['stok'] ?> <?= e($r['satuan']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <div class="actions" style="margin-top:14px">
    <?php if ($u['role'] === 'Pengadaan' && $p['status'] === 'Menunggu'): ?><a class="btn" href="pemesanan_buat.php?id=<?= $id ?>">Proses &amp; pesan ke supplier</a><?php endif; ?>
    <?php if ($u['role'] === 'Gudang' && $po && $po['status'] !== 'Diterima'): ?><a class="btn" href="po_detail.php?id=<?= (int)$po['id_po'] ?>">Catat Bahan Masuk</a><?php endif; ?>
    <a class="btn ghost" href="<?= $u['role'] === 'Gudang' ? 'po_gudang.php' : 'po_list.php' ?>">← Kembali</a>
  </div>
</div>
<?php render_footer();
