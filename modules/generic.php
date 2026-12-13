<?php
// CRUD generik berbasis definisi entitas di core/entities.php.
// Jenis field: text, textarea, number, money, date, options (status), ref (foreign key).
function ent_cfg($key) { return $GLOBALS['APP_CFG']['entities'][$key] ?? null; }

function field_sql_type($f) {
    switch ($f['type']) {
        case 'money': case 'ref': return 'INTEGER';
        case 'number': return 'REAL';
        default: return 'TEXT';
    }
}
function display_value($f, $row, $refLabels = []) {
    $name = $f['name'];
    $v = $row[$name] ?? '';
    if ($f['type'] === 'ref') {
        $label = $refLabels[$f['ref']][$v] ?? null;
        return $label !== null ? $label : ($v === '' || $v === null ? '-' : ('#' . $v));
    }
    if ($f['type'] === 'money') return rp($v);
    if ($f['type'] === 'number') return ($v === '' || $v === null) ? '-' : num($v);
    if ($f['type'] === 'date') return tgl($v);
    if ($f['type'] === 'options') return (string)$v;
    return (string)($v === null ? '' : $v);
}
function ref_label_maps($cfg) {
    $maps = [];
    foreach ($cfg['fields'] as $f) {
        if (($f['type'] ?? '') === 'ref') {
            $rows = q_all('SELECT id, ' . $f['ref_label'] . ' AS lbl FROM ' . $f['ref'] . ' ORDER BY id');
            $maps[$f['ref']] = [];
            foreach ($rows as $r) $maps[$f['ref']][$r['id']] = $r['lbl'];
        }
    }
    return $maps;
}
function ent_list($key) {
    $cfg = ent_cfg($key); $p = db();
    $q = trim($_GET['q'] ?? '');
    $maps = ref_label_maps($cfg);
    $cols = $cfg['columns'] ?? [];
    $fieldByName = [];
    foreach ($cfg['fields'] as $f) $fieldByName[$f['name']] = $f;
    $where = ''; $params = [];
    if ($q !== '') {
        $parts = [];
        foreach (($cfg['search'] ?? []) as $sf) { $parts[] = $sf . ' LIKE ?'; $params[] = '%' . $q . '%'; }
        if ($parts) $where = ' WHERE (' . implode(' OR ', $parts) . ')';
    }
    $total = q_count($cfg['table'], ltrim($where, ' WHERE'), $params);
    $rows = q_all('SELECT * FROM ' . $cfg['table'] . $where . ' ORDER BY id DESC LIMIT 300', $params);
    layout_header($cfg['label'], $key);
    page_head($cfg['label'], ($cfg['desc'] ?? '') . ' · ' . $total . ' data', '<a class="btn btn-utama" href="?r=' . e($key) . '&action=create">+ Tambah ' . e($cfg['singular'] ?? $cfg['label']) . '</a>');
    echo '<form class="toolbar" method="get"><input type="hidden" name="r" value="' . e($key) . '"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari data..."><button class="btn">Cari</button>' . ($q !== '' ? '<a class="btn btn-hantu" href="?r=' . e($key) . '">Muat ulang</a>' : '') . '</form>';
    if (!$rows) {
        echo '<div class="kosong"><h3>Belum ada data</h3><p>Data ' . e(mb_strtolower($cfg['label'])) . ' masih kosong. Klik tombol tambah untuk membuat data pertama.</p><a class="btn btn-utama" href="?r=' . e($key) . '&action=create">+ Tambah data</a></div>';
    } else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr>';
        foreach ($cols as $c) echo '<th>' . e($fieldByName[$c]['label'] ?? $c) . '</th>';
        echo '<th class="aksi-kolom">Aksi</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($cols as $c) {
                $f = $fieldByName[$c];
                $txt = display_value($f, $row, $maps);
                if (($f['type'] ?? '') === 'options') echo '<td><span class="badge badge-' . badge_kelas($txt) . '">' . e($txt) . '</span></td>';
                else echo '<td>' . e($txt) . '</td>';
            }
            echo '<td class="aksi-kolom"><a class="btn btn-kecil" href="?r=' . e($key) . '&action=edit&id=' . (int)$row['id'] . '">Ubah</a> ';
            echo '<form method="post" class="inline" data-confirm="Hapus data ini? Tindakan tidak dapat dibatalkan." action="?r=' . e($key) . '&action=delete&id=' . (int)$row['id'] . '">' . csrf_field() . '<button class="btn btn-kecil btn-bahaya">Hapus</button></form></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function field_input($f, $value, $refOptions = []) {
    $name = $f['name']; $req = !empty($f['required']) ? ' required' : '';
    $ph = ' placeholder="' . e($f['label'] ?? '') . '"';
    switch ($f['type'] ?? 'text') {
        case 'textarea':
            return '<textarea name="' . e($name) . '" rows="3"' . $req . '>' . e($value) . '</textarea>';
        case 'number': case 'money':
            return '<input type="number" step="' . ($f['type'] === 'money' ? '1' : 'any') . '" name="' . e($name) . '" value="' . e($value) . '"' . $req . $ph . '>';
        case 'date':
            return '<input type="date" name="' . e($name) . '" value="' . e($value) . '"' . $req . '>';
        case 'options':
            $h = '<select name="' . e($name) . '"' . $req . '><option value="">— Pilih —</option>';
            foreach ($f['options'] as $opt) {
                $val = is_array($opt) ? $opt[0] : $opt; $lab = is_array($opt) ? $opt[1] : $opt;
                $sel = ((string)$value === (string)$val) ? ' selected' : '';
                $h .= '<option value="' . e($val) . '"' . $sel . '>' . e($lab) . '</option>';
            }
            return $h . '</select>';
        case 'ref':
            $h = '<select name="' . e($name) . '"' . $req . '><option value="">— Pilih —</option>';
            foreach ($refOptions as $o) {
                $sel = ((string)$value === (string)$o['id']) ? ' selected' : '';
                $h .= '<option value="' . (int)$o['id'] . '"' . $sel . '>' . e($o['lbl']) . '</option>';
            }
            return $h . '</select>';
        default:
            return '<input type="text" name="' . e($name) . '" value="' . e($value) . '"' . $req . $ph . '>';
    }
}
function ent_form($key, $row = null, $errors = []) {
    $cfg = ent_cfg($key);
    $isEdit = $row !== null && !empty($row['id']);
    $old = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    $refs = [];
    foreach ($cfg['fields'] as $f) {
        if (($f['type'] ?? '') === 'ref') $refs[$f['name']] = q_all('SELECT id, ' . $f['ref_label'] . ' AS lbl FROM ' . $f['ref'] . ' ORDER BY id');
    }
    layout_header(($isEdit ? 'Ubah ' : 'Tambah ') . $cfg['singular'], $key);
    page_head(($isEdit ? 'Ubah ' : 'Tambah ') . ($cfg['singular'] ?? $cfg['label']), $cfg['desc'] ?? '', '<a class="btn btn-hantu" href="?r=' . e($key) . '">Kembali</a>');
    if ($errors) echo '<div class="alert alert-error">' . e(implode(' ', $errors)) . '</div>';
    echo '<form class="kartu form" method="post" action="?r=' . e($key) . '&action=save' . ($isEdit ? '&id=' . (int)$row['id'] : '') . '">' . csrf_field();
    foreach ($cfg['fields'] as $f) {
        $val = $old[$f['name']] ?? ($row[$f['name']] ?? ($f['default'] ?? ''));
        echo '<label class="field"><span>' . e($f['label']) . (!empty($f['required']) ? ' <b class="req">*</b>' : '') . '</span>' . field_input($f, $val, $refs[$f['name']] ?? []) . '</label>';
    }
    echo '<div class="form-aksi"><button class="btn btn-utama">Simpan</button><a class="btn btn-hantu" href="?r=' . e($key) . '">Batal</a></div></form>';
    layout_footer();
}
function ent_save($key) {
    verify_csrf();
    $cfg = ent_cfg($key);
    $id = (int)($_GET['id'] ?? 0);
    $data = []; $errors = [];
    foreach ($cfg['fields'] as $f) {
        $v = trim((string)($_POST[$f['name']] ?? ''));
        if (!empty($f['required']) && $v === '') $errors[] = $f['label'] . ' wajib diisi.';
        if ($v !== '') {
            if (($f['type'] ?? '') === 'number' && !is_numeric($v)) $errors[] = $f['label'] . ' harus angka.';
            if (($f['type'] ?? '') === 'money' && !is_numeric($v)) $errors[] = $f['label'] . ' harus angka.';
            if (($f['type'] ?? '') === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $errors[] = $f['label'] . ' format tanggal tidak valid.';
        }
        $data[$f['name']] = ($v === '' ? null : $v);
    }
    if ($errors) {
        $_SESSION['old'] = $_POST;
        $row = $id ? q_one('SELECT * FROM ' . $cfg['table'] . ' WHERE id = ?', [$id]) : null;
        // tampilkan ulang dengan nilai POST
        $merged = $row ?: [];
        foreach ($data as $k => $v) $merged[$k] = $_POST[$k] ?? $v;
        if ($id) $merged['id'] = $id; else unset($merged['id']);
        ent_form($key, $merged ?: null, $errors);
        return;
    }
    try {
        if ($id) {
            $sets = implode(', ', array_map(fn($c) => $c . ' = ?', array_keys($data)));
            $vals = array_values($data); $vals[] = $id;
            db()->prepare('UPDATE ' . $cfg['table'] . ' SET ' . $sets . ' WHERE id = ?')->execute($vals);
            flash_set('ok', $cfg['singular'] . ' berhasil diperbarui.');
        } else {
            $cols = array_keys($data);
            db()->prepare('INSERT INTO ' . $cfg['table'] . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($data));
            flash_set('ok', $cfg['singular'] . ' berhasil ditambahkan.');
        }
    } catch (PDOException $ex) {
        flash_set('error', 'Gagal menyimpan data. Periksa kembali isian Anda.');
    }
    redirect('?r=' . $key);
}
function ent_delete($key) {
    verify_csrf();
    $cfg = ent_cfg($key);
    $id = (int)($_GET['id'] ?? 0);
    try {
        db()->prepare('DELETE FROM ' . $cfg['table'] . ' WHERE id = ?')->execute([$id]);
        flash_set('ok', $cfg['singular'] . ' berhasil dihapus.');
    } catch (PDOException $ex) {
        flash_set('error', 'Data tidak bisa dihapus karena masih dipakai data lain. Hapus data terkait lebih dulu.');
    }
    redirect('?r=' . $key);
}
function generic_dispatch($key) {
    $action = $_GET['action'] ?? 'list';
    if ($action === 'create') ent_form($key);
    elseif ($action === 'edit') {
        $cfg = ent_cfg($key);
        $row = q_one('SELECT * FROM ' . $cfg['table'] . ' WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
        if (!$row) { flash_set('error', 'Data tidak ditemukan.'); redirect('?r=' . $key); }
        ent_form($key, $row);
    }
    elseif ($action === 'save') ent_save($key);
    elseif ($action === 'delete') ent_delete($key);
    else ent_list($key);
}
function generic_laporan() {
    $cfg = $GLOBALS['APP_CFG'];
    layout_header('Laporan', 'laporan');
    page_head('Laporan Data', 'Ringkasan seluruh data. Gunakan tombol Cetak pada browser (Ctrl+P) untuk mencetak laporan.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    foreach ($cfg['entities'] as $key => $en) {
        $total = q_count($en['table']);
        $rows = q_all('SELECT * FROM ' . $en['table'] . ' ORDER BY id DESC LIMIT 25');
        $fieldByName = []; foreach ($en['fields'] as $f) $fieldByName[$f['name']] = $f;
        $maps = ref_label_maps($en);
        echo '<div class="kartu laporan-blok"><h3>' . e($en['label']) . ' <span class="chip">' . $total . ' data</span></h3>';
        if (!$rows) { echo '<p class="muted">Belum ada data.</p>'; }
        else {
            echo '<table class="tabel"><thead><tr>';
            foreach (($en['columns'] ?? []) as $c) echo '<th>' . e($fieldByName[$c]['label'] ?? $c) . '</th>';
            echo '</tr></thead><tbody>';
            foreach ($rows as $row) {
                echo '<tr>';
                foreach (($en['columns'] ?? []) as $c) echo '<td>' . e(display_value($fieldByName[$c], $row, $maps)) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div>';
    }
    layout_footer();
}
