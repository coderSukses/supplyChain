<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Kitchen', 'Gudang']);
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$isGudang = $u['role'] === 'Gudang';

function muat_ro(int $id): ?array {
    $s = db()->prepare('SELECT r.*, u.nama FROM request_bahan r JOIN user u ON u.id_user=r.id_user WHERE r.id_request=?');
    $s->execute([$id]); return $s->fetch() ?: null;
}
$ro = muat_ro($id);
if (!$ro || (!$isGudang && (int)$ro['id_user'] !== $u['id_user'])) { flash('error', 'RO tidak ditemukan.'); redirect($isGudang ? 'ro_list.php' : 'ro_riwayat.php'); }

if (is_post() && $isGudang) {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        $pdo->beginTransaction();
        $cur = $pdo->prepare('SELECT status, catatan FROM request_bahan WHERE id_request=? FOR UPDATE');
        $cur->execute([$id]); $c = $cur->fetch();
        $det = $pdo->prepare('SELECT * FROM detail_request WHERE id_request=?'); $det->execute([$id]); $details = $det->fetchAll();

        if ($aksi === 'setujui') {
            if ($c['status'] !== 'Menunggu') throw new InvalidArgumentException('RO sudah diproses.');
            $kurang = []; $total = 0; $upd = [];
            foreach ($details as $d) {
                $v = filter_var($_POST['setuju'][$d['id_detail_request']] ?? '', FILTER_VALIDATE_INT);
                if ($v === false || $v < 0 || $v > $d['jumlah_diminta']) throw new InvalidArgumentException('Jumlah disetujui harus 0 sampai jumlah diminta.');
                $stokG = get_stok($d['kode_barang'], ID_GUDANG);
                if ($v > $stokG) $kurang[] = $d['kode_barang'] . ': perlu ' . $v . ', tersedia ' . $stokG;
                $total += $v; $upd[$d['id_detail_request']] = $v;
            }
            if ($kurang) throw new InvalidArgumentException('Stok Gudang tidak mencukupi → ' . implode('; ', $kurang) . '. Status RO tetap Menunggu; Anda dapat memilih Tolak.');
            if ($total <= 0) throw new InvalidArgumentException('Minimal satu bahan harus disetujui; jika tidak, pilih Tolak.');
            $up = $pdo->prepare('UPDATE detail_request SET jumlah_disetujui=? WHERE id_detail_request=?');
            foreach ($upd as $did => $v) $up->execute([$v, $did]);
            $pdo->prepare("UPDATE request_bahan SET status='Disetujui' WHERE id_request=?")->execute([$id]);
            log_aktivitas("Setujui RO-$id");
            flash('ok', 'RO disetujui. Lanjutkan dengan Catat Bahan Keluar untuk mengirim bahan ke Kitchen.');
        } elseif ($aksi === 'tolak') {
            if ($c['status'] !== 'Menunggu') throw new InvalidArgumentException('RO sudah diproses.');
            $alasan = trim($_POST['alasan'] ?? '');
            if ($alasan === '') throw new InvalidArgumentException('Catatan penolakan wajib diisi.');
            $cat = trim(($c['catatan'] ? $c['catatan'] . "\n" : '') . '[Ditolak Gudang] ' . $alasan);
            $pdo->prepare("UPDATE request_bahan SET status='Ditolak', catatan=? WHERE id_request=?")->execute([$cat, $id]);
            log_aktivitas("Tolak RO-$id");
            flash('ok', 'RO ditolak.');
        } elseif ($aksi === 'keluar') {
            if ($c['status'] !== 'Disetujui') throw new InvalidArgumentException('Bahan hanya dapat dikeluarkan untuk RO berstatus Disetujui.');
            $items = [];
            foreach ($details as $d) {
                $v = filter_var($_POST['keluar'][$d['id_detail_request']] ?? '', FILTER_VALIDATE_INT);
                if ($v === false || $v < 0 || $v > (int)$d['jumlah_disetujui']) throw new InvalidArgumentException('Jumlah keluar tidak valid (0 sampai jumlah disetujui).');
                if ($v > 0) $items[$d['kode_barang']] = $v;
            }
            if (!$items) throw new InvalidArgumentException('Isi jumlah bahan yang dikeluarkan.');
            foreach ($items as $k => $v) {           // ubah_stok melempar RuntimeException bila stok kurang
                ubah_stok($k, ID_GUDANG, -$v);
                ubah_stok($k, ID_KITCHEN, +$v);
            }
            catat_transaksi('Keluar', $u['id_user'], ID_GUDANG, ID_KITCHEN, "RO-$id", $items);
            $pdo->prepare("UPDATE request_bahan SET status='Selesai' WHERE id_request=?")->execute([$id]);
            log_aktivitas("Catat bahan keluar RO-$id");
            flash('ok', 'Bahan keluar tercatat: stok Gudang berkurang, stok Kitchen bertambah, RO Selesai.');
        }
        $pdo->commit();
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Proses gagal; data tidak diubah.');
    }
    redirect("ro_detail.php?id=$id");
}

$d = $pdo->prepare('SELECT d.*, b.nama_barang, b.satuan, COALESCE(s.jumlah,0) AS stok_gudang FROM detail_request d
  JOIN barang b ON b.kode_barang=d.kode_barang LEFT JOIN stok s ON s.kode_barang=d.kode_barang AND s.id_lokasi=? WHERE d.id_request=?');
$d->execute([ID_GUDANG, $id]); $details = $d->fetchAll();
$ro = muat_ro($id);
$stt = $ro['status'];

render_header('Request Order RO-' . $id);
?>
<div class="steps"><?php foreach (['Menunggu','Disetujui','Selesai'] as $s): ?><span class="<?= $stt === $s ? 'on' : '' ?>"><?= $s ?></span><?php endforeach; ?><?php if ($stt === 'Ditolak'): ?><span class="on" style="background:var(--bad)">Ditolak</span><?php endif; ?></div>
<div class="card">
  <dl class="kv"><dt>Tanggal</dt><dd><?= tgl($ro['tanggal']) ?></dd><dt>Pemohon</dt><dd><?= e($ro['nama']) ?> (Kitchen)</dd>
    <dt>Status</dt><dd><?= badge($stt) ?></dd><dt>Catatan</dt><dd><?= $ro['catatan'] ? nl2br(e($ro['catatan'])) : '<span class="muted">-</span>' ?></dd></dl>

<?php $aksiSetuju = $isGudang && $stt === 'Menunggu'; $aksiKeluar = $isGudang && $stt === 'Disetujui'; ?>
<form method="post"><?= csrf_field() ?>
<div class="tablewrap"><table class="tbl">
  <thead><tr><th>Bahan baku</th><th class="num">Diminta</th><?php if ($isGudang): ?><th class="num">Stok Gudang</th><?php endif; ?><th class="num">Disetujui</th><?php if ($aksiKeluar): ?><th style="width:140px">Jumlah keluar</th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($details as $r): $kurang = $isGudang && $r['stok_gudang'] < $r['jumlah_diminta']; ?>
    <tr><td><?= e($r['kode_barang'] . ' · ' . $r['nama_barang']) ?></td>
    <td class="num"><?= (int)$r['jumlah_diminta'] ?> <?= e($r['satuan']) ?></td>
    <?php if ($isGudang): ?><td class="num <?= $kurang ? 'low' : '' ?>"><?= (int)$r['stok_gudang'] ?><?= $kurang ? ' (kurang)' : '' ?></td><?php endif; ?>
    <td class="num"><?php if ($aksiSetuju): ?><input type="number" min="0" max="<?= (int)$r['jumlah_diminta'] ?>" name="setuju[<?= (int)$r['id_detail_request'] ?>]" value="<?= (int)$r['jumlah_diminta'] ?>" style="width:100px">
      <?php else: ?><?= $r['jumlah_disetujui'] === null ? '-' : (int)$r['jumlah_disetujui'] ?><?php endif; ?></td>
    <?php if ($aksiKeluar): ?><td><input type="number" min="0" max="<?= (int)$r['jumlah_disetujui'] ?>" name="keluar[<?= (int)$r['id_detail_request'] ?>]" value="<?= (int)$r['jumlah_disetujui'] ?>"></td><?php endif; ?></tr>
  <?php endforeach; ?></tbody></table></div>

<?php if ($aksiSetuju): ?>
  <div class="actions" style="margin-top:14px"><button class="btn ok" name="aksi" value="setujui">Setujui RO</button></div>
</form>
<form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="aksi" value="tolak">
  <div class="field"><label>Catatan penolakan</label><input name="alasan" placeholder="Mis. stok gudang tidak mencukupi"></div>
  <button class="btn danger">Tolak RO</button>
</form>
<?php elseif ($aksiKeluar): ?>
  <div class="actions" style="margin-top:14px"><button class="btn" name="aksi" value="keluar">Catat Bahan Keluar &amp; kirim ke Kitchen</button></div></form>
<?php else: ?></form><?php endif; ?>
</div>
<a class="btn ghost" href="<?= $isGudang ? 'ro_list.php' : 'ro_riwayat.php' ?>">← Kembali</a>
<?php render_footer();
