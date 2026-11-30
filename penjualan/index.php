<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Penjualan';

$q   = trim($_GET['q'] ?? '');
$tgl = trim($_GET['tgl'] ?? '');
$tglOk = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
if (!$tglOk) $tgl = '';

$where = []; $params = [];
if ($q !== '') {
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
    $n1 = count($params);
    $params[] = ltrim($q, '#');
    $n2 = count($params);
    $where[] = "(COALESCE(p.nama_pembeli, 'Pelanggan umum') ILIKE \$$n1 OR t.id_penjualan::text = \$$n2)";
}
if ($tgl !== '') {
    $params[] = $tgl;
    $where[] = "t.tgl_penjualan::date = \$" . count($params) . "::date";
}
$filtered = $where !== [];
$jml = fetch_rows($conn, "SELECT COUNT(*) FILTER (WHERE status_pesanan = 'Diproses') AS proses FROM transaksi_penjualan");
$nProses = $jml ? (int)$jml[0]['proses'] : 0;

$rows = fetch_rows($conn, "SELECT t.id_penjualan, t.tgl_penjualan, t.total_bayar, t.status_pesanan,
        COALESCE(p.nama_pembeli, 'Pelanggan umum') AS pelanggan, k.nama_karyawan,
        (SELECT COUNT(*) FROM detail_penjualan d WHERE d.id_penjualan = t.id_penjualan) AS jml_item
        FROM transaksi_penjualan t
        LEFT JOIN pembeli p ON p.id_pembeli = t.id_pembeli
        JOIN karyawan k ON k.id_karyawan = t.id_karyawan
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY t.tgl_penjualan DESC, t.id_penjualan DESC", $params);

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1>Penjualan</h1>
    <?php if ($nProses > 0): ?><p class="lead"><?= $nProses ?> nota sedang diproses</p><?php endif; ?>
  </div>
  <a class="btn" href="create.php">Catat penjualan</a>
</div>

<form class="search" method="get" role="search">
  <div class="field">
    <label for="q">Nomor nota atau nama pelanggan</label>
    <input id="q" type="search" name="q" value="<?= h($q) ?>" placeholder="contoh: 12 atau Budi">
  </div>
  <div class="field">
    <label for="tgl">Tanggal penjualan</label>
    <input id="tgl" type="date" name="tgl" value="<?= h($tgl) ?>">
  </div>
  <button class="btn" type="submit">Cari</button>
  <?php if ($filtered): ?><a class="btn gray" href="index.php">Reset</a><?php endif; ?>
</form>

<?php if ($rows === null): ?>
  <div class="alert error" role="alert">Gagal membaca data penjualan: <?= h(db_error($conn)) ?></div>
<?php elseif (!$rows): ?>
  <div class="empty">
    <?php if ($filtered): ?>
      <strong>Tidak ada nota yang cocok</strong>Periksa nomor nota, nama pelanggan, atau tanggalnya.<br><a class="btn gray" href="index.php">Reset pencarian</a>
    <?php else: ?>
      <strong>Belum ada nota penjualan</strong>Catat penjualan pertama untuk mulai membangun riwayat.<br><a class="btn" href="create.php">Catat penjualan</a>
    <?php endif; ?>
  </div>
<?php else: ?>
<p class="muted count"><?= count($rows) ?> nota<?= $filtered ? ' ditemukan' : '' ?></p>
<div class="table-wrap">
<table class="stack">
  <thead><tr><th>Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Kasir</th><th class="num">Item</th><th class="num">Total</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="id" data-label="Nota">#<?= h($r['id_penjualan']) ?></td>
    <td data-label="Tanggal"><?= tgl_waktu($r['tgl_penjualan']) ?></td>
    <td data-label="Pelanggan"><?= h($r['pelanggan']) ?></td>
    <td data-label="Kasir"><?= h($r['nama_karyawan']) ?></td>
    <td class="num" data-label="Item"><?= h($r['jml_item']) ?></td>
    <td class="num" data-label="Total"><?= rupiah($r['total_bayar']) ?></td>
    <td data-label="Status"><span class="badge <?= $r['status_pesanan'] === 'Selesai' ? 'ok' : 'warn' ?>"><?= h($r['status_pesanan']) ?></span></td>
    <td class="actions">
      <a class="btn sm gray" href="show.php?id=<?= (int)$r['id_penjualan'] ?>">Detail</a>
      <a class="btn sm edit" href="edit.php?id=<?= (int)$r['id_penjualan'] ?>">Edit</a>
      <a class="btn sm del" href="delete.php?id=<?= (int)$r['id_penjualan'] ?>" data-confirm="Hapus nota #<?= (int)$r['id_penjualan'] ?>? Stok barang akan dikembalikan.">Hapus</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
