<?php
require_once __DIR__ . '/functions.php';

function menu_for(string $role): array {
    return match ($role) {
        'Kitchen' => [
            ['dashboard.php','Dashboard'], ['stok.php','Stok Kitchen'],
            ['ro_buat.php','Buat Request Order'], ['ro_riwayat.php','Riwayat Request'],
        ],
        'Gudang' => [
            ['dashboard.php','Dashboard'], ['stok.php','Stok Gudang'], ['barang.php','Data Bahan Baku'],
            ['ro_list.php','List Request Order'], ['po_gudang.php','Purchase Order'],
            ['riwayat_purchase.php','Riwayat Purchase'], ['riwayat_stok.php','Riwayat Stok'], ['laporan.php','Laporan'],
        ],
        'Pengadaan' => [
            ['dashboard.php','Dashboard'], ['stok.php','Stok Gudang'], ['po_list.php','List Purchase Order'],
            ['supplier.php','List Supplier'], ['histori.php','Histori'], ['laporan.php','Laporan'],
        ],
        default => [],
    };
}

function render_header(string $title): void {
    $u = user();
    $cur = basename($_SERVER['SCRIPT_NAME']);
    ?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head><body>
<?php if ($u): ?>
<div class="app">
  <aside class="side">
    <div class="brand"><span class="logo">SR</span><div><b><?= e(APP_NAME) ?></b><small>Manajemen Persediaan</small></div></div>
    <nav>
      <?php foreach (menu_for($u['role']) as [$href, $label]): ?>
        <a href="<?= $href ?>" class="<?= $cur === $href ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="panduan.php" class="<?= $cur === 'panduan.php' ? 'active' : '' ?>">Panduan</a>
    </nav>
    <div class="me">
      <div><b><?= e($u['nama']) ?></b><small>Peran: <?= e($u['role']) ?></small></div>
      <a class="btn small ghost" href="logout.php">Logout</a>
    </div>
  </aside>
  <main class="main">
    <h1><?= e($title) ?></h1>
    <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
<?php else: ?>
<main class="solo">
<?php endif;
}

function render_footer(): void {
    ?>
  </main>
<?php if (user()): ?></div><?php endif; ?>
<script src="assets/app.js"></script>
</body></html>
<?php
}

/** Select bahan baku untuk form dinamis */
function opsi_barang(array $barang, string $sel = ''): string {
    $h = '<option value="">— pilih bahan baku —</option>';
    foreach ($barang as $b) {
        $h .= '<option value="' . e($b['kode_barang']) . '"' . ($sel === $b['kode_barang'] ? ' selected' : '') . '>'
            . e($b['kode_barang'] . ' · ' . $b['nama_barang'] . ' (' . $b['satuan'] . ')') . '</option>';
    }
    return $h;
}
/** Tabel baris dinamis (tambah/hapus baris) */
function item_rows_widget(array $barang, string $label = 'Jumlah', bool $harga = false): void {
    ?>
    <table class="tbl" id="items">
      <thead><tr><th>Bahan Baku</th><th style="width:140px"><?= e($label) ?></th><?php if ($harga): ?><th style="width:170px">Harga satuan (Rp)</th><?php endif; ?><th style="width:60px"></th></tr></thead>
      <tbody>
        <tr>
          <td><select name="kode[]" required><?= opsi_barang($barang) ?></select></td>
          <td><input type="number" name="jumlah[]" min="1" step="1" required></td>
          <?php if ($harga): ?><td><input type="number" name="harga[]" min="0" step="100" value="0"></td><?php endif; ?>
          <td><button type="button" class="btn small ghost" data-del>✕</button></td>
        </tr>
      </tbody>
    </table>
    <button type="button" class="btn ghost small" id="addRow">+ Tambah baris</button>
    <?php
}
