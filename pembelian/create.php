<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Catat Pembelian';
$errors = [];

$pemasok  = fetch_rows($conn, "SELECT id_pemasok, nama_pemasok FROM pemasok ORDER BY nama_pemasok") ?: [];
$karyawan = fetch_rows($conn, "SELECT id_karyawan, nama_karyawan FROM karyawan ORDER BY nama_karyawan") ?: [];
$barang   = fetch_rows($conn, "SELECT id_barang, nama_barang, stok_tersedia FROM barang ORDER BY nama_barang") ?: [];
$pilihPemasok = $_POST['id_pemasok'] ?? ($_GET['pemasok'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPemasok = (int)($_POST['id_pemasok'] ?? 0);
    $idKaryawan = (int)($_POST['id_karyawan'] ?? 0);

    // Gabungkan baris barang yang sama: jumlah dijumlah, harga memakai baris terakhir
    $items = [];
    foreach (($_POST['id_barang'] ?? []) as $i => $idb) {
        $idb = (int)$idb; $jml = (int)($_POST['jumlah'][$i] ?? 0);
        $hrg = (float)str_replace(',', '.', $_POST['harga'][$i] ?? '0');
        if ($idb > 0 && $jml > 0) {
            if ($hrg <= 0) { $errors[] = 'Harga beli harus lebih dari 0 untuk setiap barang.'; break; }
            $items[$idb] = ['jml' => ($items[$idb]['jml'] ?? 0) + $jml, 'hrg' => $hrg];
        }
    }
    if ($idPemasok <= 0) $errors[] = 'Supplier wajib dipilih.';
    if ($idKaryawan <= 0) $errors[] = 'Penanggung jawab wajib dipilih.';
    if (!$items && !$errors) $errors[] = 'Minimal satu barang dengan jumlah lebih dari 0.';

    if (!$errors) {
        pg_query($conn, 'BEGIN');
        $total = 0;
        foreach ($items as $it) $total += $it['jml'] * $it['hrg'];
        $r = @pg_query_params($conn, "INSERT INTO transaksi_pembelian (id_pemasok, id_karyawan, total_bayar) VALUES ($1,$2,$3) RETURNING id_pembelian",
            [$idPemasok, $idKaryawan, $total]);
        $ok = (bool)$r;
        if ($ok) {
            $idNota = pg_fetch_result($r, 0, 0);
            foreach ($items as $idb => $it) {
                $ok = $ok && @pg_query_params($conn, "INSERT INTO detail_pembelian (id_pembelian, id_barang, jumlah, harga_beli_satuan, subtotal) VALUES ($1,$2,$3,$4,$5)",
                            [$idNota, $idb, $it['jml'], $it['hrg'], $it['jml'] * $it['hrg']])
                         && @pg_query_params($conn, "UPDATE barang SET stok_tersedia = stok_tersedia + $1 WHERE id_barang=$2", [$it['jml'], $idb]);
                if (!$ok) break;
            }
        }
        if ($ok) { pg_query($conn, 'COMMIT'); flash("Pembelian #$idNota disimpan (total " . rupiah($total) . "). Stok sudah bertambah."); redirect('index.php'); }
        $errors[] = 'Gagal menyimpan: ' . db_error($conn);
        pg_query($conn, 'ROLLBACK');
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Catat pembelian stok</h1>
<?php if (!$pemasok): ?>
  <div class="empty"><strong>Belum ada supplier</strong>Tambahkan supplier dulu sebelum mencatat pembelian.<br><a class="btn" href="../pemasok/create.php">Tambah supplier</a></div>
<?php else: ?>
<form class="card" method="post" style="max-width:820px" onsubmit="return cekForm()">
  <?php foreach ($errors as $e): ?><div class="alert error" role="alert"><?= h($e) ?></div><?php endforeach; ?>

  <label for="id_pemasok">Supplier *</label>
  <select id="id_pemasok" name="id_pemasok" required>
    <option value="">Pilih supplier</option>
    <?php foreach ($pemasok as $p): ?>
      <option value="<?= $p['id_pemasok'] ?>" <?= (string)$pilihPemasok === (string)$p['id_pemasok'] ? 'selected' : '' ?>><?= h($p['nama_pemasok']) ?></option>
    <?php endforeach; ?>
  </select>

  <label for="id_karyawan">Penanggung jawab *</label>
  <select id="id_karyawan" name="id_karyawan" required>
    <option value="">Pilih karyawan</option>
    <?php foreach ($karyawan as $k): ?>
      <option value="<?= $k['id_karyawan'] ?>" <?= ($_POST['id_karyawan'] ?? '') == $k['id_karyawan'] ? 'selected' : '' ?>><?= h($k['nama_karyawan']) ?></option>
    <?php endforeach; ?>
  </select>

  <label>Barang yang dibeli *</label>
  <table id="tbl">
    <tr><th>Barang</th><th style="width:90px">Jumlah</th><th style="width:140px">Harga beli satuan</th><th class="num" style="width:130px">Subtotal</th><th style="width:40px"></th></tr>
  </table>
  <p><button type="button" class="btn gray sm" onclick="tambahBaris()">Tambah baris</button></p>
  <p><b>Total: <span id="total">Rp&nbsp;0</span></b></p>

  <button class="btn" type="submit">Simpan pembelian</button>
  <a class="btn gray" href="index.php">Batal</a>
</form>

<script>
var BARANG = <?= json_encode($barang) ?>;
function rp(n){ return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
function tambahBaris(idb, jml, hrg){
  var tr = document.createElement('tr');
  var opts = '<option value="">Pilih barang</option>' + BARANG.map(function(b){
    return '<option value="'+b.id_barang+'"'+(idb==b.id_barang?' selected':'')+'>'+
      b.nama_barang.replace(/</g,'&lt;')+' (stok '+b.stok_tersedia+')</option>';
  }).join('');
  tr.innerHTML = '<td><select name="id_barang[]" aria-label="Barang" onchange="hitung()">'+opts+'</select></td>'+
    '<td data-l="Jumlah"><input type="number" name="jumlah[]" aria-label="Jumlah" min="1" value="'+(jml||1)+'" oninput="hitung()"></td>'+
    '<td data-l="Harga beli satuan"><input type="number" name="harga[]" aria-label="Harga beli satuan" min="1" step="any" value="'+(hrg||'')+'" oninput="hitung()"></td>'+
    '<td class="num sub" data-l="Subtotal">Rp&nbsp;0</td>'+
    '<td><button type="button" class="btn del sm" aria-label="Hapus baris" onclick="this.closest(\'tr\').remove();hitung()">×</button></td>';
  document.getElementById('tbl').appendChild(tr); hitung();
}
function hitung(){
  var total = 0;
  document.querySelectorAll('#tbl tr').forEach(function(tr, i){
    if (i === 0) return;
    var ins = tr.querySelectorAll('input');
    var sub = (parseInt(ins[0].value) || 0) * (parseFloat(ins[1].value) || 0);
    tr.querySelector('.sub').textContent = rp(sub); total += sub;
  });
  document.getElementById('total').textContent = rp(total);
}
function cekForm(){
  var ada = false;
  document.querySelectorAll('#tbl tr').forEach(function(tr,i){ if(i>0 && tr.querySelector('select').value) ada = true; });
  if (!ada) { alert('Tambahkan minimal satu barang.'); return false; }
  return true;
}
<?php
$prev = [];
foreach (($_POST['id_barang'] ?? []) as $i => $idb) $prev[] = [(int)$idb, (int)($_POST['jumlah'][$i] ?? 1), $_POST['harga'][$i] ?? ''];
?>
var PREV = <?= json_encode($prev) ?>;
if (PREV.length) PREV.forEach(function(p){ tambahBaris(p[0], p[1], p[2]); }); else tambahBaris();
</script>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
