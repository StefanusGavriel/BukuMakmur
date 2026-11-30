<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Detail supplier';
$id = (int)($_GET['id'] ?? 0);
$p = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM pemasok WHERE id_pemasok=$1", [$id]));
if (!$p) { flash('Supplier tidak ditemukan.', 'error'); redirect('index.php'); }

$ring = fetch_rows($conn, "SELECT COUNT(*) AS n_nota, COALESCE(SUM(total_bayar), 0) AS total, MAX(tgl_pembelian) AS terakhir
        FROM transaksi_pembelian WHERE id_pemasok = $1", [$id]);
$r0 = $ring ? $ring[0] : ['n_nota' => 0, 'total' => 0, 'terakhir' => null];
$nota = fetch_rows($conn, "SELECT t.id_pembelian, t.tgl_pembelian, t.total_bayar,
        (SELECT COUNT(*) FROM detail_pembelian d WHERE d.id_pembelian = t.id_pembelian) AS jml_item
        FROM transaksi_pembelian t WHERE t.id_pemasok = $1
        ORDER BY t.tgl_pembelian DESC, t.id_pembelian DESC", [$id]);
$brg = fetch_rows($conn, "SELECT b.nama_barang, SUM(d.jumlah) AS total_jumlah,
        (SELECT d2.harga_beli_satuan FROM detail_pembelian d2 JOIN transaksi_pembelian t2 ON t2.id_pembelian = d2.id_pembelian
          WHERE d2.id_barang = b.id_barang AND t2.id_pemasok = $1
          ORDER BY t2.tgl_pembelian DESC, t2.id_pembelian DESC LIMIT 1) AS harga_terakhir
        FROM detail_pembelian d
        JOIN transaksi_pembelian t ON t.id_pembelian = d.id_pembelian
        JOIN barang b ON b.id_barang = d.id_barang
        WHERE t.id_pemasok = $1 GROUP BY b.id_barang, b.nama_barang ORDER BY b.nama_barang", [$id]);
include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= h($p['nama_pemasok']) ?></h1>
    <p class="lead"><?= h($p['alamat']) ?><?= peta($p['alamat']) ?></p>
  </div>
  <div class="head-actions">
    <a class="btn gray" href="index.php">Kembali</a>
    <a class="btn" href="../pembelian/create.php?pemasok=<?= $id ?>">Catat pembelian</a>
    <a class="btn edit" href="edit.php?id=<?= $id ?>">Edit</a>
  </div>
</div>

<dl class="meta">
  <div><dt>No. telepon</dt><dd><?= h($p['no_telepon']) ?><?= kontak($p['no_telepon'], 'Halo ' . $p['nama_pemasok'] . ', saya dari Toko Makmur Klender. ') ?></dd></div>
  <div><dt>Total pembelian</dt><dd class="id" style="color:var(--ink)"><?= rupiah($r0['total']) ?></dd></div>
  <div><dt>Jumlah nota</dt><dd><?= (int)$r0['n_nota'] ?></dd></div>
  <div><dt>Pembelian terakhir</dt><dd><?= tgl($r0['terakhir']) ?></dd></div>
</dl>

<h2 class="sec-title">Barang yang pernah dipasok</h2>
<?php if ($brg === null): ?>
  <div class="alert error" role="alert">Gagal membaca data: <?= h(db_error($conn)) ?></div>
<?php elseif (!$brg): ?>
  <div class="empty"><strong>Belum ada barang dari supplier ini</strong>Daftar muncul setelah ada pembelian yang dicatat.</div>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Barang</th><th class="num">Total dibeli</th><th class="num">Harga beli terakhir</th></tr></thead>
  <tbody>
  <?php foreach ($brg as $r): ?>
  <tr>
    <td data-label="Barang"><?= h($r['nama_barang']) ?></td>
    <td class="num" data-label="Total dibeli"><?= h($r['total_jumlah']) ?></td>
    <td class="num" data-label="Harga beli terakhir"><?= rupiah($r['harga_terakhir']) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<h2 class="sec-title">Riwayat pembelian</h2>
<?php if ($nota === null): ?>
  <div class="alert error" role="alert">Gagal membaca riwayat: <?= h(db_error($conn)) ?></div>
<?php elseif (!$nota): ?>
  <div class="empty"><strong>Belum ada pembelian dari supplier ini</strong><a class="btn" href="../pembelian/create.php?pemasok=<?= $id ?>">Catat pembelian</a></div>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Nota</th><th>Tanggal</th><th class="num">Item</th><th class="num">Total</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($nota as $r): ?>
  <tr>
    <td class="id" data-label="Nota">#<?= h($r['id_pembelian']) ?></td>
    <td data-label="Tanggal"><?= tgl_waktu($r['tgl_pembelian']) ?></td>
    <td class="num" data-label="Item"><?= h($r['jml_item']) ?></td>
    <td class="num" data-label="Total"><?= rupiah($r['total_bayar']) ?></td>
    <td class="actions"><a class="btn sm gray" href="../pembelian/show.php?id=<?= (int)$r['id_pembelian'] ?>">Detail</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
