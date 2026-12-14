# Sistem Manajemen Supply Restoran

Aplikasi web berdasarkan SRS (PHP + HTML + MySQL, Apache/XAMPP). Peran: **Kitchen**, **Gudang**, **Pengadaan**.

## Instalasi (XAMPP)
1. Salin folder `supply-restoran` ke `C:\xampp\htdocs\` (atau `/opt/lampp/htdocs/`).
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin → tab **Import** → pilih `database.sql` → Go. (Membuat database `supply_restoran` + data contoh.)
4. Jika user/password MySQL Anda bukan `root` / kosong, ubah di `config.php`.
5. Buka http://localhost/supply-restoran/

## Akun contoh
| Peran | Username | Password |
|---|---|---|
| Kitchen | kitchen | kitchen123 |
| Gudang | gudang | gudang123 |
| Pengadaan | pengadaan | pengadaan123 |

## Alur (sesuai use case SRS)
Kitchen buat **RO** → Gudang **Setujui/Tolak** → **Catat Bahan Keluar** (stok Gudang −, Kitchen +, RO Selesai)
→ Gudang buat **PO** ke Pengadaan → Pengadaan **pilih supplier & harga** (status Dipesan → Dikirim)
→ Gudang **Catat Bahan Masuk** (stok Gudang +, selisih dicatat, PO Selesai).

## Struktur
- `database.sql` — 13 tabel sesuai class diagram + `log_aktivitas`
- `config.php` — koneksi DB · `includes/` — fungsi, layout, menu per peran
- Halaman: `login, dashboard, stok, barang, supplier, ro_*, po_*, permintaan_detail, pemesanan_buat, riwayat_*, histori, laporan, panduan`

## Backup (NFR-7)
`mysqldump -u root supply_restoran > backup_$(date +%F).sql` — jadwalkan dengan Task Scheduler / cron.
