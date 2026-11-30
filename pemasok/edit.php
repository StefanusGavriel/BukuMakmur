<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Edit Supplier';
$errors = []; $id = (int)($_GET['id'] ?? 0);
$d = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM pemasok WHERE id_pemasok=$1", [$id]));
if (!$d) { flash('Supplier tidak ditemukan.', 'error'); redirect('index.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = array_merge($d, $_POST);
    $nama = trim($_POST['nama_pemasok'] ?? '');
    $tel = trim($_POST['no_telepon'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') $errors[] = 'Nama supplier wajib diisi.';
    if (!preg_match('/^\d{10,13}$/', $tel)) $errors[] = 'No. telepon harus 10 sampai 13 digit angka.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';
    if (!$errors) {
        $r = @pg_query_params($conn, "UPDATE pemasok SET nama_pemasok=$1, no_telepon=$2, alamat=$3 WHERE id_pemasok=$4", [$nama, $tel, $alamat, $id]);
        if ($r) { flash('Supplier berhasil diperbarui.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Edit supplier #<?= $id ?></h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
