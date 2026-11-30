<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Transaksi Baru';
$errors = [];
$STATUS = ['Diproses', 'Selesai', 'Dibatalkan'];

$pembeli  = pg_fetch_all(pg_query($conn, "SELECT id_pembeli, nama_pembeli FROM pembeli ORDER BY nama_pembeli")) ?: [];
$karyawan = pg_fetch_all(pg_query($conn, "SELECT id_karyawan, nama_karyawan FROM karyawan ORDER BY nama_karyawan")) ?: [];
$barang   = pg_fetch_all(pg_query($conn, "SELECT id_barang, nama_barang, harga_jual, stok_tersedia FROM barang ORDER BY nama_barang")) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPembeli = $_POST['id_pembeli'] !== '' ? (int)$_POST['id_pembeli'] : null;
    $idKaryawan = (int)($_POST['id_karyawan'] ?? 0);
    $status = $_POST['status_pesanan'] ?? 'Selesai';
    if (!in_array($status, $STATUS, true)) $status = 'Selesai';

    // Gabungkan baris barang yang sama
    $items = [];
    foreach (($_POST['id_barang'] ?? []) as $i => $idb) {
        $idb = (int)$idb; $jml = (int)($_POST['jumlah'][$i] ?? 0);
        if ($idb > 0 && $jml > 0) $items[$idb] = ($items[$idb] ?? 0) + $jml;
    }
    if ($idKaryawan <= 0) $errors[] = 'Kasir wajib dipilih.';
    if (!$items) $errors[] = 'Minimal satu barang dengan jumlah > 0.';

    if (!$errors) {
        pg_query($conn, 'BEGIN');
        $total = 0; $rows = [];
        foreach ($items as $idb => $jml) {
            $b = pg_fetch_assoc(pg_query_params($conn, "SELECT nama_barang, harga_jual, stok_tersedia FROM barang WHERE id_barang=$1 FOR UPDATE", [$idb]));
            if (!$b) { $errors[] = "Barang #$idb tidak ditemukan."; continue; }
            if ($b['stok_tersedia'] < $jml) { $errors[] = "Stok {$b['nama_barang']} tidak cukup (tersedia {$b['stok_tersedia']})."; continue; }
            $sub = $b['harga_jual'] * $jml; $total += $sub;
            $rows[] = [$idb, $jml, $sub];
        }
        if (!$errors) {
            $r = @pg_query_params($conn, "INSERT INTO transaksi_penjualan (id_pembeli, id_karyawan, total_bayar, status_pesanan) VALUES ($1,$2,$3,$4) RETURNING id_penjualan",
                [$idPembeli, $idKaryawan, $total, $status]);
            $ok = (bool)$r;
            if ($ok) {
                $idNota = pg_fetch_result($r, 0, 0);
                foreach ($rows as [$idb, $jml, $sub]) {
                    $ok = $ok && @pg_query_params($conn, "INSERT INTO detail_penjualan (id_penjualan, id_barang, jumlah, subtotal) VALUES ($1,$2,$3,$4)", [$idNota, $idb, $jml, $sub])
                             && @pg_query_params($conn, "UPDATE barang SET stok_tersedia = stok_tersedia - $1 WHERE id_barang=$2", [$jml, $idb]);
                    if (!$ok) break;
                }
            }
            if ($ok) { pg_query($conn, 'COMMIT'); flash("Transaksi #$idNota berhasil disimpan (total " . rupiah($total) . ")."); redirect('index.php'); }
            $errors[] = 'Gagal menyimpan: ' . db_error($conn);
        }
        pg_query($conn, 'ROLLBACK');
    }
}
include __DIR__ . '/../layout/header.php';
?>
<h1>Transaksi Penjualan Baru</h1>
<form class="card" method="post" style="max-width:820px" onsubmit="return cekForm()">
  <?php foreach ($errors as $e): ?><div class="alert error"><?= h($e) ?></div><?php endforeach; ?>

  <label>Pelanggan <span class="muted"></span></label>
  <select name="id_pembeli">
    <option value="">Pelanggan umum</option>
    <?php foreach ($pembeli as $p): ?>
      <option value="<?= $p['id_pembeli'] ?>" <?= ($_POST['id_pembeli'] ?? '') == $p['id_pembeli'] ? 'selected' : '' ?>><?= h($p['nama_pembeli']) ?></option>
    <?php endforeach; ?>
  </select>

  <label>Kasir *</label>
  <select name="id_karyawan" required>
    <option value="">Pilih kasir</option>
    <?php foreach ($karyawan as $k): ?>
      <option value="<?= $k['id_karyawan'] ?>" <?= ($_POST['id_karyawan'] ?? '') == $k['id_karyawan'] ? 'selected' : '' ?>><?= h($k['nama_karyawan']) ?></option>
    <?php endforeach; ?>
  </select>

  <label>Status Pesanan *</label>
  <select name="status_pesanan">
    <?php foreach ($STATUS as $s): ?><option <?= ($_POST['status_pesanan'] ?? 'Selesai') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>

  <label>Barang yang dijual *</label>
  <table id="tbl">
    <tr><th>Barang</th><th style="width:90px">Jumlah</th><th class="num" style="width:130px">Subtotal</th><th style="width:40px"></th></tr>
  </table>
  <p><button type="button" class="btn gray sm" onclick="tambahBaris()">Tambah baris</button></p>
  <p><b>Total: <span id="total">Rp&nbsp;0</span></b></p>

  <button class="btn" type="submit">Simpan Transaksi</button>
  <a class="btn gray" href="index.php">Batal</a>
</form>

<script>
var BARANG = <?= json_encode($barang) ?>;
function rp(n){ return 'Rp\u00a0' + Math.round(n).toLocaleString('id-ID'); }
function tambahBaris(idb, jml){
  var tr = document.createElement('tr');
  var opts = '<option value="">Pilih barang</option>' + BARANG.map(function(b){
    return '<option value="'+b.id_barang+'" data-h="'+b.harga_jual+'"'+(idb==b.id_barang?' selected':'')+'>'+
      b.nama_barang.replace(/</g,'&lt;')+' (stok '+b.stok_tersedia+')</option>';
  }).join('');
  tr.innerHTML = '<td><select name="id_barang[]" aria-label="Barang" onchange="hitung()">'+opts+'</select></td>'+
    '<td data-l="Jumlah"><input type="number" name="jumlah[]" aria-label="Jumlah" min="1" value="'+(jml||1)+'" oninput="hitung()"></td>'+
    '<td class="num sub" data-l="Subtotal">Rp&nbsp;0</td>'+
    '<td><button type="button" class="btn del sm" aria-label="Hapus baris" onclick="this.closest(\'tr\').remove();hitung()">×</button></td>';
  document.getElementById('tbl').appendChild(tr); hitung();
}
function hitung(){
  var total = 0;
  document.querySelectorAll('#tbl tr').forEach(function(tr, i){
    if (i === 0) return;
    var sel = tr.querySelector('select'), jml = parseInt(tr.querySelector('input').value) || 0;
    var h = sel.selectedOptions[0] ? parseFloat(sel.selectedOptions[0].dataset.h || 0) : 0;
    tr.querySelector('.sub').textContent = rp(h * jml); total += h * jml;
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
foreach (($_POST['id_barang'] ?? []) as $i => $idb) $prev[] = [(int)$idb, (int)($_POST['jumlah'][$i] ?? 1)];
?>
var PREV = <?= json_encode($prev) ?>;
if (PREV.length) PREV.forEach(function(p){ tambahBaris(p[0], p[1]); }); else tambahBaris();
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
