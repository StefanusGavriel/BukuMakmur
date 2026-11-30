<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Edit Barang';
$errors = []; $mode = 'edit';
$id = (int)($_GET['id'] ?? 0);

$res = pg_query_params($conn, "SELECT b.*, bk.tgl_kedaluwarsa, bk.suhu_simpan_celcius, pk.ukuran_dimensi, pk.jenis_plastik,
        CASE WHEN bk.id_barang IS NOT NULL THEN 'bahan_kue' ELSE 'plastik' END AS tipe
        FROM barang b LEFT JOIN bahan_kue bk ON bk.id_barang=b.id_barang
        LEFT JOIN plastik_kemasan pk ON pk.id_barang=b.id_barang WHERE b.id_barang=$1", [$id]);
$d = pg_fetch_assoc($res);
if (!$d) { flash('Barang tidak ditemukan.', 'error'); redirect('index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipe = $d['tipe'];
    $d = array_merge($d, $_POST); $d['tipe'] = $tipe;
    $nama = trim($_POST['nama_barang'] ?? '');
    $harga = $_POST['harga_jual'] ?? '';
    $stok = $_POST['stok_tersedia'] ?? '';

    if ($nama === '') $errors[] = 'Nama barang wajib diisi.';
    if (!is_numeric($harga) || $harga < 0) $errors[] = 'Harga jual tidak valid.';
    if (!ctype_digit((string)$stok)) $errors[] = 'Stok harus bilangan bulat >= 0.';
    if ($tipe === 'bahan_kue') {
        if (trim($_POST['tgl_kedaluwarsa'] ?? '') === '') $errors[] = 'Tanggal kedaluwarsa wajib diisi.';
        if (trim($_POST['suhu_simpan_celcius'] ?? '') === '') $errors[] = 'Suhu simpan wajib diisi.';
    } else {
        if (trim($_POST['ukuran_dimensi'] ?? '') === '') $errors[] = 'Ukuran/dimensi wajib diisi.';
        if (trim($_POST['jenis_plastik'] ?? '') === '') $errors[] = 'Jenis plastik wajib diisi.';
    }

    if (!$errors) {
        pg_query($conn, 'BEGIN');
        $ok = (bool)@pg_query_params($conn, "UPDATE barang SET nama_barang=$1, harga_jual=$2, stok_tersedia=$3 WHERE id_barang=$4", [$nama, $harga, $stok, $id]);
        if ($ok) {
            if ($tipe === 'bahan_kue')
                $ok = (bool)@pg_query_params($conn, "UPDATE bahan_kue SET tgl_kedaluwarsa=$1, suhu_simpan_celcius=$2 WHERE id_barang=$3", [$_POST['tgl_kedaluwarsa'], trim($_POST['suhu_simpan_celcius']), $id]);
            else
                $ok = (bool)@pg_query_params($conn, "UPDATE plastik_kemasan SET ukuran_dimensi=$1, jenis_plastik=$2 WHERE id_barang=$3", [trim($_POST['ukuran_dimensi']), trim($_POST['jenis_plastik']), $id]);
        }
        if ($ok) { pg_query($conn, 'COMMIT'); flash('Barang berhasil diperbarui.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
        pg_query($conn, 'ROLLBACK');
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Edit Barang #<?= $id ?></h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
