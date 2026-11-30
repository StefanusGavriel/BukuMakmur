<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
// bahan_kue / plastik_kemasan terhapus otomatis (ON DELETE CASCADE); detail transaksi memblokir (RESTRICT)
$r = @pg_query_params($conn, "DELETE FROM barang WHERE id_barang=$1", [$id]);
if ($r) flash('Barang berhasil dihapus.');
else flash('Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi.', 'error');
redirect('index.php');
