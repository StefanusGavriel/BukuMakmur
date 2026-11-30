<?php
require_once __DIR__ . '/../config/db.php';
$base = '../'; $title = 'Analisis penjualan'; $scripts = ['assets/chart.js'];

$curY = (int)date('Y'); $curM = (int)date('n');
$default = ['dari_b' => 1, 'dari_t' => $curY, 'sampai_b' => $curM, 'sampai_t' => $curY];

function baca_rentang($default) {
    $in = [];
    foreach ($default as $k => $v) $in[$k] = (isset($_GET[$k]) && ctype_digit($_GET[$k])) ? (int)$_GET[$k] : $v;
    $ok = $in['dari_b'] >= 1 && $in['dari_b'] <= 12 && $in['sampai_b'] >= 1 && $in['sampai_b'] <= 12
       && $in['dari_t'] >= 2000 && $in['dari_t'] <= 2100 && $in['sampai_t'] >= 2000 && $in['sampai_t'] <= 2100;
    return $ok ? $in : $default;
}
$in = baca_rentang($default);
$err = null;
if ($in['dari_t'] * 12 + $in['dari_b'] > $in['sampai_t'] * 12 + $in['sampai_b']) {
    $err = 'Bulan awal tidak boleh setelah bulan akhir. Rentang dikembalikan ke tahun ini.';
    $in = $default;
}
$awal  = sprintf('%04d-%02d-01', $in['dari_t'], $in['dari_b']);
$akhir = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $in['sampai_t'], $in['sampai_b'])));
$perHari = ((strtotime($akhir) - strtotime($awal)) / 86400 + 1) <= 62;
$P = [$awal, $akhir];

$ringkasan = fetch_rows($conn, "SELECT COALESCE(SUM(total_bayar),0) AS total, COUNT(*) AS nota
    FROM transaksi_penjualan WHERE status_pesanan = 'Selesai' AND tgl_penjualan::date BETWEEN \$1::date AND \$2::date", $P);
$rg = $ringkasan ? $ringkasan[0] : null;

if ($perHari) {
    $seri = fetch_rows($conn, "SELECT g::date AS k, COALESCE(SUM(t.total_bayar),0) AS total, COUNT(t.id_penjualan) AS nota
        FROM generate_series(\$1::timestamp, \$2::timestamp, interval '1 day') g
        LEFT JOIN transaksi_penjualan t ON t.tgl_penjualan::date = g::date AND t.status_pesanan = 'Selesai'
        GROUP BY g ORDER BY g", $P);
} else {
    $seri = fetch_rows($conn, "SELECT g::date AS k, COALESCE(SUM(t.total_bayar),0) AS total, COUNT(t.id_penjualan) AS nota
        FROM generate_series(\$1::timestamp, \$2::timestamp, interval '1 month') g
        LEFT JOIN transaksi_penjualan t ON date_trunc('month', t.tgl_penjualan::timestamp) = g AND t.status_pesanan = 'Selesai'
        GROUP BY g ORDER BY g", $P);
}

$sering = fetch_rows($conn, "SELECT b.nama_barang, SUM(d.jumlah) AS jml
    FROM detail_penjualan d
    JOIN transaksi_penjualan t ON t.id_penjualan = d.id_penjualan AND t.status_pesanan = 'Selesai'
         AND t.tgl_penjualan::date BETWEEN \$1::date AND \$2::date
    JOIN barang b ON b.id_barang = d.id_barang
    GROUP BY b.id_barang, b.nama_barang ORDER BY jml DESC, b.nama_barang LIMIT 5", $P);
$jarang = fetch_rows($conn, "SELECT b.nama_barang, COALESCE(SUM(d.jumlah),0) AS jml
    FROM barang b
    LEFT JOIN (detail_penjualan d JOIN transaksi_penjualan t ON t.id_penjualan = d.id_penjualan AND t.status_pesanan = 'Selesai'
         AND t.tgl_penjualan::date BETWEEN \$1::date AND \$2::date) ON d.id_barang = b.id_barang
    GROUP BY b.id_barang, b.nama_barang ORDER BY jml ASC, b.nama_barang LIMIT 5", $P);

$minTh = fetch_rows($conn, "SELECT MIN(EXTRACT(YEAR FROM tgl_penjualan))::int AS y FROM transaksi_penjualan");
$yMin = min($curY, ($minTh && $minTh[0]['y']) ? (int)$minTh[0]['y'] : $curY, $in['dari_t'], $in['sampai_t']);
$yMax = max($curY, $in['dari_t'], $in['sampai_t']);

function opsi_bulan($nama, $val, $label) {
    $o = '';
    for ($i = 1; $i <= 12; $i++) $o .= '<option value="' . $i . '"' . ($i == $val ? ' selected' : '') . '>' . bulan_nama($i) . '</option>';
    return '<select name="' . $nama . '" aria-label="' . $label . '">' . $o . '</select>';
}
function opsi_tahun($nama, $val, $a, $b, $label) {
    $o = '';
    for ($y = $b; $y >= $a; $y--) $o .= '<option value="' . $y . '"' . ($y == $val ? ' selected' : '') . '>' . $y . '</option>';
    return '<select name="' . $nama . '" aria-label="' . $label . '">' . $o . '</select>';
}
function preset($dBulan, $dTahun, $sBulan, $sTahun) {
    $d = mktime(0, 0, 0, $dBulan, 1, $dTahun);
    return ['dari_b' => (int)date('n', $d), 'dari_t' => (int)date('Y', $d), 'sampai_b' => $sBulan, 'sampai_t' => $sTahun];
}
$presets = [
    'Bulan ini'          => preset($curM, $curY, $curM, $curY),
    '3 bulan terakhir'   => preset($curM - 2, $curY, $curM, $curY),
    'Tahun ini'          => preset(1, $curY, $curM, $curY),
    '12 bulan terakhir'  => preset($curM - 11, $curY, $curM, $curY),
];

$bln3 = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$data = ['perHari' => $perHari, 'labels' => [], 'short' => [], 'rupiah' => [], 'nota' => []];
foreach (($seri ?: []) as $r) {
    $t = strtotime($r['k']);
    if ($perHari) { $data['labels'][] = tgl($r['k']); $data['short'][] = date('j', $t) . ' ' . $bln3[(int)date('n', $t)]; }
    else          { $data['labels'][] = bulan_nama(date('n', $t)) . ' ' . date('Y', $t); $data['short'][] = $bln3[(int)date('n', $t)] . ' ' . date('y', $t); }
    $data['rupiah'][] = (float)$r['total'];
    $data['nota'][]   = (int)$r['nota'];
}

$rentangTeks = bulan_nama($in['dari_b']) . ' ' . $in['dari_t'] . ' — ' . bulan_nama($in['sampai_b']) . ' ' . $in['sampai_t'];

function daftar_bar($rows, $kosong) {
    if (!$rows) return '<div class="empty"><strong>' . h($kosong) . '</strong></div>';
    $max = 0; foreach ($rows as $r) $max = max($max, (float)$r['jml']);
    $o = '<ol class="bars">';
    foreach ($rows as $i => $r) {
        $w = $max > 0 ? round($r['jml'] / $max * 100) : 0;
        $o .= '<li><div class="bar-row"><span><span class="rank">' . ($i + 1) . '</span>' . h($r['nama_barang']) . '</span><span class="val">'
            . h((int)$r['jml']) . ' terjual</span></div><div class="bar"><i style="width:' . $w . '%"></i></div></li>';
    }
    return $o . '</ol>';
}

include __DIR__ . '/../layout/header.php';
?>
<div class="page-head">
  <div>
    <h1>Analisis penjualan</h1>
    <p class="lead"><?= h($rentangTeks) ?></p>
  </div>
</div>

<?php if ($err): ?><div class="alert error" role="alert"><?= h($err) ?></div><?php endif; ?>

<form class="range" method="get">
  <fieldset><legend>Dari</legend><div class="pair">
    <?= opsi_bulan('dari_b', $in['dari_b'], 'Bulan awal') ?><?= opsi_tahun('dari_t', $in['dari_t'], $yMin, $yMax, 'Tahun awal') ?>
  </div></fieldset>
  <fieldset><legend>Sampai</legend><div class="pair">
    <?= opsi_bulan('sampai_b', $in['sampai_b'], 'Bulan akhir') ?><?= opsi_tahun('sampai_t', $in['sampai_t'], $yMin, $yMax, 'Tahun akhir') ?>
  </div></fieldset>
  <button class="btn" type="submit">Terapkan</button>
</form>
<div class="presets">
  <span class="muted">Cepat:</span>
  <?php foreach ($presets as $nm => $pv): ?>
    <a class="chip" href="?<?= h(http_build_query($pv)) ?>"<?= $pv == $in ? ' aria-current="true"' : '' ?>><?= h($nm) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($rg === null || $seri === null || $sering === null || $jarang === null): ?>
  <div class="alert error" role="alert">Gagal membaca data analisis: <?= h(db_error($conn)) ?></div>
<?php else: ?>
<div class="stats">
  <div class="stat"><div class="stat-top"><?= icon('wallet') ?>Total penjualan</div><div class="stat-v money"><?= rupiah($rg['total']) ?></div><div class="stat-c"><?= h($rentangTeks) ?></div></div>
  <div class="stat"><div class="stat-top"><?= icon('receipt') ?>Jumlah nota</div><div class="stat-v"><?= (int)$rg['nota'] ?></div><div class="stat-c">nota selesai</div></div>
  <div class="stat"><div class="stat-top"><?= icon('chart') ?>Rata-rata per nota</div><div class="stat-v money"><?= $rg['nota'] > 0 ? rupiah($rg['total'] / $rg['nota']) : '-' ?></div><div class="stat-c">total dibagi jumlah nota</div></div>
</div>

<section class="panel" aria-labelledby="h-grafik">
  <div class="panel-head">
    <h2 id="h-grafik">Penjualan per <?= $perHari ? 'hari' : 'bulan' ?></h2>
    <div class="seg" data-group="metrik" role="group" aria-label="Ukuran grafik">
      <button type="button" data-panel="rupiah" aria-pressed="true">Rupiah</button>
      <button type="button" data-panel="nota" aria-pressed="false">Jumlah nota</button>
    </div>
  </div>
  <?php if ((int)$rg['nota'] === 0): ?>
    <div class="empty"><strong>Belum ada penjualan selesai pada rentang ini</strong>Ubah rentang di atas atau selesaikan nota yang masih diproses.</div>
  <?php else: ?>
    <div class="chart" id="grafik"></div>
    <script type="application/json" id="data-grafik"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <details class="data">
      <summary><u>Lihat tabel data</u></summary>
      <div class="table-wrap"><table>
        <thead><tr><th><?= $perHari ? 'Tanggal' : 'Bulan' ?></th><th class="num">Nota</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($data['labels'] as $i => $lb): ?>
          <tr><td><?= h($lb) ?></td><td class="num"><?= $data['nota'][$i] ?></td><td class="num"><?= rupiah($data['rupiah'][$i]) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </details>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="h-top">
  <div class="panel-head">
    <h2 id="h-top">Top 5 barang</h2>
    <div class="seg" data-group="barang" role="group" aria-label="Urutan barang">
      <button type="button" data-panel="p-sering" aria-pressed="true">Paling sering dibeli</button>
      <button type="button" data-panel="p-jarang" aria-pressed="false">Paling jarang dibeli</button>
    </div>
  </div>
  <div id="p-sering" data-group-panel="barang"><?= daftar_bar($sering, 'Belum ada barang terjual pada rentang ini') ?></div>
  <div id="p-jarang" data-group-panel="barang" hidden><?= daftar_bar($jarang, 'Belum ada barang') ?></div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
