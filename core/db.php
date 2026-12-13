<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS kelas (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, wali_kelas TEXT, ruang TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS guru (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, mapel TEXT, telepon TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS siswa (id INTEGER PRIMARY KEY AUTOINCREMENT, nis TEXT, nama TEXT, kelas_id INTEGER REFERENCES kelas(id), orangtua TEXT, telepon_ortu TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS nilai (id INTEGER PRIMARY KEY AUTOINCREMENT, siswa_id INTEGER REFERENCES siswa(id), mapel TEXT, nilai_angka REAL, semester TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS presensi (id INTEGER PRIMARY KEY AUTOINCREMENT, siswa_id INTEGER REFERENCES siswa(id), tanggal TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Kepala Sekolah', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Bu Ani Guru', 'role' => 'guru']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['kelas' => [['nama' => '1A', 'wali_kelas' => 'Bu Ani', 'ruang' => 'R-101'], ['nama' => '2B', 'wali_kelas' => 'Pak Rudi', 'ruang' => 'R-202'], ['nama' => '3A', 'wali_kelas' => 'Bu Sari', 'ruang' => 'R-105']], 'guru' => [['nama' => 'Bu Ani Rahmawati', 'mapel' => 'Bahasa Indonesia', 'telepon' => '081200011122', 'status' => 'Aktif'], ['nama' => 'Pak Rudi Hartono', 'mapel' => 'Matematika', 'telepon' => '081233344455', 'status' => 'Aktif'], ['nama' => 'Bu Sari Dewi', 'mapel' => 'IPA', 'telepon' => '081266677788', 'status' => 'Aktif']], 'siswa' => [['nis' => '1001', 'nama' => 'Andi Pratama', 'kelas_id' => 1, 'orangtua' => 'Bapak Dedi', 'telepon_ortu' => '081211100011', 'status' => 'Aktif'], ['nis' => '1002', 'nama' => 'Bunga Lestari', 'kelas_id' => 1, 'orangtua' => 'Ibu Wati', 'telepon_ortu' => '081211100022', 'status' => 'Aktif'], ['nis' => '1003', 'nama' => 'Citra Nusantara', 'kelas_id' => 2, 'orangtua' => 'Bapak Joko', 'telepon_ortu' => '081211100033', 'status' => 'Aktif'], ['nis' => '1004', 'nama' => 'Dimas Anggara', 'kelas_id' => 2, 'orangtua' => 'Ibu Rina', 'telepon_ortu' => '081211100044', 'status' => 'Aktif'], ['nis' => '1005', 'nama' => 'Eka Putri', 'kelas_id' => 3, 'orangtua' => 'Bapak Bambang', 'telepon_ortu' => '081211100055', 'status' => 'Aktif'], ['nis' => '1006', 'nama' => 'Fajar Ramadhan', 'kelas_id' => 3, 'orangtua' => 'Ibu Susi', 'telepon_ortu' => '081211100066', 'status' => 'Aktif']], 'nilai' => [['siswa_id' => 1, 'mapel' => 'Matematika', 'nilai_angka' => 85, 'semester' => 'Ganjil'], ['siswa_id' => 1, 'mapel' => 'Bahasa Indonesia', 'nilai_angka' => 92, 'semester' => 'Ganjil'], ['siswa_id' => 2, 'mapel' => 'Matematika', 'nilai_angka' => 78, 'semester' => 'Ganjil'], ['siswa_id' => 2, 'mapel' => 'Bahasa Indonesia', 'nilai_angka' => 88, 'semester' => 'Ganjil'], ['siswa_id' => 3, 'mapel' => 'IPA', 'nilai_angka' => 90, 'semester' => 'Ganjil'], ['siswa_id' => 4, 'mapel' => 'Matematika', 'nilai_angka' => 65, 'semester' => 'Ganjil'], ['siswa_id' => 5, 'mapel' => 'Bahasa Indonesia', 'nilai_angka' => 95, 'semester' => 'Ganjil'], ['siswa_id' => 6, 'mapel' => 'IPA', 'nilai_angka' => 72, 'semester' => 'Ganjil']]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }
