<?php
// Form bersama untuk create & edit barang. Variabel: $d (data), $mode ('create'|'edit'), $errors
$tipe = $d['tipe'] ?? 'bahan_kue';
?>
<form class="card" method="post" onsubmit="return cekForm()">
  <?php foreach ($errors as $e): ?><div class="alert error"><?= h($e) ?></div><?php endforeach; ?>

  <label>Nama Barang *</label>
  <input type="text" name="nama_barang" maxlength="100" value="<?= h($d['nama_barang'] ?? '') ?>" required>

  <label>Harga Jual (Rp) *</label>
  <input type="number" name="harga_jual" min="0" step="1" value="<?= h($d['harga_jual'] ?? '') ?>" required>

  <label>Stok Tersedia *</label>
  <input type="number" name="stok_tersedia" min="0" step="1" value="<?= h($d['stok_tersedia'] ?? 0) ?>" required>

  <label>Tipe Barang *</label>
  <?php if ($mode === 'edit'): ?>
    <input type="text" value="<?= $tipe === 'bahan_kue' ? 'Bahan Kue' : 'Plastik Kemasan' ?>" disabled>
    <input type="hidden" name="tipe" value="<?= h($tipe) ?>">
  <?php else: ?>
    <select name="tipe" id="tipe" onchange="toggleTipe()">
      <option value="bahan_kue" <?= $tipe === 'bahan_kue' ? 'selected' : '' ?>>Bahan Kue</option>
      <option value="plastik" <?= $tipe === 'plastik' ? 'selected' : '' ?>>Plastik Kemasan</option>
    </select>
  <?php endif; ?>

  <div id="box-bahan">
    <label>Tanggal Kedaluwarsa * <span class="muted"></span></label>
    <input type="date" name="tgl_kedaluwarsa" value="<?= h($d['tgl_kedaluwarsa'] ?? '') ?>">
    <label>Suhu simpan (°C) *</label>
    <input type="number" step="any" name="suhu_simpan_celcius" placeholder="contoh: 25" value="<?= h($d['suhu_simpan_celcius'] ?? '') ?>">
  </div>

  <div id="box-plastik">
    <label>Ukuran / Dimensi *</label>
    <input type="text" name="ukuran_dimensi" maxlength="50" placeholder="contoh: 30x40 cm" value="<?= h($d['ukuran_dimensi'] ?? '') ?>">
    <label>Jenis Plastik *</label>
    <input type="text" name="jenis_plastik" maxlength="10" placeholder="sesuai CHECK di database, mis. PP / PE" value="<?= h($d['jenis_plastik'] ?? '') ?>">
  </div>

  <p style="margin-top:18px">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn gray" href="index.php">Batal</a>
  </p>
</form>
<script>
function tipeSekarang(){ var s=document.getElementById('tipe'); return s ? s.value : '<?= h($tipe) ?>'; }
function toggleTipe(){
  var t = tipeSekarang();
  document.getElementById('box-bahan').style.display = t==='bahan_kue' ? 'block':'none';
  document.getElementById('box-plastik').style.display = t==='plastik' ? 'block':'none';
}
function cekForm(){
  var f=document.forms[0], t=tipeSekarang();
  if (t==='bahan_kue' && (!f.tgl_kedaluwarsa.value || !f.suhu_simpan_celcius.value.trim())) { alert('Tanggal kedaluwarsa dan suhu simpan wajib diisi.'); return false; }
  if (t==='plastik' && (!f.ukuran_dimensi.value.trim() || !f.jenis_plastik.value.trim())) { alert('Ukuran dan jenis plastik wajib diisi.'); return false; }
  return true;
}
toggleTipe();
</script>
