<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Edit Pelanggan';
$errors = []; $id = (int)($_GET['id'] ?? 0);
$d = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM pembeli WHERE id_pembeli=$1", [$id]));
if (!$d) { flash('Pelanggan tidak ditemukan.', 'error'); redirect('index.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = array_merge($d, $_POST);
    $nama = trim($_POST['nama_pembeli'] ?? '');
    $tel = trim($_POST['no_telepon'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') $errors[] = 'Nama pelanggan wajib diisi.';
    if ($tel !== '' && !ctype_digit($tel)) $errors[] = 'No. telepon hanya boleh angka.';
    if (!$errors) {
        $r = @pg_query_params($conn, "UPDATE pembeli SET nama_pembeli=$1, no_telepon=$2, alamat=$3 WHERE id_pembeli=$4",
            [$nama, $tel === '' ? null : $tel, $alamat === '' ? null : $alamat, $id]);
        if ($r) { flash('Pelanggan berhasil diperbarui.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Edit pelanggan #<?= $id ?></h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
