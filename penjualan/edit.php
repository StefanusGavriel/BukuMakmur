<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Edit Nota';
$errors = []; $id = (int)($_GET['id'] ?? 0);
$STATUS = ['Diproses', 'Selesai', 'Dibatalkan'];
$d = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM transaksi_penjualan WHERE id_penjualan=$1", [$id]));
if (!$d) { flash('Nota tidak ditemukan.', 'error'); redirect('index.php'); }
$pembeli  = pg_fetch_all(pg_query($conn, "SELECT id_pembeli, nama_pembeli FROM pembeli ORDER BY nama_pembeli")) ?: [];
$karyawan = pg_fetch_all(pg_query($conn, "SELECT id_karyawan, nama_karyawan FROM karyawan ORDER BY nama_karyawan")) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = array_merge($d, $_POST);
    $idPembeli = $_POST['id_pembeli'] !== '' ? (int)$_POST['id_pembeli'] : null;
    $idKaryawan = (int)($_POST['id_karyawan'] ?? 0);
    $status = $_POST['status_pesanan'] ?? '';
    if ($idKaryawan <= 0) $errors[] = 'Kasir wajib dipilih.';
    if (!in_array($status, $STATUS, true)) $errors[] = 'Status tidak valid.';
    if (!$errors) {
        $r = @pg_query_params($conn, "UPDATE transaksi_penjualan SET id_pembeli=$1, id_karyawan=$2, status_pesanan=$3 WHERE id_penjualan=$4",
            [$idPembeli, $idKaryawan, $status, $id]);
        if ($r) { flash('Nota berhasil diperbarui.'); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Edit Nota #<?= $id ?></h1>
<p class="muted">Rincian barang tidak dapat diubah; hapus nota lalu buat ulang bila ada kesalahan item.</p>
<form class="card" method="post">
  <?php foreach ($errors as $e): ?><div class="alert error"><?= h($e) ?></div><?php endforeach; ?>
  <label>Pelanggan</label>
  <select name="id_pembeli">
    <option value="">Pelanggan umum</option>
    <?php foreach ($pembeli as $p): ?>
      <option value="<?= $p['id_pembeli'] ?>" <?= (string)$d['id_pembeli'] === (string)$p['id_pembeli'] ? 'selected' : '' ?>><?= h($p['nama_pembeli']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Kasir *</label>
  <select name="id_karyawan" required>
    <?php foreach ($karyawan as $k): ?>
      <option value="<?= $k['id_karyawan'] ?>" <?= (string)$d['id_karyawan'] === (string)$k['id_karyawan'] ? 'selected' : '' ?>><?= h($k['nama_karyawan']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Status Pesanan *</label>
  <select name="status_pesanan">
    <?php foreach ($STATUS as $s): ?><option <?= $d['status_pesanan'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>
  <p style="margin-top:18px">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn gray" href="index.php">Batal</a>
  </p>
</form>
<?php include __DIR__ . '/../layout/footer.php'; ?>
