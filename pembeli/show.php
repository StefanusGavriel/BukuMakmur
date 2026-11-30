<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Detail pelanggan';
$id = (int)($_GET['id'] ?? 0);
$p = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM pembeli WHERE id_pembeli=$1", [$id]));
if (!$p) { flash('Pelanggan tidak ditemukan.', 'error'); redirect('index.php'); }

$ring = fetch_rows($conn, "SELECT COUNT(*) AS n_nota,
        COALESCE(SUM(total_bayar) FILTER (WHERE status_pesanan = 'Selesai'), 0) AS total,
        MAX(tgl_penjualan) AS terakhir
        FROM transaksi_penjualan WHERE id_pembeli = $1", [$id]);
$r0 = $ring ? $ring[0] : ['n_nota' => 0, 'total' => 0, 'terakhir' => null];
$nota = fetch_rows($conn, "SELECT t.id_penjualan, t.tgl_penjualan, t.total_bayar, t.status_pesanan,
        (SELECT COUNT(*) FROM detail_penjualan d WHERE d.id_penjualan = t.id_penjualan) AS jml_item
        FROM transaksi_penjualan t WHERE t.id_pembeli = $1
        ORDER BY t.tgl_penjualan DESC, t.id_penjualan DESC", [$id]);
include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= h($p['nama_pembeli']) ?></h1>
    <p class="lead"><?= h($p['alamat'] ?: 'Alamat belum diisi') ?><?= peta($p['alamat']) ?></p>
  </div>
  <div class="head-actions">
    <a class="btn gray" href="index.php">Kembali</a>
    <a class="btn edit" href="edit.php?id=<?= $id ?>">Edit</a>
  </div>
</div>

<dl class="meta">
  <div><dt>No. telepon</dt><dd><?= h($p['no_telepon'] ?: '-') ?><?= kontak($p['no_telepon'], 'Halo ' . $p['nama_pembeli'] . ', ') ?></dd></div>
  <div><dt>Total belanja</dt><dd class="id" style="color:var(--ink)"><?= rupiah($r0['total']) ?></dd></div>
  <div><dt>Jumlah nota</dt><dd><?= (int)$r0['n_nota'] ?></dd></div>
  <div><dt>Belanja terakhir</dt><dd><?= tgl($r0['terakhir']) ?></dd></div>
</dl>
<p class="muted">Total belanja hanya menghitung nota berstatus Selesai.</p>

<h2 class="sec-title">Riwayat nota</h2>
<?php if ($nota === null): ?>
  <div class="alert error" role="alert">Gagal membaca riwayat: <?= h(db_error($conn)) ?></div>
<?php elseif (!$nota): ?>
  <div class="empty"><strong>Belum ada nota untuk pelanggan ini</strong><a class="btn" href="../penjualan/create.php">Catat penjualan</a></div>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Nota</th><th>Tanggal</th><th class="num">Item</th><th class="num">Total</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($nota as $r): ?>
  <tr>
    <td class="id" data-label="Nota">#<?= h($r['id_penjualan']) ?></td>
    <td data-label="Tanggal"><?= tgl_waktu($r['tgl_penjualan']) ?></td>
    <td class="num" data-label="Item"><?= h($r['jml_item']) ?></td>
    <td class="num" data-label="Total"><?= rupiah($r['total_bayar']) ?></td>
    <td data-label="Status"><span class="badge <?= $r['status_pesanan'] === 'Selesai' ? 'ok' : 'warn' ?>"><?= h($r['status_pesanan']) ?></span></td>
    <td class="actions"><a class="btn sm gray" href="../penjualan/show.php?id=<?= (int)$r['id_penjualan'] ?>">Detail</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
