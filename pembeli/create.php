<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Tambah Pelanggan';
$errors = []; $d = $_POST ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_pembeli'] ?? '');
    $tel = trim($_POST['no_telepon'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') $errors[] = 'Nama pelanggan wajib diisi.';
    if ($tel !== '' && !ctype_digit($tel)) $errors[] = 'No. telepon hanya boleh angka.';
    if (!$errors) {
        $r = @pg_query_params($conn, "INSERT INTO pembeli (nama_pembeli, no_telepon, alamat) VALUES ($1,$2,$3)",
            [$nama, $tel === '' ? null : $tel, $alamat === '' ? null : $alamat]);
        if ($r) { flash('Pelanggan berhasil ditambahkan.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Tambah pelanggan</h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
