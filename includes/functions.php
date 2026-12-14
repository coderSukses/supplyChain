<?php
require_once __DIR__ . '/../config.php';

const ID_GUDANG = 1;   // lokasi.id_lokasi
const ID_KITCHEN = 2;

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function tgl($d): string { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function tglwaktu($d): string { return $d ? date('d/m/Y H:i', strtotime($d)) : '-'; }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

// ---------- Flash ----------
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ---------- CSRF ----------
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sesi tidak valid (CSRF). Silakan muat ulang halaman.');
    }
}
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

// ---------- Auth & RBAC ----------
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(array $roles = []): array {
    $u = user();
    if (!$u) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak: peran ' . e($u['role']) . ' tidak berhak membuka halaman ini. <a href="dashboard.php">Kembali</a>');
    }
    return $u;
}
function log_aktivitas(string $aksi): void {
    $u = user();
    db()->prepare('INSERT INTO log_aktivitas (id_user, aksi) VALUES (?, ?)')->execute([$u['id_user'] ?? null, $aksi]);
}

// ---------- Stok ----------
function get_stok(string $kode, int $lokasi, bool $lock = false): int {
    $s = db()->prepare('SELECT jumlah FROM stok WHERE kode_barang=? AND id_lokasi=?' . ($lock ? ' FOR UPDATE' : ''));
    $s->execute([$kode, $lokasi]);
    return (int)($s->fetchColumn() ?: 0);
}
/** Tambah/kurangi stok. Melempar exception jika hasil < 0 (harus dipanggil dalam transaksi). */
function ubah_stok(string $kode, int $lokasi, int $delta): void {
    $pdo = db();
    $s = $pdo->prepare('SELECT jumlah FROM stok WHERE kode_barang=? AND id_lokasi=? FOR UPDATE');
    $s->execute([$kode, $lokasi]);
    $cur = $s->fetchColumn();
    $ada = ($cur !== false);
    $cur = (int)$cur;
    if ($cur + $delta < 0) throw new RuntimeException("Stok $kode tidak mencukupi (tersedia $cur).");
    if ($ada) {
        $pdo->prepare('UPDATE stok SET jumlah = jumlah + ? WHERE kode_barang=? AND id_lokasi=?')->execute([$delta, $kode, $lokasi]);
    } else {
        $pdo->prepare('INSERT INTO stok (kode_barang, id_lokasi, jumlah) VALUES (?,?,?)')->execute([$kode, $lokasi, $delta]);
    }
}
function catat_transaksi(string $jenis, int $idUser, ?int $asal, int $tujuan, ?string $ref, array $items): int {
    $pdo = db();
    $pdo->prepare('INSERT INTO transaksi_stok (tanggal, jenis_transaksi, id_user, lokasi_asal, lokasi_tujuan, referensi)
                   VALUES (NOW(),?,?,?,?,?)')->execute([$jenis, $idUser, $asal, $tujuan, $ref]);
    $id = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO detail_transaksi (id_transaksi, kode_barang, jumlah) VALUES (?,?,?)');
    foreach ($items as $kode => $jml) $ins->execute([$id, $kode, $jml]);
    return $id;
}
function low_stock(int $lokasi): array {
    $s = db()->prepare('SELECT b.kode_barang, b.nama_barang, b.satuan, b.stok_minimum, COALESCE(s.jumlah,0) AS jumlah
        FROM barang b LEFT JOIN stok s ON s.kode_barang=b.kode_barang AND s.id_lokasi=?
        WHERE COALESCE(s.jumlah,0) <= b.stok_minimum ORDER BY (COALESCE(s.jumlah,0) / GREATEST(b.stok_minimum,1)) ASC');
    $s->execute([$lokasi]);
    return $s->fetchAll();
}
function daftar_barang(): array {
    return db()->query('SELECT kode_barang, nama_barang, satuan FROM barang ORDER BY nama_barang')->fetchAll();
}

/** Baca input baris barang dari form: kode[] + jumlah[]; gabungkan duplikat; validasi > 0 */
function baca_item_form(string $kodeKey = 'kode', string $jmlKey = 'jumlah'): array {
    $items = [];
    $kodes = $_POST[$kodeKey] ?? [];
    $jmls = $_POST[$jmlKey] ?? [];
    if (!is_array($kodes) || !is_array($jmls)) return [];
    foreach ($kodes as $i => $k) {
        $k = trim((string)$k);
        if ($k === '') continue;
        $j = filter_var($jmls[$i] ?? '', FILTER_VALIDATE_INT);
        if ($j === false || $j <= 0) throw new InvalidArgumentException('Jumlah untuk barang ' . $k . ' tidak valid (harus bilangan bulat > 0).');
        $items[$k] = ($items[$k] ?? 0) + $j;
    }
    if (!$items) throw new InvalidArgumentException('Pilih minimal satu bahan baku dan isi jumlahnya.');
    $chk = db()->prepare('SELECT 1 FROM barang WHERE kode_barang=?');
    foreach ($items as $k => $_) { $chk->execute([$k]); if (!$chk->fetchColumn()) throw new InvalidArgumentException("Bahan baku $k tidak terdaftar."); }
    return $items;
}

function badge(string $status): string {
    $map = ['Menunggu'=>'warn','Disetujui'=>'info','Diproses'=>'info','Dipesan'=>'info','Dikirim'=>'purple',
            'Selesai'=>'ok','Diterima'=>'ok','Ditolak'=>'bad','Masuk'=>'ok','Keluar'=>'warn','Pindah'=>'info'];
    return '<span class="badge ' . ($map[$status] ?? '') . '">' . e($status) . '</span>';
}
