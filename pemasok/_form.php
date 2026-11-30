<?php
// Form bersama: $d, $errors
?>
<form class="card" method="post">
  <?php foreach ($errors as $e): ?><div class="alert error" role="alert"><?= h($e) ?></div><?php endforeach; ?>
  <label for="nama_pemasok">Nama supplier *</label>
  <input id="nama_pemasok" type="text" name="nama_pemasok" maxlength="100" value="<?= h($d['nama_pemasok'] ?? '') ?>" required>
  <label for="no_telepon">No. telepon * <span class="muted">(format : 08__)</span></label>
  <input id="no_telepon" type="text" inputmode="numeric" name="no_telepon" maxlength="13" pattern="[0-9]{10,13}" value="<?= h($d['no_telepon'] ?? '') ?>" required>
  <label for="alamat">Alamat *</label>
  <input id="alamat" type="text" name="alamat" maxlength="255" value="<?= h($d['alamat'] ?? '') ?>" required>
  <p style="margin-top:18px">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn gray" href="index.php">Batal</a>
  </p>
</form>
