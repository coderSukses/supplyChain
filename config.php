<?php
// ===== Konfigurasi database (sesuaikan dengan XAMPP Anda) =====
const DB_HOST = '127.0.0.1';
const DB_NAME = 'supply_restoran';
const DB_USER = 'root';
const DB_PASS = '';          // default XAMPP: kosong
const APP_NAME = 'Supply Restoran';

date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL berjalan dan database.sql sudah di-import. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
