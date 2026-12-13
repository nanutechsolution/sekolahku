<?php
// php seed.php [--force] — buat ulang database dari nol dengan data demo awal.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya untuk CLI.'); }
$force = in_array('--force', $argv ?? [], true);
$file = __DIR__ . '/database/app.sqlite';
if (file_exists($file) && !$force) { fwrite(STDERR, "Database sudah ada. Gunakan --force untuk membuat ulang.\n"); exit(1); }
if (file_exists($file)) unlink($file);
$GLOBALS['APP_CFG'] = require __DIR__ . '/core/config.php';
require __DIR__ . '/core/helpers.php';
require __DIR__ . '/core/db.php';
$p = db();
echo "Database dibuat: {$file}\n";
echo 'Pengguna awal: ' . $p->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";
foreach ($GLOBALS['APP_CFG']['entities'] as $k => $en) {
    echo str_pad($en['label'], 22) . $p->query('SELECT COUNT(*) FROM ' . $en['table'])->fetchColumn() . " baris\n";
}
