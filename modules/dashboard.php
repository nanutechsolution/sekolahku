<?php
function dashboard_render() {
    $cfg = $GLOBALS['APP_CFG'];
    $today = date('Y-m-d');
    $hadir = q_count('presensi', 'tanggal = ? AND status = ?', [$today, 'Hadir']);
    $rerata = q_one('SELECT AVG(nilai_angka) r FROM nilai')['r'];
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard SekolahKu', 'Ringkasan akademik sekolah hari ini.', '<a class="btn btn-utama" href="?r=custom&c=presensi">Input Presensi</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Total siswa', num(q_count('siswa', "status = 'Aktif'")), q_count('siswa') . ' terdaftar');
    echo stat_card('Guru', num(q_count('guru', "status = 'Aktif'")), 'tenaga pendidik aktif');
    echo stat_card('Hadir hari ini', num($hadir), tgl($today));
    echo stat_card('Rata-rata nilai', $rerata ? number_format((float)$rerata, 1, ',', '.') : '-', 'semua mata pelajaran');
    echo '</div>';
    echo '<div class="grid-2"><div class="kartu"><h3>Siswa terbaru</h3>';
    $rows = q_all("SELECT * FROM siswa ORDER BY id DESC LIMIT 8");
    if (!$rows) echo '<p class="muted">Belum ada siswa.</p>'; else {
        echo '<table class="tabel"><thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th></tr></thead><tbody>';
        $kmap = []; foreach (q_all('SELECT * FROM kelas') as $k) $kmap[$k['id']] = $k['nama'];
        foreach ($rows as $r) echo '<tr><td>' . e($r['nis']) . '</td><td>' . e($r['nama']) . '</td><td>' . e($kmap[$r['kelas_id']] ?? '-') . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div><div class="kartu"><h3>Presensi hari ini</h3>';
    $rows = q_all('SELECT p.status, COUNT(*) n FROM presensi p WHERE p.tanggal = ? GROUP BY p.status', [$today]);
    if (!$rows) echo '<p class="muted">Presensi hari ini belum diinput. Klik Input Presensi untuk memulai.</p>'; else {
        echo '<table class="tabel"><tbody>';
        foreach ($rows as $r) echo '<tr><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>' . num($r['n']) . ' siswa</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div>';
    layout_footer();
}
