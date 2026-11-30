<?php
// Form bersama: $d, $errors
?>
<form class="card" method="post">
  <?php foreach ($errors as $e): ?><div class="alert error"><?= h($e) ?></div><?php endforeach; ?>
  <label>Nama pelanggan *</label>
  <input type="text" name="nama_pembeli" maxlength="100" value="<?= h($d['nama_pembeli'] ?? '') ?>" required>
  <label>No. Telepon <span class="muted">(opsional, format : 08__)</span></label>
  <input type="text" name="no_telepon" maxlength="15" pattern="[0-9]*" value="<?= h($d['no_telepon'] ?? '') ?>">
  <label>Alamat <span class="muted">(opsional)</span></label>
  <input type="text" name="alamat" maxlength="255" value="<?= h($d['alamat'] ?? '') ?>">
  <p style="margin-top:18px">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn gray" href="index.php">Batal</a>
  </p>
</form>
