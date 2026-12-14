<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Pengadaan']);
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id_permintaan'] ?? 0);
$s = $pdo->prepare('SELECT * FROM permintaan_pengadaan WHERE id_permintaan=?'); $s->execute([$id]); $p = $s->fetch();
if (!$p || $p['status'] !== 'Menunggu') { flash('error', 'PO tidak ditemukan atau sudah diproses.'); redirect('po_list.php'); }
$d = $pdo->prepare('SELECT d.*, b.nama_barang, b.satuan FROM detail_permintaan d JOIN barang b ON b.kode_barang=d.kode_barang WHERE d.id_permintaan=?');
$d->execute([$id]); $details = $d->fetchAll();
$suppliers = $pdo->query('SELECT * FROM supplier ORDER BY nama_supplier')->fetchAll();

if (is_post()) {
    csrf_check();
    try {
        if (!$suppliers) throw new InvalidArgumentException('Data supplier belum tersedia. Tambahkan supplier terlebih dahulu.');
        $sup = (int)($_POST['id_supplier'] ?? 0);
        $c = $pdo->prepare('SELECT 1 FROM supplier WHERE id_supplier=?'); $c->execute([$sup]);
        if (!$c->fetchColumn()) throw new InvalidArgumentException('Pilih supplier.');
        $total = 0; $harga = [];
        foreach ($details as $r) {
            $h = filter_var($_POST['harga'][$r['id_detail_permintaan']] ?? '', FILTER_VALIDATE_FLOAT);
            if ($h === false || $h < 0) throw new InvalidArgumentException('Harga satuan wajib diisi (angka ≥ 0).');
            $harga[$r['id_detail_permintaan']] = $h; $total += $h * $r['jumlah_diminta'];
        }
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT status FROM permintaan_pengadaan WHERE id_permintaan=? FOR UPDATE'); $lock->execute([$id]);
        if ($lock->fetchColumn() !== 'Menunggu') throw new InvalidArgumentException('PO sudah diproses.');
        $pdo->prepare("INSERT INTO purchase_order (tanggal_po,id_supplier,id_permintaan,status,total,catatan) VALUES (CURDATE(),?,?,'Dipesan',?,NULL)")->execute([$sup, $id, $total]);
        $idpo = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO detail_po (id_po,kode_barang,jumlah,harga) VALUES (?,?,?,?)');
        foreach ($details as $r) $ins->execute([$idpo, $r['kode_barang'], $r['jumlah_diminta'], $harga[$r['id_detail_permintaan']]]);
        $pdo->prepare("UPDATE permintaan_pengadaan SET status='Diproses' WHERE id_permintaan=?")->execute([$id]);
        $pdo->commit();
        log_aktivitas("Buat pemesanan PO-$idpo untuk PR-$id");
        flash('ok', "Pemesanan PO-$idpo ke supplier tersimpan (status Dipesan). Gudang dapat mencatat bahan masuk saat barang tiba.");
        redirect("po_detail.php?id=$idpo");
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
        redirect("pemesanan_buat.php?id=$id");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Penyimpanan gagal. Silakan coba lagi.');
        redirect("pemesanan_buat.php?id=$id");
    }
}
render_header('Kelola Pemesanan ke Supplier — PR-' . $id);
?>
<div class="card">
<?php if (!$suppliers): ?><div class="alert error">Data supplier tidak ditemukan. <a href="supplier.php">Tambah supplier</a> terlebih dahulu.</div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id_permintaan" value="<?= $id ?>">
  <div class="field" style="max-width:420px"><label>Supplier</label>
    <select name="id_supplier" required><option value="">— pilih supplier —</option>
    <?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['id_supplier'] ?>"><?= e($s['nama_supplier']) ?></option><?php endforeach; ?></select></div>
  <div class="tablewrap"><table class="tbl"><thead><tr><th>Bahan baku</th><th class="num">Jumlah</th><th style="width:200px">Harga satuan (Rp)</th></tr></thead><tbody>
  <?php foreach ($details as $r): ?>
    <tr><td><?= e($r['kode_barang'] . ' · ' . $r['nama_barang']) ?></td><td class="num"><?= (int)$r['jumlah_diminta'] ?> <?= e($r['satuan']) ?></td>
    <td><input type="number" min="0" step="100" required name="harga[<?= (int)$r['id_detail_permintaan'] ?>]"></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <div class="actions" style="margin-top:14px"><button class="btn" <?= $suppliers ? '' : 'disabled' ?>>Simpan pemesanan</button><a class="btn ghost" href="po_list.php">Batal</a></div>
</form></div>
<?php render_footer();
