<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login(['Pengadaan']);
$pdo = db();

if (is_post()) {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $id = (int)($_POST['id_supplier'] ?? 0);
            $nama = trim($_POST['nama_supplier'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
            $tel = trim($_POST['telepon'] ?? ''); $email = trim($_POST['email'] ?? '');
            if ($nama === '' || $alamat === '' || $tel === '') throw new InvalidArgumentException('Nama, alamat, dan telepon wajib diisi.');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Format email tidak valid.');
            if ($tel !== '' && !preg_match('/^[0-9+\-\s()]{5,20}$/', $tel)) throw new InvalidArgumentException('Format telepon tidak valid.');
            if ($id) {
                $pdo->prepare('UPDATE supplier SET nama_supplier=?, alamat=?, telepon=?, email=? WHERE id_supplier=?')->execute([$nama, $alamat, $tel, $email, $id]);
                log_aktivitas("Ubah supplier #$id");
            } else {
                $pdo->prepare('INSERT INTO supplier (nama_supplier,alamat,telepon,email) VALUES (?,?,?,?)')->execute([$nama, $alamat, $tel, $email]);
                log_aktivitas('Tambah supplier ' . $nama);
            }
            flash('ok', 'Data supplier berhasil disimpan.');
        } elseif ($aksi === 'hapus') {
            $id = (int)$_POST['id_supplier'];
            $pdo->prepare('DELETE FROM supplier WHERE id_supplier=?')->execute([$id]);
            log_aktivitas("Hapus supplier #$id");
            flash('ok', 'Supplier dihapus.');
        }
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        flash('error', $aksi === 'hapus' ? 'Supplier tidak dapat dihapus karena sudah dipakai pada pemesanan.' : 'Penyimpanan gagal. Silakan coba lagi.');
    }
    redirect('supplier.php');
}
$edit = null;
if (!empty($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM supplier WHERE id_supplier=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$cari = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM supplier'; $p = [];
if ($cari !== '') { $sql .= ' WHERE nama_supplier LIKE ? OR alamat LIKE ?'; $p = ["%$cari%", "%$cari%"]; }
$st = $pdo->prepare($sql . ' ORDER BY nama_supplier'); $st->execute($p); $rows = $st->fetchAll();

render_header('List Supplier');
?>
<div class="card">
  <h2><?= $edit ? 'Ubah supplier' : 'Tambah supplier' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_supplier" value="<?= e($edit['id_supplier'] ?? 0) ?>">
    <div class="row">
      <div class="field"><label>Nama supplier</label><input name="nama_supplier" maxlength="100" required value="<?= e($edit['nama_supplier'] ?? '') ?>"></div>
      <div class="field"><label>Telepon</label><input name="telepon" maxlength="20" required value="<?= e($edit['telepon'] ?? '') ?>"></div>
      <div class="field"><label>Email</label><input type="email" name="email" maxlength="100" value="<?= e($edit['email'] ?? '') ?>"></div>
    </div>
    <div class="field"><label>Alamat</label><textarea name="alamat" rows="2" required><?= e($edit['alamat'] ?? '') ?></textarea></div>
    <div class="actions"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn ghost" href="supplier.php">Batal</a><?php endif; ?></div>
  </form>
</div>
<div class="toolbar"><form method="get"><input name="q" placeholder="Cari supplier…" value="<?= e($cari) ?>"><button class="btn">Cari</button></form></div>
<div class="card tablewrap">
<?php if (!$rows): ?><div class="empty">Data supplier tidak ditemukan.</div><?php else: ?>
<table class="tbl"><thead><tr><th>ID</th><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Email</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>SUP<?= str_pad($r['id_supplier'], 3, '0', STR_PAD_LEFT) ?></td><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['alamat']) ?></td><td><?= e($r['telepon']) ?></td><td><?= e($r['email']) ?></td>
  <td class="actions"><a class="btn small ghost" href="?edit=<?= (int)$r['id_supplier'] ?>">Ubah</a>
  <form method="post" class="inline" data-confirm="Hapus supplier <?= e($r['nama_supplier']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_supplier" value="<?= (int)$r['id_supplier'] ?>"><button class="btn small danger">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php render_footer();
