<?php
if (!isset($base)) $base = '';
if (!isset($title)) $title = 'Toko Makmur Klender';
if (!isset($scripts)) $scripts = [];
$sec = preg_match('#/(barang|pembeli|pemasok|pembelian|penjualan|analisis)/#', $_SERVER['SCRIPT_NAME'] ?? '', $m) ? $m[1] : 'beranda';
$menu = [
    'beranda'   => ['index.php', 'Dashboard', 'home'],
    'barang'    => ['barang/index.php', 'Barang', 'box'],
    'pembeli'   => ['pembeli/index.php', 'Pelanggan', 'users'],
    'pemasok'   => ['pemasok/index.php', 'Supplier', 'truck'],
    'pembelian' => ['pembelian/index.php', 'Pembelian', 'inbox'],
    'penjualan' => ['penjualan/index.php', 'Penjualan', 'receipt'],
    'analisis'  => ['analisis/index.php', 'Analisis', 'chart'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> - Toko Makmur Klender</title>
<script>try{if(localStorage.getItem('side')==='collapsed')document.documentElement.classList.add('side-collapsed');}catch(e){}</script>
<link rel="icon" href="<?= $base ?>assets/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="<?= $base ?>assets/favicon.png">
<link rel="apple-touch-icon" href="<?= $base ?>assets/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= $base ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<script src="<?= $base ?>assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
<?php foreach ($scripts as $sc): ?><script src="<?= $base . h($sc) ?>" defer></script>
<?php endforeach; ?>
</head>
<body>
<div class="app">
<aside class="side">
  <a class="brand" href="<?= $base ?>index.php" aria-label="Toko Makmur Klender, ke dashboard">
    <span class="mini" aria-hidden="true">TM</span>
    <strong>Toko Makmur Klender</strong>
    <span class="addr" title="Jl. Buaran Raya No.101, RT.6/RW.14, Klender, Kec. Duren Sawit, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13440">Jl. Buaran Raya No. 101, Klender, Jakarta Timur</span>
  </a>
  <nav class="menu" id="menu-utama" aria-label="Menu utama">
    <?php foreach ($menu as $key => [$href, $label, $ic]): ?>
      <a href="<?= $base . $href ?>"<?= $key === $sec ? ' aria-current="page"' : '' ?> title="<?= $label ?>" aria-label="<?= $label ?>"><?= icon($ic) ?><span class="label"><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <button type="button" class="side-toggle" id="side-toggle" aria-controls="menu-utama" aria-expanded="true" aria-label="Kecilkan menu">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg><span class="label">Kecilkan menu</span>
  </button>
</aside>
<main>
<div class="sheet">
<?php show_flash(); ?>
