<?php
// layout: header (sidebar + topbar) dan footer. Semua halaman memakai ini.
function layout_header($title, $active = '') {
    $cfg = $GLOBALS['APP_CFG'];
    $ent = $cfg['entities'];
    $flash = flash_pull();
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' — ' . e($cfg['app']['name']) . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<div class="shell">';
    echo '<aside class="sidebar"><div class="brand"><div class="brand-mark">' . e(mb_substr($cfg['app']['name'], 0, 1)) . '</div><div><strong>' . e($cfg['app']['name']) . '</strong><small>' . e($cfg['app']['tagline']) . '</small></div></div>';
    echo '<nav class="nav">';
    echo '<a class="nav-item' . ($active === 'dashboard' ? ' aktif' : '') . '" href="?r=dashboard">Dashboard</a>';
    foreach ($cfg['menu_extra'] as $m) {
        $on = (strpos($active, 'custom:' . $m['key']) === 0) ? ' aktif' : '';
        echo '<a class="nav-item' . $on . '" href="' . e($m['url']) . '">' . e($m['label']) . '</a>';
    }
    foreach ($ent as $key => $en) {
        $on = ($active === $key) ? ' aktif' : '';
        echo '<a class="nav-item' . $on . '" href="?r=' . e($key) . '">' . e($en['label']) . '</a>';
    }
    echo '<a class="nav-item' . ($active === 'laporan' ? ' aktif' : '') . '" href="?r=laporan">Laporan</a>';
    echo '</nav>';
    echo '<div class="side-user"><div><strong>' . e($_SESSION['name'] ?? '-') . '</strong><small>' . e($_SESSION['role_label'] ?? ($cfg['app']['roles'][$_SESSION['role'] ?? ''] ?? '')) . '</small></div><a class="btn btn-kecil btn-hantu" href="?r=logout">Keluar</a></div>';
    echo '</aside>';
    echo '<main class="main">';
    echo '<div class="topbar"><span class="topbar-title">' . e($title) . '</span><span class="topbar-user">' . e($_SESSION['name'] ?? '') . ' · ' . e($_SESSION['role_label'] ?? '') . '</span></div>';
    if ($flash) echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
}
function layout_footer() {
    $cfg = $GLOBALS['APP_CFG'];
    echo '</main></div><footer class="foot">' . e($cfg['app']['name']) . ' · ' . e($cfg['app']['tagline']) . ' · Data demo awal dapat diganti dengan data nyata.</footer>';
    echo '<script>document.querySelectorAll("form[data-confirm]").forEach(function(f){f.addEventListener("submit",function(ev){if(!confirm(f.getAttribute("data-confirm"))){ev.preventDefault();}});});</script>';
    echo '</body></html>';
}
function stat_card($label, $value, $sub = '') {
    return '<div class="stat"><span class="stat-label">' . e($label) . '</span><span class="stat-value">' . e($value) . '</span>' . ($sub !== '' ? '<span class="stat-sub">' . e($sub) . '</span>' : '') . '</div>';
}
function page_head($title, $desc, $aksiHtml = '') {
    echo '<div class="page-head"><div><h1>' . e($title) . '</h1>' . ($desc !== '' ? '<p>' . e($desc) . '</p>' : '') . '</div><div class="page-aksi">' . $aksiHtml . '</div></div>';
}
