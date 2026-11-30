<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Pelanggan';

$q = trim($_GET['q'] ?? '');
$rows = fetch_rows($conn, "SELECT * FROM pembeli WHERE nama_pembeli ILIKE $1 ORDER BY id_pembeli", ['%' . addcslashes($q, '%_\\') . '%']);

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <h1>Pelanggan</h1>
  <a class="btn" href="create.php">Tambah pelanggan</a>
</div>

<form class="search" method="get" role="search">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nama pelanggan" aria-label="Cari nama pelanggan">
  <button class="btn gray" type="submit">Cari</button>
  <?php if ($q !== ''): ?><a class="btn gray" href="index.php">Reset</a><?php endif; ?>
</form>

<?php if ($rows === null): ?>
  <div class="alert error" role="alert">Gagal membaca data pelanggan: <?= h(db_error($conn)) ?></div>
<?php elseif (!$rows): ?>
  <div class="empty">
    <?php if ($q !== ''): ?>
      <strong>Tidak ada pelanggan bernama "<?= h($q) ?>"</strong>Coba kata kunci lain atau hapus pencarian.
    <?php else: ?>
      <strong>Belum ada pelanggan</strong>Nota tanpa pelanggan tercatat sebagai pelanggan umum.<br><a class="btn" href="create.php">Tambah pelanggan</a>
    <?php endif; ?>
  </div>
<?php else: ?>
<p class="muted count"><?= count($rows) ?> pelanggan</p>
<div class="table-wrap">
<table class="stack">
  <thead><tr><th>ID</th><th>Nama</th><th>No. telepon</th><th>Alamat</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="id" data-label="ID"><?= h($r['id_pembeli']) ?></td>
    <td data-label="Nama"><a class="name" href="show.php?id=<?= (int)$r['id_pembeli'] ?>"><?= h($r['nama_pembeli']) ?></a></td>
    <td data-label="Telepon"><?= h($r['no_telepon'] ?: '-') ?><?= kontak($r['no_telepon']) ?></td>
    <td data-label="Alamat"><?= h($r['alamat'] ?: '-') ?><?= peta($r['alamat']) ?></td>
    <td class="actions">
      <a class="btn sm gray" href="show.php?id=<?= (int)$r['id_pembeli'] ?>">Detail</a>
      <a class="btn sm edit" href="edit.php?id=<?= (int)$r['id_pembeli'] ?>">Edit</a>
      <a class="btn sm del" href="delete.php?id=<?= (int)$r['id_pembeli'] ?>" data-confirm="Hapus pelanggan <?= h($r['nama_pembeli']) ?>?">Hapus</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
