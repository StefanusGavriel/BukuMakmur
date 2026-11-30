<?php
// Konfigurasi koneksi PostgreSQL (bisa di-override lewat environment variable)
$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '5432';
$dbname   = getenv('DB_NAME') ?: 'Toko_Makmur_Klender';
$user     = getenv('DB_USER') ?: 'postgres';
$password = getenv('DB_PASS') ?: 'Ben10alien1234';

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");
if (!$conn) {
    die("Koneksi gagal: " . pg_last_error());
}

pg_query($conn, "SET search_path TO public");

require_once __DIR__ . '/helpers.php';
?>
