<?php
/**
 * Koneksi Database — SPK TOPSIS SMAN 14 Medan
 *
 * File contoh (koneksi.example.php). Salin sebagai koneksi.php
 * lalu sesuaikan username/password untuk environment Anda.
 */

// Base URL proyek (sesuaikan kalau folder berbeda)
define('BASE_URL', 'http://localhost/spk-topsis-sman14/');
define('APP_NAME', 'SPK Siswa Berprestasi SMAN 14 Medan');

// Konfigurasi DB
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'spk_topsis_sman14';

// Koneksi mysqli
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:20px;background:#fee;color:#900;border:1px solid #900;border-radius:8px;margin:20px;">
        <h3>Koneksi Database Gagal</h3>
        <p><b>Error:</b> ' . htmlspecialchars($conn->connect_error) . '</p>
        <p>Pastikan MySQL di XAMPP sudah running dan database <b>' . $DB_NAME . '</b> sudah dibuat.</p>
    </div>');
}

$conn->set_charset('utf8mb4');

// Zona waktu
date_default_timezone_set('Asia/Jakarta');
?>
