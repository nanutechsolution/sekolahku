<?php
// helpers global: escaping, csrf, flash, format
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf() {
    $t = $_POST['csrf'] ?? '';
    $expected = $_SESSION['csrf'] ?? '';
    // token kosong TIDAK PERNAH valid (menutup bypass saat token sesi belum dibuat)
    if ($expected === '' || $t === '' || !hash_equals($expected, $t)) { http_response_code(419); die('Token CSRF tidak valid. Muat ulang halaman lalu coba lagi.'); }
}
function flash_set($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function flash_pull() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function redirect($url) { header('Location: ' . $url); exit; }
function rp($n) { if ($n === null || $n === '') return '-'; return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function num($n) { return number_format((float)$n, 0, ',', '.'); }
function tgl($s) {
    if (!$s) return '-';
    $ts = strtotime($s); if ($ts === false) return e($s);
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
function tgl_singkat($s) { $ts = strtotime($s ?: 'now'); return $ts ? date('d/m/Y', $ts) : '-'; }
function badge_kelas($v) {
    $s = mb_strtolower((string)$v);
    foreach (['aktif','selesai','lunas','hadir','tersedia','baik','kembali','disetujui','masuk','publish','terbit','dibayar','berhasil','pinjam_aktif'] as $k) {
        if (strpos($s, $k) !== false) return 'ok';
    }
    foreach (['baru','menunggu','proses','pending','dipinjam','telat','terlambat','rusak','ditolak','keluar','arsip','draft','batal','gagal'] as $k) {
        if (strpos($s, $k) !== false) return 'warn';
    }
    return 'netral';
}
