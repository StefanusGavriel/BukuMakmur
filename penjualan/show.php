<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Detail nota';
$id = (int)($_GET['id'] ?? 0);
$t = pg_fetch_assoc(pg_query_params($conn, "SELECT t.*, COALESCE(p.nama_pembeli,'Pelanggan umum') AS pelanggan, k.nama_karyawan
        FROM transaksi_penjualan t LEFT JOIN pembeli p ON p.id_pembeli=t.id_pembeli
        JOIN karyawan k ON k.id_karyawan=t.id_karyawan WHERE t.id_penjualan=$1", [$id]));
if (!$t) { flash('Nota tidak ditemukan.', 'error'); redirect('index.php'); }
$det = fetch_rows($conn, "SELECT b.nama_barang, d.jumlah, d.subtotal FROM detail_penjualan d JOIN barang b ON b.id_barang=d.id_barang WHERE d.id_penjualan=$1 ORDER BY b.nama_barang", [$id]);
include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1>Nota #<?= $id ?></h1>
    <p class="lead"><?= tgl_waktu($t['tgl_penjualan']) ?></p>
  </div>
  <div class="actions">
    <a class="btn gray" href="index.php">Kembali</a>
    <a class="btn edit" href="edit.php?id=<?= $id ?>">Edit nota</a>
  </div>
</div>

<dl class="meta">
  <div><dt>Pelanggan</dt><dd><?= h($t['pelanggan']) ?></dd></div>
  <div><dt>Kasir</dt><dd><?= h($t['nama_karyawan']) ?></dd></div>
  <div><dt>Status</dt><dd><span class="badge <?= $t['status_pesanan'] === 'Selesai' ? 'ok' : 'warn' ?>"><?= h($t['status_pesanan']) ?></span></dd></div>
  <div><dt>Total bayar</dt><dd class="id" style="color:var(--ink)"><?= rupiah($t['total_bayar']) ?></dd></div>
</dl>

<?php if ($det === null): ?>
  <div class="alert error" role="alert">Gagal membaca rincian: <?= h(db_error($conn)) ?></div>
<?php elseif (!$det): ?>
  <div class="empty"><strong>Nota ini tidak punya rincian barang</strong></div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
  <tbody>
  <?php foreach ($det as $r): ?>
    <tr><td><?= h($r['nama_barang']) ?></td><td class="num"><?= h($r['jumlah']) ?></td><td class="num"><?= rupiah($r['subtotal']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="2" class="num">Total bayar</th><th class="num"><?= rupiah($t['total_bayar']) ?></th></tr></tfoot>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
