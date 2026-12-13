<?php
// Front controller: semua request masuk ke sini.
// Hardening sesi & error (audit keamanan Fase 2) — harus sebelum session_start().
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
session_start();
header('Connection: close'); // aman untuk server bawaan PHP (single-thread) maupun Apache/nginx
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
$GLOBALS['APP_CFG'] = require __DIR__ . '/../core/config.php';
require __DIR__ . '/../core/helpers.php';
require __DIR__ . '/../core/db.php';
require __DIR__ . '/../core/layout.php';
require __DIR__ . '/../modules/generic.php';
if (file_exists(__DIR__ . '/../modules/dashboard.php')) require __DIR__ . '/../modules/dashboard.php';
if (file_exists(__DIR__ . '/../modules/custom.php')) require __DIR__ . '/../modules/custom.php';

$cfg = $GLOBALS['APP_CFG'];
$r = $_GET['r'] ?? 'dashboard';

if ($r === 'login') {
    if (!empty($_SESSION['uid'])) redirect('?r=dashboard');
    $err = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verify_csrf();
        $u = trim($_POST['username'] ?? ''); $pw = (string)($_POST['password'] ?? '');
        // rate-limit login: kunci username 10 menit setelah 10x gagal (Fase 2 hardening)
        $att = $u !== '' ? q_one('SELECT * FROM login_attempts WHERE username = ?', [$u]) : null;
        if ($att && !empty($att['locked_until']) && strtotime($att['locked_until']) > time()) {
            $err = 'Akun terkunci sementara karena terlalu banyak percobaan gagal masuk. Coba lagi setelah 10 menit.';
        } else {
            $row = q_one('SELECT * FROM users WHERE username = ?', [$u]);
            if ($row && password_verify($pw, $row['password_hash'])) {
                db()->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$u]);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$row['id']; $_SESSION['name'] = $row['name']; $_SESSION['role'] = $row['role'];
                $_SESSION['role_label'] = $cfg['app']['roles'][$row['role']] ?? $row['role'];
                $_SESSION['csrf'] = bin2hex(random_bytes(24)); // token baru pasca-login (anti session fixation CSRF)
                redirect('?r=dashboard');
            }
            if ($u !== '') {
                $n = (int)($att['attempts'] ?? 0) + 1;
                $lock = $n >= 10 ? date('Y-m-d H:i:s', time() + 600) : null;
                db()->prepare('INSERT INTO login_attempts (username, attempts, locked_until) VALUES (?,?,?) ON CONFLICT(username) DO UPDATE SET attempts = excluded.attempts, locked_until = excluded.locked_until')
                    ->execute([$u, $n, $lock]);
            }
            $err = 'Username atau kata sandi salah.';
        }
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk — ' . e($cfg['app']['name']) . '</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-body">';
    echo '<div class="login-wrap"><div class="login-card"><div class="brand-mark besar">' . e(mb_substr($cfg['app']['name'], 0, 1)) . '</div><h1>' . e($cfg['app']['name']) . '</h1><p class="muted">' . e($cfg['app']['tagline']) . '</p>';
    if ($err !== '') echo '<div class="alert alert-error">' . e($err) . '</div>';
    echo '<form method="post" class="form">' . csrf_field() . '<label class="field"><span>Username</span><input type="text" name="username" required autocomplete="username" placeholder="mis. admin"></label><label class="field"><span>Kata sandi</span><input type="password" name="password" required autocomplete="current-password" placeholder="••••••••"></label><button class="btn btn-utama btn-penuh">Masuk</button></form>';
    echo '<p class="hint">Akun demo awal: <b>admin</b> / <b>admin123</b> · <b>staff</b> / <b>staff123</b>. Ganti kata sandi setelah instalasi.</p></div></div></body></html>';
    exit;
}

if (empty($_SESSION['uid'])) redirect('?r=login');
if ($r === 'logout') { session_destroy(); redirect('?r=login'); }
if ($r === 'dashboard') { dashboard_render(); exit; }
if ($r === 'laporan') {
    if (function_exists('custom_laporan')) custom_laporan(); else generic_laporan();
    exit;
}
if ($r === 'custom') {
    if (function_exists('custom_dispatch')) custom_dispatch($_GET['c'] ?? '');
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
    exit;
}
if (isset($cfg['entities'][$r])) { generic_dispatch($r); exit; }
flash_set('error', 'Halaman tidak ditemukan.');
redirect('?r=dashboard');
