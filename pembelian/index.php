<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Pembelian';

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
    $where[] = "(s.nama_pemasok ILIKE \$$n1 OR t.id_pembelian::text = \$$n2)";
}
if ($tgl !== '') {
    $params[] = $tgl;
    $where[] = "t.tgl_pembelian::date = \$" . count($params) . "::date";
}
$filtered = $where !== [];

$rows = fetch_rows($conn, "SELECT t.id_pembelian, t.tgl_pembelian, t.total_bayar, s.nama_pemasok, k.nama_karyawan,
        (SELECT COUNT(*) FROM detail_pembelian d WHERE d.id_pembelian = t.id_pembelian) AS jml_item
        FROM transaksi_pembelian t
        JOIN pemasok s ON s.id_pemasok = t.id_pemasok
        JOIN karyawan k ON k.id_karyawan = t.id_karyawan
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY t.tgl_pembelian DESC, t.id_pembelian DESC", $params);

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <h1>Pembelian</h1>
  <a class="btn" href="create.php">Catat pembelian</a>
</div>

<form class="search" method="get" role="search">
  <div class="field">
    <label for="q">Nomor nota atau nama supplier</label>
    <input id="q" type="search" name="q" value="<?= h($q) ?>" placeholder="contoh: 3 atau nama supplier">
  </div>
  <div class="field">
    <label for="tgl">Tanggal pembelian</label>
    <input id="tgl" type="date" name="tgl" value="<?= h($tgl) ?>">
  </div>
  <button class="btn" type="submit">Cari</button>
  <?php if ($filtered): ?><a class="btn gray" href="index.php">Reset</a><?php endif; ?>
</form>

<?php if ($rows === null): ?>
  <div class="alert error" role="alert">Gagal membaca data pembelian: <?= h(db_error($conn)) ?></div>
<?php elseif (!$rows): ?>
  <div class="empty">
    <?php if ($filtered): ?>
      <strong>Tidak ada nota pembelian yang cocok</strong>Periksa nomor nota, nama supplier, atau tanggalnya.<br><a class="btn gray" href="index.php">Reset pencarian</a>
    <?php else: ?>
      <strong>Belum ada pembelian stok</strong>Catat barang masuk dari supplier. Stok akan bertambah otomatis.<br><a class="btn" href="create.php">Catat pembelian</a>
    <?php endif; ?>
  </div>
<?php else: ?>
<p class="muted count"><?= count($rows) ?> nota<?= $filtered ? ' ditemukan' : '' ?></p>
<div class="table-wrap">
<table class="stack">
  <thead><tr><th>Nota</th><th>Tanggal</th><th>Supplier</th><th>Penanggung jawab</th><th class="num">Item</th><th class="num">Total</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="id" data-label="Nota">#<?= h($r['id_pembelian']) ?></td>
    <td data-label="Tanggal"><?= tgl_waktu($r['tgl_pembelian']) ?></td>
    <td data-label="Supplier"><?= h($r['nama_pemasok']) ?></td>
    <td data-label="Penanggung jawab"><?= h($r['nama_karyawan']) ?></td>
    <td class="num" data-label="Item"><?= h($r['jml_item']) ?></td>
    <td class="num" data-label="Total"><?= rupiah($r['total_bayar']) ?></td>
    <td class="actions">
      <a class="btn sm gray" href="show.php?id=<?= (int)$r['id_pembelian'] ?>">Detail</a>
      <a class="btn sm del" href="delete.php?id=<?= (int)$r['id_pembelian'] ?>" data-confirm="Hapus nota pembelian #<?= (int)$r['id_pembelian'] ?>? Stok barang akan dikurangi kembali.">Hapus</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
