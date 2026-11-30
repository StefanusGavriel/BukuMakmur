<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
pg_query($conn, 'BEGIN');
// Kurangi stok sebesar jumlah yang pernah dibeli, lalu hapus nota (detail ikut terhapus via CASCADE)
$ok = @pg_query_params($conn, "UPDATE barang b SET stok_tersedia = b.stok_tersedia - d.jumlah
                               FROM detail_pembelian d WHERE d.id_barang = b.id_barang AND d.id_pembelian = $1", [$id])
   && @pg_query_params($conn, "DELETE FROM transaksi_pembelian WHERE id_pembelian=$1", [$id]);
if ($ok) { pg_query($conn, 'COMMIT'); flash("Nota pembelian #$id dihapus dan stok dikurangi kembali."); }
else {
    pg_query($conn, 'ROLLBACK');
    flash('Nota tidak dapat dihapus, kemungkinan stok barang sudah terpakai oleh penjualan.', 'error');
}
redirect('index.php');
