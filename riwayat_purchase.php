<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/pemesanan_list.php';
require_login(['Gudang']);
render_header('Riwayat Purchase');
tampil_riwayat_pemesanan();
render_footer();
