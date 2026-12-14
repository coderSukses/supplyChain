<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Gudang', 'Pengadaan']);
$pdo = db();
$id = (int)($_GET['id'] ?? 0);

if (is_post()) {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        $pdo->beginTransaction();
        $l = $pdo->prepare('SELECT status, id_permintaan FROM purchase_order WHERE id_po=? FOR UPDATE'); $l->execute([$id]); $cur = $l->fetch();
        if (!$cur) throw new InvalidArgumentException('Pemesanan tidak ditemukan.');
        if ($aksi === 'kirim' && $u['role'] === 'Pengadaan') {
            if ($cur['status'] !== 'Dipesan') throw new InvalidArgumentException('Status pemesanan bukan Dipesan.');
            $pdo->prepare("UPDATE purchase_order SET status='Dikirim' WHERE id_po=?")->execute([$id]);
            log_aktivitas("Pemesanan PO-$id dikirim supplier");
            flash('ok', 'Status pemesanan diubah menjadi Dikirim.');
        } elseif ($aksi === 'terima' && $u['role'] === 'Gudang') {
            if (!in_array($cur['status'], ['Dipesan', 'Dikirim'], true)) throw new InvalidArgumentException('Pemesanan ini sudah diterima.');
            $det = $pdo->prepare('SELECT * FROM detail_po WHERE id_po=?'); $det->execute([$id]); $details = $det->fetchAll();
            $items = []; $selisih = [];
            foreach ($details as $r) {
                $v = filter_var($_POST['diterima'][$r['id_detail_po']] ?? '', FILTER_VALIDATE_INT);
                if ($v === false || $v < 0 || $v > $r['jumlah']) throw new InvalidArgumentException('Jumlah diterima harus 0 sampai jumlah dipesan.');
                if ($v > 0) $items[$r['kode_barang']] = $v;
                if ($v !== (int)$r['jumlah']) $selisih[] = $r['kode_barang'] . ' dipesan ' . $r['jumlah'] . ', diterima ' . $v;
            }
            if (!$items) throw new InvalidArgumentException('Isi jumlah bahan yang diterima.');
            foreach ($details as $r) {
                $pdo->prepare('UPDATE detail_po SET jumlah_diterima=? WHERE id_detail_po=?')->execute([(int)($items[$r['kode_barang']] ?? 0), $r['id_detail_po']]);
            }
            foreach ($items as $k => $v) ubah_stok($k, ID_GUDANG, +$v);
            catat_transaksi('Masuk', $u['id_user'], null, ID_GUDANG, "PO-$id", $items);
            $cat = trim(($_POST['catatan'] ?? ''));
            if ($selisih) $cat = trim($cat . "\nSelisih: " . implode('; ', $selisih));
            $pdo->prepare("UPDATE purchase_order SET status='Diterima', catatan=? WHERE id_po=?")->execute([$cat ?: null, $id]);
            $pdo->prepare("UPDATE permintaan_pengadaan SET status='Selesai' WHERE id_permintaan=?")->execute([$cur['id_permintaan']]);
            log_aktivitas("Catat bahan masuk PO-$id");
            flash('ok', 'Bahan masuk tercatat. Stok Gudang bertambah dan PO Selesai.' . ($selisih ? ' Selisih penerimaan dicatat.' : ''));
        } else {
            throw new InvalidArgumentException('Aksi tidak diizinkan.');
        }
        $pdo->commit();
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Transaksi gagal disimpan; stok tidak berubah.');
    }
    redirect("po_detail.php?id=$id");
}

$s = $pdo->prepare('SELECT o.*, s.nama_supplier, s.telepon FROM purchase_order o JOIN supplier s ON s.id_supplier=o.id_supplier WHERE o.id_po=?');
$s->execute([$id]); $po = $s->fetch();
if (!$po) { flash('error', 'Pemesanan tidak ditemukan.'); redirect($u['role'] === 'Gudang' ? 'riwayat_purchase.php' : 'histori.php'); }
$d = $pdo->prepare('SELECT d.*, b.nama_barang, b.satuan FROM detail_po d JOIN barang b ON b.kode_barang=d.kode_barang WHERE d.id_po=?');
$d->execute([$id]); $details = $d->fetchAll();
$bisaTerima = $u['role'] === 'Gudang' && in_array($po['status'], ['Dipesan', 'Dikirim'], true);

render_header('Pemesanan Supplier PO-' . $id);
?>
<div class="steps"><?php foreach (['Menunggu','Dipesan','Dikirim','Diterima'] as $x): ?><span class="<?= $po['status'] === $x ? 'on' : '' ?>"><?= $x ?></span><?php endforeach; ?></div>
<div class="card">
  <dl class="kv"><dt>Tanggal PO</dt><dd><?= tgl($po['tanggal_po']) ?></dd><dt>Supplier</dt><dd><?= e($po['nama_supplier']) ?> · <?= e($po['telepon']) ?></dd>
    <dt>Dari permintaan</dt><dd><a href="permintaan_detail.php?id=<?= (int)$po['id_permintaan'] ?>">PR-<?= (int)$po['id_permintaan'] ?></a></dd>
    <dt>Status</dt><dd><?= badge($po['status']) ?></dd><dt>Total</dt><dd><b><?= rupiah($po['total']) ?></b></dd>
    <?php if ($po['catatan']): ?><dt>Catatan penerimaan</dt><dd><?= nl2br(e($po['catatan'])) ?></dd><?php endif; ?></dl>
  <form method="post"><?= csrf_field() ?>
  <div class="tablewrap"><table class="tbl"><thead><tr><th>Bahan baku</th><th class="num">Dipesan</th><th class="num">Harga</th><th class="num">Subtotal</th>
    <th class="num"><?= $bisaTerima ? 'Jumlah diterima' : 'Diterima' ?></th></tr></thead><tbody>
  <?php foreach ($details as $r): ?>
    <tr><td><?= e($r['kode_barang'] . ' · ' . $r['nama_barang']) ?></td><td class="num"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td>
    <td class="num"><?= rupiah($r['harga']) ?></td><td class="num"><?= rupiah($r['harga'] * $r['jumlah']) ?></td>
    <td class="num"><?php if ($bisaTerima): ?><input type="number" min="0" max="<?= (int)$r['jumlah'] ?>" name="diterima[<?= (int)$r['id_detail_po'] ?>]" value="<?= (int)$r['jumlah'] ?>" style="width:110px">
      <?php else: ?><?= $r['jumlah_diterima'] === null ? '-' : (int)$r['jumlah_diterima'] ?><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($bisaTerima): ?>
    <div class="field" style="margin-top:14px"><label>Catatan kondisi barang (opsional)</label><textarea name="catatan" rows="2" placeholder="Mis. 2 kg ayam kondisi kurang baik"></textarea></div>
    <button class="btn ok" name="aksi" value="terima">Catat Bahan Masuk</button>
  <?php endif; ?>
  <?php if ($u['role'] === 'Pengadaan' && $po['status'] === 'Dipesan'): ?><button class="btn" name="aksi" value="kirim" style="margin-top:14px">Tandai: supplier sudah mengirim</button><?php endif; ?>
  </form>
</div>
<a class="btn ghost" href="<?= $u['role'] === 'Gudang' ? 'riwayat_purchase.php' : 'histori.php' ?>">← Kembali</a>
<?php render_footer();
