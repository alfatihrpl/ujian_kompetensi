<?php
// ============================================================
// Koneksi MySQL untuk aplikasi penjadwalan kapal.
// Impor database/penjadwalan_kapal.sql sebelum menjalankan aplikasi.
// ============================================================

mysqli_report(MYSQLI_REPORT_OFF);

const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'penjadwalan_kapal';

$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    $pesan = htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8');
    die(
        '<h2>Koneksi database gagal</h2>' .
        '<p>Pesan MySQL: <strong>' . $pesan . '</strong></p>' .
        '<p>Periksa tiga hal ini:</p>' .
        '<ol>' .
        '<li>MySQL sudah menyala (Laragon: Start All, XAMPP: Start MySQL).</li>' .
        '<li>Database <code>penjadwalan_kapal</code> sudah diimpor dari <code>database/penjadwalan_kapal.sql</code>.</li>' .
        '<li>User <code>root</code> dan password di <code>config/database.php</code> sudah benar.</li>' .
        '</ol>'
    );
}

mysqli_set_charset($koneksi, 'utf8mb4');
