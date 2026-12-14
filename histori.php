<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/pemesanan_list.php';
require_login(['Pengadaan']);
render_header('Histori Pemesanan');
tampil_riwayat_pemesanan();
render_footer();
