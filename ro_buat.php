<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Kitchen']);
$pdo = db();
$barang = daftar_barang();

if (is_post()) {
    csrf_check();
    try {
        $items = baca_item_form();
        $catatan = trim($_POST['catatan'] ?? '');
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO request_bahan (tanggal,id_user,status,catatan) VALUES (CURDATE(),?,'Menunggu',?)")->execute([$u['id_user'], $catatan ?: null]);
        $id = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO detail_request (id_request,kode_barang,jumlah_diminta) VALUES (?,?,?)');
        foreach ($items as $k => $j) $ins->execute([$id, $k, $j]);
        $pdo->commit();
        log_aktivitas("Buat RO-$id");
        flash('ok', "Request Order RO-$id berhasil dikirim ke Gudang (status Menunggu).");
        redirect("ro_detail.php?id=$id");
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'RO gagal dikirim. Silakan coba lagi.');
    }
}
$stok = $pdo->prepare('SELECT b.kode_barang,b.nama_barang,b.satuan,b.stok_minimum,COALESCE(k.jumlah,0) k,COALESCE(g.jumlah,0) g
  FROM barang b LEFT JOIN stok k ON k.kode_barang=b.kode_barang AND k.id_lokasi=? LEFT JOIN stok g ON g.kode_barang=b.kode_barang AND g.id_lokasi=? ORDER BY b.nama_barang');
$stok->execute([ID_KITCHEN, ID_GUDANG]); $stok = $stok->fetchAll();

render_header('Buat Request Order (RO)');
?>
<div class="card">
  <form method="post"><?= csrf_field() ?>
    <?php item_rows_widget($barang, 'Jumlah diminta'); ?>
    <div class="field" style="margin-top:14px"><label>Catatan (opsional)</label><textarea name="catatan" rows="2"></textarea></div>
    <button class="btn">Kirim RO</button>
  </form>
</div>
<div class="card tablewrap">
  <h2>Ketersediaan stok (cek sebelum meminta)</h2>
  <table class="tbl"><thead><tr><th>Bahan baku</th><th class="num">Stok Kitchen</th><th class="num">Stok Gudang</th></tr></thead><tbody>
  <?php foreach ($stok as $s): ?>
    <tr><td><?= e($s['kode_barang'] . ' · ' . $s['nama_barang']) ?></td>
      <td class="num <?= $s['k'] <= $s['stok_minimum'] ? 'low' : '' ?>"><?= (int)$s['k'] ?> <?= e($s['satuan']) ?></td>
      <td class="num"><?= (int)$s['g'] ?> <?= e($s['satuan']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
</div>
<?php render_footer();
