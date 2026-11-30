<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Tambah Barang';
$errors = []; $mode = 'create'; $d = $_POST ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_barang'] ?? '');
    $harga = $_POST['harga_jual'] ?? '';
    $stok = $_POST['stok_tersedia'] ?? '';
    $tipe = $_POST['tipe'] ?? '';

    if ($nama === '') $errors[] = 'Nama barang wajib diisi.';
    if (!is_numeric($harga) || $harga < 0) $errors[] = 'Harga jual tidak valid.';
    if (!ctype_digit((string)$stok)) $errors[] = 'Stok harus bilangan bulat >= 0.';
    if ($tipe === 'bahan_kue') {
        if (trim($_POST['tgl_kedaluwarsa'] ?? '') === '') $errors[] = 'Tanggal kedaluwarsa wajib diisi.';
        if (trim($_POST['suhu_simpan_celcius'] ?? '') === '') $errors[] = 'Suhu simpan wajib diisi.';
    } elseif ($tipe === 'plastik') {
        if (trim($_POST['ukuran_dimensi'] ?? '') === '') $errors[] = 'Ukuran/dimensi wajib diisi.';
        if (trim($_POST['jenis_plastik'] ?? '') === '') $errors[] = 'Jenis plastik wajib diisi.';
    } else $errors[] = 'Tipe barang tidak valid.';

    if (!$errors) {
        pg_query($conn, 'BEGIN');
        $ok = true;
        $r = @pg_query_params($conn, "INSERT INTO barang (nama_barang, harga_jual, stok_tersedia) VALUES ($1,$2,$3) RETURNING id_barang", [$nama, $harga, $stok]);
        if ($r) {
            $id = pg_fetch_result($r, 0, 0);
            if ($tipe === 'bahan_kue')
                $r2 = @pg_query_params($conn, "INSERT INTO bahan_kue (id_barang, tgl_kedaluwarsa, suhu_simpan_celcius) VALUES ($1,$2,$3)", [$id, $_POST['tgl_kedaluwarsa'], trim($_POST['suhu_simpan_celcius'])]);
            else
                $r2 = @pg_query_params($conn, "INSERT INTO plastik_kemasan (id_barang, ukuran_dimensi, jenis_plastik) VALUES ($1,$2,$3)", [$id, trim($_POST['ukuran_dimensi']), trim($_POST['jenis_plastik'])]);
            $ok = (bool)$r2;
        } else $ok = false;

        if ($ok) { pg_query($conn, 'COMMIT'); flash('Barang berhasil ditambahkan.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
        pg_query($conn, 'ROLLBACK');
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Tambah Barang</h1>
<?php include __DIR__ . '/_form.php'; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
