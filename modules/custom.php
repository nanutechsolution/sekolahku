<?php
// Presensi massal per tanggal + laporan nilai.
function sekolah_presensi() {
    $tgl = $_GET['tanggal'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
    $siswa = q_all("SELECT s.*, k.nama knama FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id WHERE s.status = 'Aktif' ORDER BY k.nama, s.nama");
    $sudah = [];
    foreach (q_all('SELECT * FROM presensi WHERE tanggal = ?', [$tgl]) as $r) $sudah[$r['siswa_id']] = $r['status'];
    layout_header('Input Presensi', 'custom:presensi');
    page_head('Input Presensi', 'Pilih tanggal, tandai kehadiran, lalu simpan. Siswa yang sudah terisi dapat diubah.', '<a class="btn btn-hantu" href="?r=presensi">Data Presensi</a>');
    echo '<form method="get" class="toolbar"><input type="hidden" name="r" value="custom"><input type="hidden" name="c" value="presensi"><input type="date" name="tanggal" value="' . e($tgl) . '" style="border:1px solid #c6d2e2;border-radius:10px;padding:9px 12px"><button class="btn">Tampilkan</button></form>';
    echo '<form method="post" action="?r=custom&c=presensi_simpan">' . csrf_field() . '<input type="hidden" name="tanggal" value="' . e($tgl) . '">';
    echo '<div class="tabel-wrap" style="margin-bottom:16px"><table class="tabel"><thead><tr><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Kehadiran</th></tr></thead><tbody>';
    if (!$siswa) echo '<tr><td colspan="4" class="muted">Belum ada siswa aktif.</td></tr>';
    foreach ($siswa as $s) {
        $cur = $sudah[$s['id']] ?? 'Hadir';
        echo '<tr><td>' . e($s['nis']) . '</td><td>' . e($s['nama']) . '</td><td>' . e($s['knama']) . '</td><td><select name="status_' . (int)$s['id'] . '">';
        foreach (['Hadir', 'Izin', 'Sakit', 'Alpa'] as $st) echo '<option' . ($cur === $st ? ' selected' : '') . '>' . $st . '</option>';
        echo '</select></td></tr>';
    }
    echo '</tbody></table></div><button class="btn btn-utama">Simpan Presensi ' . tgl($tgl) . '</button></form>';
    layout_footer();
}
function sekolah_presensi_simpan() {
    verify_csrf();
    $tgl = $_POST['tanggal'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
    db()->beginTransaction();
    try {
        foreach (q_all("SELECT id FROM siswa WHERE status = 'Aktif'") as $s) {
            $st = $_POST['status_' . $s['id']] ?? 'Hadir';
            if (!in_array($st, ['Hadir', 'Izin', 'Sakit', 'Alpa'], true)) $st = 'Hadir';
            $ada = q_one('SELECT id FROM presensi WHERE siswa_id = ? AND tanggal = ?', [$s['id'], $tgl]);
            if ($ada) db()->prepare('UPDATE presensi SET status = ? WHERE id = ?')->execute([$st, $ada['id']]);
            else db()->prepare('INSERT INTO presensi (siswa_id, tanggal, status) VALUES (?,?,?)')->execute([$s['id'], $tgl, $st]);
        }
        db()->commit();
        flash_set('ok', 'Presensi ' . tgl($tgl) . ' tersimpan.');
    } catch (Exception $ex) { db()->rollBack(); flash_set('error', 'Gagal menyimpan presensi.'); }
    redirect('?r=custom&c=presensi&tanggal=' . $tgl);
}
function custom_laporan() {
    layout_header('Laporan Nilai & Presensi', 'laporan');
    page_head('Laporan Akademik', 'Rekap rata-rata nilai per siswa dan kehadiran bulan ini. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Rekap nilai per siswa</h3><table class="tabel"><thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Jumlah nilai</th><th>Rata-rata</th><th>Predikat</th></tr></thead><tbody>';
    $rows = q_all("SELECT s.nis, s.nama, k.nama knama, COUNT(n.id) jml, AVG(n.nilai_angka) rata FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id LEFT JOIN nilai n ON n.siswa_id = s.id GROUP BY s.id ORDER BY s.nama");
    if (!$rows) echo '<tr><td colspan="6" class="muted">Belum ada data.</td></tr>';
    foreach ($rows as $r) {
        $rata = $r['rata'];
        $pred = $rata === null ? '-' : ($rata >= 90 ? 'A' : ($rata >= 80 ? 'B' : ($rata >= 70 ? 'C' : 'D')));
        echo '<tr><td>' . e($r['nis']) . '</td><td>' . e($r['nama']) . '</td><td>' . e($r['knama'] ?? '-') . '</td><td>' . num($r['jml']) . '</td><td>' . ($rata === null ? '-' : number_format((float)$rata, 1, ',', '.')) . '</td><td><b>' . $pred . '</b></td></tr>';
    }
    echo '</tbody></table></div>';
    $bulan = date('Y-m');
    echo '<div class="kartu"><h3>Presensi bulan ' . tgl($bulan . '-01') . '</h3><table class="tabel"><thead><tr><th>Status</th><th>Jumlah catatan</th></tr></thead><tbody>';
    $rows = q_all("SELECT status, COUNT(*) n FROM presensi WHERE substr(tanggal,1,7) = ? GROUP BY status ORDER BY status", [$bulan]);
    if (!$rows) echo '<tr><td colspan="2" class="muted">Belum ada presensi bulan ini.</td></tr>';
    foreach ($rows as $r) echo '<tr><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>' . num($r['n']) . '</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'presensi') sekolah_presensi();
    elseif ($c === 'presensi_simpan') sekolah_presensi_simpan();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}
