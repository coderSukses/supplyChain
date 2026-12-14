<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Gudang']);
$pdo = db();
$barang = daftar_barang();

if (is_post()) {
    csrf_check();
    try {
        $items = baca_item_form();
        $catatan = trim($_POST['catatan'] ?? '');
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO permintaan_pengadaan (tanggal,id_user,status,catatan) VALUES (CURDATE(),?,'Menunggu',?)")->execute([$u['id_user'], $catatan ?: null]);
        $id = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO detail_permintaan (id_permintaan,kode_barang,jumlah_diminta) VALUES (?,?,?)');
        foreach ($items as $k => $j) $ins->execute([$id, $k, $j]);
        $pdo->commit();
        log_aktivitas("Buat permintaan pengadaan PR-$id");
        flash('ok', "Purchase Order PR-$id dikirim ke Pengadaan.");
        redirect("permintaan_detail.php?id=$id");
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'PO gagal dikirim. Silakan coba lagi.');
    }
}
$low = low_stock(ID_GUDANG);
$rows = $pdo->query("SELECT p.*, u.nama, (SELECT COUNT(*) FROM detail_permintaan d WHERE d.id_permintaan=p.id_permintaan) n_item,
  (SELECT id_po FROM purchase_order o WHERE o.id_permintaan=p.id_permintaan LIMIT 1) id_po
  FROM permintaan_pengadaan p JOIN user u ON u.id_user=p.id_user ORDER BY p.id_permintaan DESC")->fetchAll();

render_header('Purchase Order ke Pengadaan');
?>
<?php if ($low): ?>
<div class="alert warn"><b>Stok Gudang menipis:</b> <?= e(implode(', ', array_map(fn($l) => $l['nama_barang'] . ' (' . $l['jumlah'] . ' ' . $l['satuan'] . ')', $low))) ?></div>
<?php endif; ?>
<div class="card">
  <h2>Buat Purchase Order baru</h2>
  <form method="post"><?= csrf_field() ?>
    <?php item_rows_widget($barang, 'Jumlah dibutuhkan'); ?>
    <div class="field" style="margin-top:14px"><label>Catatan (opsional)</label><textarea name="catatan" rows="2"></textarea></div>
    <button class="btn">Kirim PO</button>
  </form>
</div>
<div class="card tablewrap">
  <h2>PO yang pernah dikirim</h2>
<?php if (!$rows): ?><div class="empty">Belum ada PO.</div><?php else: ?>
<table class="tbl"><thead><tr><th>No. PO</th><th>Tanggal</th><th>Item</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>PR-<?= (int)$r['id_permintaan'] ?></td><td><?= tgl($r['tanggal']) ?></td><td><?= (int)$r['n_item'] ?></td><td><?= badge($r['status']) ?></td>
  <td class="actions"><a class="btn small ghost" href="permintaan_detail.php?id=<?= (int)$r['id_permintaan'] ?>">Detail</a>
    <?php if ($r['id_po'] && $r['status'] === 'Diproses'): ?><a class="btn small" href="po_detail.php?id=<?= (int)$r['id_po'] ?>">Catat Bahan Masuk</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
