<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Tambah Supplier';
$errors = []; $d = $_POST ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_pemasok'] ?? '');
    $tel = trim($_POST['no_telepon'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') $errors[] = 'Nama supplier wajib diisi.';
    if (!preg_match('/^\d{10,13}$/', $tel)) $errors[] = 'No. telepon harus 10 sampai 13 digit angka.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';
    if (!$errors) {
        $r = @pg_query_params($conn, "INSERT INTO pemasok (nama_pemasok, no_telepon, alamat) VALUES ($1,$2,$3)", [$nama, $tel, $alamat]);
        if ($r) { flash('Supplier berhasil ditambahkan.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Tambah supplier</h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
