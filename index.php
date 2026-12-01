<?php
require_once __DIR__ . '/config/db.php';
$base = ''; $title = 'Dashboard';

$stat = fetch_rows($conn, "SELECT
    (SELECT COUNT(*) FROM transaksi_penjualan WHERE status_pesanan = 'Diproses') AS proses,
    (SELECT COUNT(*) FROM bahan_kue WHERE tgl_kedaluwarsa <= CURRENT_DATE + 30) AS segera,
    (SELECT COALESCE(SUM(total_bayar),0) FROM transaksi_penjualan WHERE status_pesanan = 'Selesai'
        AND date_trunc('month', tgl_penjualan::timestamp) = date_trunc('month', CURRENT_DATE::timestamp)) AS bulan_ini,
    (SELECT COUNT(*) FROM barang) AS n_barang,
    (SELECT COUNT(*) FROM pembeli) AS n_pelanggan,
    (SELECT id_penjualan FROM transaksi_penjualan ORDER BY tgl_penjualan DESC, id_penjualan DESC LIMIT 1) AS last_id,
    (SELECT tgl_penjualan FROM transaksi_penjualan ORDER BY tgl_penjualan DESC, id_penjualan DESC LIMIT 1) AS last_tgl");
$s = $stat ? $stat[0] : null;

$nota = fetch_rows($conn, "SELECT t.id_penjualan, t.tgl_penjualan, t.total_bayar, t.status_pesanan,
    COALESCE(p.nama_pembeli, 'Pelanggan umum') AS pelanggan
    FROM transaksi_penjualan t LEFT JOIN pembeli p ON p.id_pembeli = t.id_pembeli
    WHERE t.status_pesanan = 'Diproses'
    ORDER BY t.tgl_penjualan DESC, t.id_penjualan DESC LIMIT 10");
$kdl = fetch_rows($conn, "SELECT b.nama_barang, b.stok_tersedia, bk.tgl_kedaluwarsa, (bk.tgl_kedaluwarsa - CURRENT_DATE) AS sisa
    FROM bahan_kue bk JOIN barang b ON b.id_barang = bk.id_barang
    ORDER BY bk.tgl_kedaluwarsa LIMIT 5");
$stok = fetch_rows($conn, "SELECT nama_barang, stok_tersedia FROM barang ORDER BY stok_tersedia, nama_barang LIMIT 5");

include __DIR__ . '/layout/header.php';
?>
<div class="page-head">
  <h1>Dashboard</h1>
</div>

<?php if (!$s): ?>
  <div class="alert error" role="alert">Gagal membaca ringkasan: <?= h(db_error($conn)) ?></div>
<?php else: ?>
<div class="stats">
  <a class="stat" href="#nota-diproses"><div class="stat-top"><?= icon('receipt') ?>Penjualan</div><div class="stat-v"><?= (int)$s['proses'] ?></div><div class="stat-c">nota sedang diproses</div></a>
  <a class="stat" href="#kedaluwarsa"><div class="stat-top"><?= icon('calendar') ?>Kedaluwarsa</div><div class="stat-v <?= $s['segera'] > 0 ? 'alert-num' : '' ?>"><?= (int)$s['segera'] ?></div><div class="stat-c">bahan kue hampir atau sudah kedaluwarsa</div></a>
  <a class="stat" href="analisis/index.php"><div class="stat-top"><?= icon('wallet') ?>Total penjualan</div><div class="stat-v money"><?= rupiah($s['bulan_ini']) ?></div><div class="stat-c"><?= bulan_nama(date('n')) . ' ' . date('Y') ?>, nota selesai</div></a>
</div>
<?php endif; ?>

<div class="quick-grid section">
  <a class="quick" href="penjualan/create.php"><div class="stat-top"><?= icon('receipt') ?>Catat penjualan</div>
    <div class="stat-c"><?= $s && $s['last_id'] ? 'Nota terakhir #' . (int)$s['last_id'] . ', ' . tgl($s['last_tgl']) : 'Belum ada nota' ?></div></a>
  <a class="quick" href="barang/create.php"><div class="stat-top"><?= icon('box') ?>Tambah barang</div>
    <div class="stat-c"><?= $s ? (int)$s['n_barang'] . ' jenis barang tercatat' : '' ?></div></a>
  <a class="quick" href="pembeli/create.php"><div class="stat-top"><?= icon('users') ?>Tambah pelanggan</div>
    <div class="stat-c"><?= $s ? (int)$s['n_pelanggan'] . ' pelanggan tercatat' : '' ?></div></a>
</div>

<section class="section" id="nota-diproses" aria-labelledby="h-nota">
  <div class="section-head"><h2 id="h-nota">Nota diproses</h2><a class="link" href="penjualan/index.php">Semua nota</a></div>
  <?php if ($nota === null): ?>
    <div class="alert error" role="alert"><?= h(db_error($conn)) ?></div>
  <?php elseif (!$nota): ?>
    <div class="empty"><strong>Tidak ada nota yang sedang diproses</strong>Nota baru berstatus Diproses akan muncul di sini.</div>
  <?php else: ?>
  <div class="table-wrap"><table class="stack">
    <thead><tr><th>Nota</th><th>Tanggal</th><th>Pelanggan</th><th class="num">Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($nota as $r): ?>
      <tr>
        <td class="id" data-label="Nota"><a href="penjualan/show.php?id=<?= (int)$r['id_penjualan'] ?>">#<?= h($r['id_penjualan']) ?></a></td>
        <td data-label="Tanggal"><?= tgl_waktu($r['tgl_penjualan']) ?></td>
        <td data-label="Pelanggan"><?= h($r['pelanggan']) ?></td>
        <td class="num" data-label="Total"><?= rupiah($r['total_bayar']) ?></td>
        <td data-label="Status"><span class="badge warn"><?= h($r['status_pesanan']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="section" id="kedaluwarsa" aria-labelledby="h-kdl">
  <div class="section-head"><h2 id="h-kdl">Paling dekat kedaluwarsa</h2><a class="link" href="barang/index.php?tipe=bahan_kue">Semua bahan kue</a></div>
  <?php if ($kdl === null): ?>
    <div class="alert error" role="alert"><?= h(db_error($conn)) ?></div>
  <?php elseif (!$kdl): ?>
    <div class="empty"><strong>Belum ada bahan kue</strong>Tambahkan bahan kue agar masa kedaluwarsanya terpantau di sini.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Bahan kue</th><th>Kedaluwarsa</th><th class="num">Stok</th></tr></thead>
    <tbody>
    <?php foreach ($kdl as $r): $sisa = (int)$r['sisa']; ?>
      <tr>
        <td><?= h($r['nama_barang']) ?></td>
        <td><?= tgl($r['tgl_kedaluwarsa']) ?>
          <span class="badge <?= $sisa <= 30 ? 'warn' : 'ok' ?>"><?= $sisa < 0 ? 'Lewat ' . abs($sisa) . ' hari' : ($sisa === 0 ? 'Hari ini' : $sisa . ' hari lagi') ?></span></td>
        <td class="num"><?= h($r['stok_tersedia']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="section" id="stok" aria-labelledby="h-stok">
  <div class="section-head"><h2 id="h-stok">Stok paling sedikit</h2><a class="link" href="barang/index.php">Semua barang</a></div>
  <?php if ($stok === null): ?>
    <div class="alert error" role="alert"><?= h(db_error($conn)) ?></div>
  <?php elseif (!$stok): ?>
    <div class="empty"><strong>Belum ada barang</strong>Stok akan tampil setelah barang ditambahkan.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Barang</th><th class="num">Stok</th></tr></thead>
    <tbody>
    <?php foreach ($stok as $r): ?>
      <tr><td><?= h($r['nama_barang']) ?></td><td class="num"><?= h($r['stok_tersedia']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
