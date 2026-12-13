# SekolahKu

> Administrasi akademik sekolah: siswa, guru, nilai, presensi

SekolahKu adalah aplikasi administrasi akademik untuk sekolah: mengelola data kelas, guru, siswa, nilai per mata pelajaran, dan presensi harian siswa dalam satu aplikasi web berbahasa Indonesia.

## Latar belakang & tujuan

Guru dan tata usaha sekolah sering mencatat nilai dan presensi di buku atau berkas spreadsheet terpisah sehingga rekap per siswa sulit dibuat cepat. SekolahKu menyatukan data tersebut: nilai otomatis ter-rekap menjadi rata-rata dan predikat, presensi harian diinput massal per kelas, dan laporan siap dicetak untuk wali kelas maupun orang tua.

## Target pengguna

Sekolah dasar hingga menengah: kepala sekolah, guru kelas/mapel, wali kelas, dan staf tata usaha.

## Fitur utama

- Master data kelas, guru, dan siswa (NIS, kelas, wali kelas, kontak orang tua).
- Pencatatan nilai per siswa dan mata pelajaran dengan rekap rata-rata dan predikat A–D otomatis pada laporan.
- Input presensi massal per tanggal: seluruh siswa aktif ditandai Hadir/Izin/Sakit/Alpa dalam satu layar, dapat diubah kembali di tanggal yang sama.
- Dashboard sekolah: total siswa dan guru aktif, kehadiran hari ini, dan rata-rata nilai keseluruhan.
- Laporan akademik yang dapat dicetak: rekap nilai per siswa plus ringkasan presensi bulan berjalan.
- Pencarian pada setiap modul dan validasi wajib-isi di server.
- Modul Kelas: tambah, tampil daftar, cari, ubah, hapus data kelas. Rombongan belajar beserta wali kelasnya.
- Modul Guru: tambah, tampil daftar, cari, ubah, hapus data guru. Tenaga pendidik beserta mata pelajaran ampuan.
- Modul Siswa: tambah, tampil daftar, cari, ubah, hapus data siswa. Peserta didik beserta data kelas dan kontak orang tua.
- Modul Nilai: tambah, tampil daftar, cari, ubah, hapus data nilai. Nilai siswa per mata pelajaran dan semester.
- Modul Presensi: tambah, tampil daftar, cari, ubah, hapus data presensi. Catatan kehadiran harian siswa.
- Menu Input Presensi (`?r=custom&c=presensi`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Kepala Sekolah / Admin | Kepala Sekolah |
| `staff` | `staff123` | Guru | Bu Ani Guru |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `kelas` — Kelas: `id`, `nama` (text), `wali_kelas` (text), `ruang` (text), `created_at`, `updated_at`.
- `guru` — Guru: `id`, `nama` (text), `mapel` (text), `telepon` (text), `status` (options), `created_at`, `updated_at`.
- `siswa` — Siswa: `id`, `nis` (text), `nama` (text), `kelas_id` (ref), `orangtua` (text), `telepon_ortu` (text), `status` (options), `created_at`, `updated_at`.
- `nilai` — Nilai: `id`, `siswa_id` (ref), `mapel` (text), `nilai_angka` (number), `semester` (options), `created_at`, `updated_at`.
- `presensi` — Presensi: `id`, `siswa_id` (ref), `tanggal` (date), `status` (options), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-kelas.png](docs/screenshots/03-kelas.png)
![04-guru.png](docs/screenshots/04-guru.png)
![05-siswa.png](docs/screenshots/05-siswa.png)
![06-nilai.png](docs/screenshots/06-nilai.png)
![07-presensi.png](docs/screenshots/07-presensi.png)
![08-presensi.png](docs/screenshots/08-presensi.png)
![09-form-tambah.png](docs/screenshots/09-form-tambah.png)
![10-laporan.png](docs/screenshots/10-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- P
- r
- e
- d
- i
- k
- a
- t
-  
- m
- e
- m
- a
- k
- a
- i
-  
- a
- m
- b
- a
- n
- g
-  
- t
- e
- t
- a
- p
-  
- A
- /
- B
- /
- C
- /
- D
-  
- d
- i
-  
- a
- t
- a
- s
-  
- d
- a
- n
-  
- d
- a
- p
- a
- t
-  
- d
- i
- s
- e
- s
- u
- a
- i
- k
- a
- n
-  
- o
- l
- e
- h
-  
- p
- e
- n
- g
- e
- m
- b
- a
- n
- g
- .
-  
- A
- p
- l
- i
- k
- a
- s
- i
-  
- b
- e
- l
- u
- m
-  
- m
- e
- n
- c
- a
- k
- u
- p
-  
- j
- a
- d
- w
- a
- l
-  
- p
- e
- l
- a
- j
- a
- r
- a
- n
- ,
-  
- p
- e
- m
- b
- a
- y
- a
- r
- a
- n
-  
- S
- P
- P
- ,
-  
- d
- a
- n
-  
- r
- a
- p
- o
- r
-  
- k
- u
- r
- i
- k
- u
- l
- u
- m
- M
- e
- r
- d
- e
- k
- a
-  
- r
- e
- s
- m
- i
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.
