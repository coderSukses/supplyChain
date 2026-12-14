<?php
/** Daftar riwayat pemesanan ke supplier (dipakai Gudang & Pengadaan). */
function tampil_riwayat_pemesanan(): void {
    $dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
    $sql = 'SELECT o.*, s.nama_supplier FROM purchase_order o JOIN supplier s ON s.id_supplier=o.id_supplier WHERE 1=1';
    $p = [];
    if ($dari !== '') { $sql .= ' AND o.tanggal_po>=?'; $p[] = $dari; }
    if ($sampai !== '') { $sql .= ' AND o.tanggal_po<=?'; $p[] = $sampai; }
    $st = db()->prepare($sql . ' ORDER BY o.id_po DESC'); $st->execute($p); $rows = $st->fetchAll();
    ?>
    <div class="toolbar"><form method="get"><label style="margin:0;align-self:center">Dari</label><input type="date" name="dari" value="<?= e($dari) ?>" style="width:auto">
      <label style="margin:0;align-self:center">Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:auto"><button class="btn">Filter</button></form></div>
    <div class="card tablewrap">
    <?php if (!$rows): ?><div class="empty">Belum ada riwayat pemesanan.</div><?php else: ?>
    <table class="tbl"><thead><tr><th>No. PO</th><th>Tanggal</th><th>Supplier</th><th>Asal permintaan</th><th class="num">Total</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td>PO-<?= (int)$r['id_po'] ?></td><td><?= tgl($r['tanggal_po']) ?></td><td><?= e($r['nama_supplier']) ?></td><td>PR-<?= (int)$r['id_permintaan'] ?></td>
      <td class="num"><?= rupiah($r['total']) ?></td><td><?= badge($r['status']) ?></td><td><a class="btn small ghost" href="po_detail.php?id=<?= (int)$r['id_po'] ?>">Detail</a></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?></div>
    <?php
}
