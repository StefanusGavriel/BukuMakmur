<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
$r = @pg_query_params($conn, "DELETE FROM pembeli WHERE id_pembeli=$1", [$id]);
if ($r) flash('Pelanggan berhasil dihapus.');
else flash('Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi.', 'error');
redirect('index.php');
