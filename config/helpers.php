<?php
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return "Rp\u{00A0}" . number_format((float)$n, 0, ',', '.'); }
function redirect($url) { header("Location: $url"); exit; }
function tgl($s) { return $s ? date('d/m/Y', strtotime($s)) : '-'; }
function tgl_waktu($s) { return $s ? date('d/m/Y H:i', strtotime($s)) : '-'; }

function flash($msg, $type = 'success') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function show_flash() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        $role = $f['type'] === 'error' ? 'alert' : 'status';
        echo '<div class="alert ' . h($f['type']) . '" role="' . $role . '">' . h($f['msg']) . '</div>';
    }
}

// Pesan error PostgreSQL yang ringkas (constraint / trigger)
function db_error($conn) {
    $e = pg_last_error($conn);
    $e = preg_replace('/^ERROR:\s*/', '', $e);
    return trim(strtok($e, "\n"));
}

// Mengembalikan array baris, atau null jika query gagal (supaya halaman bisa menampilkan state error)
function fetch_rows($conn, $sql, $params = []) {
    $r = $params ? @pg_query_params($conn, $sql, $params) : @pg_query($conn, $sql);
    return $r ? (pg_fetch_all($r) ?: []) : null;
}

function icon($name) {
    static $d = [
        'home'     => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
        'box'      => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5L12 12l8-4.5M12 12v9"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.4c2.2.7 3.5 2.6 3.5 5.6"/>',
        'receipt'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'wallet'   => '<path d="M4 7a2 2 0 0 1 2-2h12v4"/><path d="M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2z"/><circle cx="16" cy="14" r="1"/>',
        'chart'    => '<path d="M4 20h16"/><path d="M7 20v-7M12 20V6M17 20v-10"/>',
        'truck'    => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/>',
        'inbox'    => '<path d="M12 4v10M8 10.5l4 4 4-4"/><path d="M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$name] ?? '') . '</svg>';
}

// Ubah nomor lokal (08...) jadi format internasional untuk wa.me; null bila tidak valid
function wa_nomor($tel) {
    $n = preg_replace('/\D+/', '', (string)$tel);
    if ($n === '') return null;
    if (strpos($n, '62') === 0) { /* sudah internasional */ }
    elseif ($n[0] === '0') $n = '62' . substr($n, 1);
    else $n = '62' . $n;
    // WhatsApp hanya untuk nomor seluler (628...), telepon rumah/kantor (021...) tidak punya WhatsApp
    return (strpos($n, '628') === 0 && strlen($n) >= 10) ? $n : null;
}

// Tombol WhatsApp untuk satu nomor (membuka wa.me, tanpa API)
function kontak($tel, $pesan = '') {
    $n = wa_nomor($tel);
    if (!$n) return '';
    $wa = 'https://wa.me/' . $n . ($pesan !== '' ? '?text=' . rawurlencode($pesan) : '');
    return '<span class="contact"><a class="btn sm gray" href="' . h($wa) . '" target="_blank" rel="noopener">WhatsApp<span class="sr-only"> (tab baru)</span></a></span>';
}

// Tombol cari alamat di Google Maps (tautan pencarian biasa, tanpa API)
function peta($alamat) {
    $alamat = trim((string)$alamat);
    if ($alamat === '') return '';
    $url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($alamat);
    return '<span class="contact"><a class="btn sm gray" href="' . h($url) . '" target="_blank" rel="noopener">Cari di Google Maps<span class="sr-only"> (tab baru)</span></a></span>';
}

function bulan_nama($n) {
    static $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $b[(int)$n] ?? '';
}
?>
