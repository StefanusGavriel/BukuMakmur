<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
pg_query($conn, 'BEGIN');
// Kembalikan stok, lalu hapus nota (detail ikut terhapus via ON DELETE CASCADE)
$ok = @pg_query_params($conn, "UPDATE barang b SET stok_tersedia = b.stok_tersedia + d.jumlah
                              FROM detail_penjualan d WHERE d.id_barang = b.id_barang AND d.id_penjualan = $1", [$id])
   && @pg_query_params($conn, "DELETE FROM transaksi_penjualan WHERE id_penjualan=$1", [$id]);
if ($ok) { pg_query($conn, 'COMMIT'); flash("Nota #$id dihapus dan stok dikembalikan."); }
else { pg_query($conn, 'ROLLBACK'); flash('Gagal menghapus nota: ' . db_error($conn), 'error'); }
redirect('index.php');
