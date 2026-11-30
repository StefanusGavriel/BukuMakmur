<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
$r = @pg_query_params($conn, "DELETE FROM pemasok WHERE id_pemasok=$1", [$id]);
if ($r) flash('Supplier berhasil dihapus.');
else flash('Supplier tidak dapat dihapus karena memiliki riwayat pembelian.', 'error');
redirect('index.php');
