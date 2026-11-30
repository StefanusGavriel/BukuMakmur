<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Detail pembelian';
$id = (int)($_GET['id'] ?? 0);
$t = pg_fetch_assoc(pg_query_params($conn, "SELECT t.*, s.nama_pemasok, k.nama_karyawan
        FROM transaksi_pembelian t JOIN pemasok s ON s.id_pemasok = t.id_pemasok
        JOIN karyawan k ON k.id_karyawan = t.id_karyawan WHERE t.id_pembelian = $1", [$id]));
if (!$t) { flash('Nota pembelian tidak ditemukan.', 'error'); redirect('index.php'); }
$det = fetch_rows($conn, "SELECT b.nama_barang, d.jumlah, d.harga_beli_satuan, d.subtotal
        FROM detail_pembelian d JOIN barang b ON b.id_barang = d.id_barang
        WHERE d.id_pembelian = $1 ORDER BY b.nama_barang", [$id]);
include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1>Pembelian #<?= $id ?></h1>
    <p class="lead"><?= tgl_waktu($t['tgl_pembelian']) ?></p>
  </div>
  <div class="head-actions"><a class="btn gray" href="index.php">Kembali</a></div>
</div>

<dl class="meta">
  <div><dt>Supplier</dt><dd><a class="name" href="../pemasok/show.php?id=<?= (int)$t['id_pemasok'] ?>"><?= h($t['nama_pemasok']) ?></a></dd></div>
  <div><dt>Penanggung jawab</dt><dd><?= h($t['nama_karyawan']) ?></dd></div>
  <div><dt>Total bayar</dt><dd class="id" style="color:var(--ink)"><?= rupiah($t['total_bayar']) ?></dd></div>
</dl>

<?php if ($det === null): ?>
  <div class="alert error" role="alert">Gagal membaca rincian: <?= h(db_error($conn)) ?></div>
<?php elseif (!$det): ?>
  <div class="empty"><strong>Nota ini tidak punya rincian barang</strong></div>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga beli</th><th class="num">Subtotal</th></tr></thead>
  <tbody>
  <?php foreach ($det as $r): ?>
    <tr>
      <td data-label="Barang"><?= h($r['nama_barang']) ?></td>
      <td class="num" data-label="Jumlah"><?= h($r['jumlah']) ?></td>
      <td class="num" data-label="Harga beli"><?= rupiah($r['harga_beli_satuan']) ?></td>
      <td class="num" data-label="Subtotal"><?= rupiah($r['subtotal']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="3" class="num">Total bayar</th><th class="num"><?= rupiah($t['total_bayar']) ?></th></tr></tfoot>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
