<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Supplier';

$q = trim($_GET['q'] ?? '');
$rows = fetch_rows($conn, "SELECT * FROM pemasok WHERE nama_pemasok ILIKE $1 ORDER BY id_pemasok", ['%' . addcslashes($q, '%_\\') . '%']);

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <h1>Supplier</h1>
  <a class="btn" href="create.php">Tambah supplier</a>
</div>

<form class="search" method="get" role="search">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nama supplier" aria-label="Cari nama supplier">
  <button class="btn gray" type="submit">Cari</button>
  <?php if ($q !== ''): ?><a class="btn gray" href="index.php">Reset</a><?php endif; ?>
</form>

<?php if ($rows === null): ?>
  <div class="alert error" role="alert">Gagal membaca data supplier: <?= h(db_error($conn)) ?></div>
<?php elseif (!$rows): ?>
  <div class="empty">
    <?php if ($q !== ''): ?>
      <strong>Tidak ada supplier bernama "<?= h($q) ?>"</strong>Coba kata kunci lain atau hapus pencarian.
    <?php else: ?>
      <strong>Belum ada supplier</strong>Tambahkan supplier pertama untuk mulai mencatat pembelian stok.<br><a class="btn" href="create.php">Tambah supplier</a>
    <?php endif; ?>
  </div>
<?php else: ?>
<p class="muted count"><?= count($rows) ?> supplier</p>
<div class="table-wrap">
<table class="stack">
  <thead><tr><th>ID</th><th>Nama</th><th>No. telepon</th><th>Alamat</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="id" data-label="ID"><?= h($r['id_pemasok']) ?></td>
    <td data-label="Nama"><a class="name" href="show.php?id=<?= (int)$r['id_pemasok'] ?>"><?= h($r['nama_pemasok']) ?></a></td>
    <td data-label="Telepon"><?= h($r['no_telepon'] ?: '-') ?><?= kontak($r['no_telepon']) ?></td>
    <td data-label="Alamat"><?= h($r['alamat'] ?: '-') ?><?= peta($r['alamat']) ?></td>
    <td class="actions">
      <a class="btn sm gray" href="show.php?id=<?= (int)$r['id_pemasok'] ?>">Detail</a>
      <a class="btn sm edit" href="edit.php?id=<?= (int)$r['id_pemasok'] ?>">Edit</a>
      <a class="btn sm del" href="delete.php?id=<?= (int)$r['id_pemasok'] ?>" data-confirm="Hapus supplier <?= h($r['nama_pemasok']) ?>?">Hapus</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
