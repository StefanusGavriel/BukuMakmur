<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Barang';

$q = trim($_GET['q'] ?? '');
$tipe = $_GET['tipe'] ?? 'semua';
if (!in_array($tipe, ['semua', 'bahan_kue', 'plastik'], true)) $tipe = 'semua';

$cnt = fetch_rows($conn, "SELECT COUNT(*) AS semua, COUNT(bk.id_barang) AS bahan_kue, COUNT(pk.id_barang) AS plastik,
        COUNT(*) FILTER (WHERE bk.tgl_kedaluwarsa <= CURRENT_DATE + 30) AS segera,
        COUNT(*) FILTER (WHERE b.stok_tersedia = 0) AS habis
        FROM barang b
        LEFT JOIN bahan_kue bk ON bk.id_barang = b.id_barang
        LEFT JOIN plastik_kemasan pk ON pk.id_barang = b.id_barang");
$c = $cnt ? $cnt[0] : null;

$where = ["b.nama_barang ILIKE $1"];
if ($tipe === 'bahan_kue') $where[] = 'bk.id_barang IS NOT NULL';
if ($tipe === 'plastik')   $where[] = 'pk.id_barang IS NOT NULL';
$rows = fetch_rows($conn, "SELECT b.id_barang, b.nama_barang, b.harga_jual, b.stok_tersedia,
               bk.tgl_kedaluwarsa, bk.suhu_simpan_celcius, (bk.tgl_kedaluwarsa - CURRENT_DATE) AS sisa,
               pk.ukuran_dimensi, pk.jenis_plastik,
               CASE WHEN bk.id_barang IS NOT NULL THEN 'Bahan kue' ELSE 'Plastik kemasan' END AS tipe
        FROM barang b
        LEFT JOIN bahan_kue bk ON bk.id_barang = b.id_barang
        LEFT JOIN plastik_kemasan pk ON pk.id_barang = b.id_barang
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.id_barang", ['%' . addcslashes($q, '%_\\') . '%']);

function tab_url($t, $q) {
    $p = [];
    if ($t !== 'semua') $p['tipe'] = $t;
    if ($q !== '') $p['q'] = $q;
    return 'index.php' . ($p ? '?' . http_build_query($p) : '');
}
function sisa_teks($sisa) { return $sisa < 0 ? 'Sudah lewat ' . abs($sisa) . ' hari' : ($sisa === 0 ? 'Kedaluwarsa hari ini' : $sisa . ' hari lagi'); }

$ringkas = [];
if ($c && $c['segera'] > 0) $ringkas[] = $c['segera'] . ' produk hampir atau sudah kedaluwarsa';
if ($c && $c['habis'] > 0)  $ringkas[] = $c['habis'] . ' stok habis';

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1>Barang</h1>
    <?php if ($ringkas): ?><p class="lead"><?= h(implode(' · ', $ringkas)) ?></p><?php endif; ?>
  </div>
  <a class="btn" href="create.php">Tambah barang</a>
</div>

<nav class="tabs" aria-label="Jenis barang">
  <?php foreach (['semua' => ['Semua', 'semua'], 'bahan_kue' => ['Bahan kue', 'bahan_kue'], 'plastik' => ['Plastik kemasan', 'plastik']] as $key => [$label, $col]): ?>
    <a href="<?= h(tab_url($key, $q)) ?>"<?= $tipe === $key ? ' aria-current="page"' : '' ?>><?= $label ?><?php if ($c): ?><span class="n"><?= (int)$c[$col] ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>

<form class="search" method="get" role="search">
  <?php if ($tipe !== 'semua'): ?><input type="hidden" name="tipe" value="<?= h($tipe) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nama barang" aria-label="Cari nama barang">
  <button class="btn gray" type="submit">Cari</button>
  <?php if ($q !== ''): ?><a class="btn gray" href="<?= h(tab_url($tipe, '')) ?>">Reset</a><?php endif; ?>
</form>

<?php if ($rows === null): ?>
  <div class="alert error" role="alert">Gagal membaca data barang: <?= h(db_error($conn)) ?></div>
<?php elseif (!$rows): ?>
  <div class="empty">
    <?php if ($q !== ''): ?>
      <strong>Tidak ada barang bernama "<?= h($q) ?>"</strong>Coba kata kunci lain atau hapus pencarian.
    <?php else: ?>
      <strong>Belum ada barang di kategori ini</strong>Tambahkan barang agar bisa dipakai di penjualan.<br><a class="btn" href="create.php">Tambah barang</a>
    <?php endif; ?>
  </div>
<?php else: ?>
<p class="muted count"><?= count($rows) ?> barang</p>
<div class="table-wrap">
<table class="stack">
  <thead><tr>
    <th>ID</th><th>Nama barang</th>
    <?php if ($tipe === 'semua'): ?><th>Tipe</th><?php endif; ?>
    <?php if ($tipe === 'bahan_kue'): ?><th>Kedaluwarsa</th><th>Suhu simpan</th><?php endif; ?>
    <?php if ($tipe === 'plastik'): ?><th>Ukuran</th><th>Jenis</th><?php endif; ?>
    <th class="num">Harga jual</th><th class="num">Stok</th><th>Aksi</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $adaTgl = $r['tgl_kedaluwarsa'] !== null; $sisa = (int)$r['sisa']; ?>
  <tr>
    <td class="id" data-label="ID"><?= h($r['id_barang']) ?></td>
    <td data-label="Nama"><span><?= h($r['nama_barang']) ?>
      <?php if ($tipe === 'semua' && $adaTgl && $sisa <= 30): ?><span class="sub"><span class="badge warn"><?= sisa_teks($sisa) ?></span></span><?php endif; ?></span></td>
    <?php if ($tipe === 'semua'): ?><td data-label="Tipe"><?= h($r['tipe']) ?></td><?php endif; ?>
    <?php if ($tipe === 'bahan_kue'): ?>
      <td data-label="Kedaluwarsa"><span><?= tgl($r['tgl_kedaluwarsa']) ?>
        <?php if ($sisa <= 30): ?><span class="sub"><span class="badge warn"><?= sisa_teks($sisa) ?></span></span><?php endif; ?></span></td>
      <td data-label="Suhu"><?= h($r['suhu_simpan_celcius']) ?> °C</td>
    <?php endif; ?>
    <?php if ($tipe === 'plastik'): ?>
      <td data-label="Ukuran"><?= h($r['ukuran_dimensi']) ?></td>
      <td data-label="Jenis"><?= h($r['jenis_plastik']) ?></td>
    <?php endif; ?>
    <td class="num" data-label="Harga"><?= rupiah($r['harga_jual']) ?></td>
    <td class="num" data-label="Stok"><?= $r['stok_tersedia'] == 0 ? '<span class="badge warn">Habis</span>' : h($r['stok_tersedia']) ?></td>
    <td class="actions">
      <a class="btn sm edit" href="edit.php?id=<?= (int)$r['id_barang'] ?>">Edit</a>
      <a class="btn sm del" href="delete.php?id=<?= (int)$r['id_barang'] ?>" data-confirm="Hapus barang <?= h($r['nama_barang']) ?>?">Hapus</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
