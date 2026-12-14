<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Gudang']);
$pdo = db();

if (is_post()) {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $kode = strtoupper(trim($_POST['kode_barang'] ?? ''));
            $nama = trim($_POST['nama_barang'] ?? '');
            $kat = trim($_POST['kategori'] ?? '');
            $sat = trim($_POST['satuan'] ?? '');
            $min = filter_var($_POST['stok_minimum'] ?? '', FILTER_VALIDATE_INT);
            if ($kode === '' || $nama === '' || $kat === '' || $sat === '' || $min === false || $min < 0)
                throw new InvalidArgumentException('Data belum lengkap atau tidak valid. Semua kolom wajib diisi.');
            if (!preg_match('/^[A-Z0-9_-]{1,20}$/', $kode)) throw new InvalidArgumentException('Kode hanya boleh huruf/angka (maks 20 karakter).');
            $mode = $_POST['mode'] ?? 'baru';
            $pdo->beginTransaction();
            if ($mode === 'ubah') {
                $pdo->prepare('UPDATE barang SET nama_barang=?, kategori=?, satuan=?, stok_minimum=? WHERE kode_barang=?')->execute([$nama, $kat, $sat, $min, $kode]);
                log_aktivitas("Ubah bahan baku $kode");
            } else {
                $c = $pdo->prepare('SELECT 1 FROM barang WHERE kode_barang=?'); $c->execute([$kode]);
                if ($c->fetchColumn()) throw new InvalidArgumentException("Kode $kode sudah digunakan.");
                $pdo->prepare('INSERT INTO barang (kode_barang,nama_barang,kategori,satuan,stok_minimum) VALUES (?,?,?,?,?)')->execute([$kode, $nama, $kat, $sat, $min]);
                $pdo->prepare('INSERT INTO stok (kode_barang,id_lokasi,jumlah) VALUES (?,?,0),(?,?,0)')->execute([$kode, ID_GUDANG, $kode, ID_KITCHEN]);
                log_aktivitas("Tambah bahan baku $kode");
            }
            $pdo->commit();
            flash('ok', 'Data bahan baku berhasil disimpan.');
        } elseif ($aksi === 'hapus') {
            $kode = $_POST['kode_barang'] ?? '';
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM stok WHERE kode_barang=?')->execute([$kode]);
            $pdo->prepare('DELETE FROM barang WHERE kode_barang=?')->execute([$kode]);
            $pdo->commit();
            log_aktivitas("Hapus bahan baku $kode");
            flash('ok', "Bahan baku $kode dihapus.");
        }
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $msg = $aksi === 'hapus'
            ? 'Bahan baku tidak dapat dihapus karena sudah dipakai pada transaksi/RO/PO.'
            : 'Penyimpanan gagal. Silakan coba lagi.';
        flash('error', $msg);
    }
    redirect('barang.php');
}

$edit = null;
if (!empty($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM barang WHERE kode_barang=?'); $s->execute([$_GET['edit']]); $edit = $s->fetch() ?: null; }
$cari = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM barang'; $p = [];
if ($cari !== '') { $sql .= ' WHERE kode_barang LIKE ? OR nama_barang LIKE ? OR kategori LIKE ?'; $p = ["%$cari%", "%$cari%", "%$cari%"]; }
$st = $pdo->prepare($sql . ' ORDER BY kode_barang'); $st->execute($p); $rows = $st->fetchAll();

render_header('Data Bahan Baku');
?>
<div class="card">
  <h2><?= $edit ? 'Ubah bahan baku ' . e($edit['kode_barang']) : 'Tambah bahan baku' ?></h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="mode" value="<?= $edit ? 'ubah' : 'baru' ?>">
    <div class="row">
      <div class="field"><label>Kode barang</label><input name="kode_barang" maxlength="20" required value="<?= e($edit['kode_barang'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?>></div>
      <div class="field"><label>Nama barang</label><input name="nama_barang" maxlength="100" required value="<?= e($edit['nama_barang'] ?? '') ?>"></div>
      <div class="field"><label>Kategori</label><input name="kategori" maxlength="50" list="kat" required value="<?= e($edit['kategori'] ?? '') ?>">
        <datalist id="kat"><option>Bahan Pokok</option><option>Protein</option><option>Bumbu</option><option>Sayur &amp; Buah</option><option>Minuman</option></datalist></div>
      <div class="field"><label>Satuan</label><input name="satuan" maxlength="20" list="sat" required value="<?= e($edit['satuan'] ?? '') ?>">
        <datalist id="sat"><option>kg</option><option>liter</option><option>pcs</option><option>pack</option></datalist></div>
      <div class="field"><label>Stok minimum</label><input type="number" min="0" name="stok_minimum" required value="<?= e($edit['stok_minimum'] ?? 0) ?>"></div>
    </div>
    <div class="actions"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn ghost" href="barang.php">Batal</a><?php endif; ?></div>
  </form>
</div>
<div class="toolbar"><form method="get"><input name="q" placeholder="Cari kode / nama / kategori…" value="<?= e($cari) ?>"><button class="btn">Cari</button></form></div>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Data tidak ditemukan.</div><?php else: ?>
<table class="tbl"><thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th><th class="num">Stok min.</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['kategori']) ?></td><td><?= e($r['satuan']) ?></td><td class="num"><?= (int)$r['stok_minimum'] ?></td>
  <td class="actions"><a class="btn small ghost" href="?edit=<?= urlencode($r['kode_barang']) ?>">Ubah</a>
    <form method="post" class="inline" data-confirm="Hapus bahan baku <?= e($r['nama_barang']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="kode_barang" value="<?= e($r['kode_barang']) ?>"><button class="btn small danger">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?></div>
<?php render_footer();
