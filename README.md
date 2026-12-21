# Sistem Informasi Akademik Mini

Aplikasi web untuk membantu pengelolaan kegiatan akademik perguruan tinggi: data akademik, Kartu Rencana Studi (KRS), jadwal kuliah, dan nilai mahasiswa.

Dikembangkan secara berkelompok oleh 7 anggota Program Studi Teknik Informatika, UIN Sunan Gunung Djati Bandung, menggunakan **Laravel**, **MySQL**, dan **Bootstrap 5**, dengan kolaborasi melalui Git dan GitHub.

Repository: <https://github.com/ArhamMahasin/sistem-informasi-akademik-mini>

---

## Daftar Isi

1. [Ringkasan Proyek](#1-ringkasan-proyek)
2. [Peran dan Fitur](#2-peran-dan-fitur)
3. [Aturan Akademik](#3-aturan-akademik)
4. [Struktur Database](#4-struktur-database)
5. [Teknologi dan Desain](#5-teknologi-dan-desain)
6. [Menjalankan Proyek](#6-menjalankan-proyek)
7. [Pengujian](#7-pengujian)
8. [Kolaborasi Git dan GitHub](#8-kolaborasi-git-dan-github)
9. [Tim Pengembang](#9-tim-pengembang)
10. [Keamanan](#10-keamanan)
11. [Status Pengembangan](#11-status-pengembangan)

---

## 1. Ringkasan Proyek

| Keterangan       | Detail                                   |
| ---------------- | ---------------------------------------- |
| Nama proyek      | Sistem Informasi Akademik Mini           |
| Institusi        | UIN Sunan Gunung Djati Bandung           |
| Fakultas / Prodi | Sains dan Teknologi / Teknik Informatika |
| Anggota          | 7 orang                                  |
| Backend          | Laravel (PHP 8.4 atau lebih baru)        |
| Database         | MySQL 8.4 (Docker)                       |
| Frontend         | Blade, Bootstrap 5, JavaScript (Vite)    |
| Branch utama     | `main`                                   |

Arsitektur: satu proyek Laravel yang menggabungkan backend dan frontend melalui Blade (tanpa React atau API terpisah).

Tujuan:

1. Membantu administrator mengelola data akademik dan pengguna.
2. Memudahkan mahasiswa mengisi dan mengelola KRS.
3. Memudahkan dosen mengelola kelas dan memberikan nilai.
4. Menyediakan informasi akademik mahasiswa secara terpusat.

---

## 2. Peran dan Fitur

### Administrator

- Dashboard dan laporan akademik.
- **Data Pengguna**: satu halaman untuk semua akun. Tombol **+ Tambah Pengguna** menyediakan pilihan Mahasiswa, Dosen, atau Admin (akun dan profil dibuat sekaligus), serta ubah, hapus, dan reset password.
- Data akademik: program studi, angkatan, mata kuliah, kelas kuliah, dan jadwal.
- Pengaturan akademik: tahun akademik, semester aktif, periode KRS, periode nilai, dan kenaikan semester massal.
- **Koreksi nilai semester lama**: tombol _Buka Koreksi Nilai_ pada kelas kuliah memberi izin 7 hari bagi dosen pengampu.

### Dosen

- Dashboard, kelas yang diampu, dan jadwal mengajar.
- Daftar mahasiswa per kelas.
- Input dan ubah nilai sesuai periode yang ditentukan admin.
- Rekap nilai dan riwayat kelas yang pernah diajar.
- Profil dan password.

### Mahasiswa

- Dashboard: IP semester sebelumnya, IPK, dan total SKS.
- Jadwal kuliah mingguan dan riwayat nilai.
- **KRS**: centang beberapa kelas, lalu klik _Tambahkan Kelas yang Dipilih_ satu kali. Jika ada satu kelas yang gagal, seluruh pilihan dibatalkan. Setelah itu klik _Simpan KRS_.
- Ubah atau batalkan KRS selama periode KRS dibuka.
- Profil dan password.

> KRS tidak memerlukan persetujuan Dosen Pembimbing Akademik (DPA) dan tidak menyediakan fitur cetak atau unduh.

---

## 3. Aturan Akademik

### 3.1 Pengambilan Mata Kuliah

- Mahasiswa mengambil mata kuliah sesuai semester Ganjil atau Genap yang sedang aktif.
- Mata kuliah semester berjalan diambil pada kelas asal mahasiswa.
- Mata kuliah semester lebih rendah (mengulang) dapat diambil pada kelas A, B, C, atau D sesuai kuota dan jadwal.
- **Mata kuliah semester atas** hanya dapat diambil jika **IP semester sebelumnya minimal 3,00**.
- Hanya mahasiswa berstatus **Aktif** yang dapat mengubah KRS. Mahasiswa berstatus Cuti, Lulus, atau Nonaktif tetap dapat membuka halaman KRS, tetapi hanya untuk melihat dan akan melihat keterangan statusnya.
- Kelas yang belum memiliki jadwal tidak dapat dipilih.

### 3.2 Batas Maksimal SKS

Ditentukan oleh IP dari **semester terakhir yang diikuti** (mahasiswa yang cuti tidak otomatis mendapat batas tertinggi).

| IP semester sebelumnya | Maksimal SKS |
| ---------------------- | -----------: |
| IP ≥ 3,00              |           24 |
| 2,50 ≤ IP < 3,00       |           21 |
| 2,00 ≤ IP < 2,50       |           18 |
| IP < 2,00              |           15 |

Mahasiswa tanpa riwayat semester sebelumnya (mahasiswa baru) mendapat batas 24 SKS.

### 3.3 Kelas dan Kuota

- Setiap angkatan memiliki kelas A, B, C, dan D dengan kapasitas maksimal 35 mahasiswa.
- Kursi dihitung dari KRS yang **tersimpan**, ditambah draf yang diubah pada periode KRS berjalan. Draf lama dari periode yang sudah ditutup tidak menahan kursi.
- Halaman Kelas Kuliah admin menampilkan jumlah peserta dengan format `25 tersimpan, 5 draf / 35`.
- Admin dapat menghapus satu mata kuliah dari KRS mahasiswa tanpa menghapus KRS atau akunnya.

### 3.4 Penilaian

| Komponen  | Bobot |
| --------- | ----: |
| Kehadiran |   10% |
| Tugas     |   20% |
| UTS       |   25% |
| UAS       |   30% |
| Praktikum |   15% |

| Nilai akhir | Huruf | Bobot |
| ----------- | :---: | ----: |
| 80–100      |   A   |     4 |
| 70–<80      |   B   |     3 |
| 60–<70      |   C   |     2 |
| 50–<60      |   D   |     1 |
| 0–<50       |   E   |     0 |

- Dosen hanya dapat menginput nilai pada kelas yang diampu, selama periode nilai dibuka.
- Baris mahasiswa yang kelima kolomnya dikosongkan dilewati (boleh diisi belakangan).
- Untuk semester lama, koreksi nilai hanya bisa dilakukan setelah admin membuka izin koreksi. Perubahan tetap tercatat di riwayat nilai.
- IP dihitung per semester, IPK dari seluruh hasil. Jika mata kuliah diulang, nilai terbaru dipakai untuk IPK. Riwayat nilai lama tetap tersimpan.

### 3.5 Kenaikan Semester

- Hanya dapat dijalankan **setelah periode KRS ditutup**.
- Hanya sekali untuk setiap tahun akademik.
- Mahasiswa berstatus **Aktif dan Cuti** ikut dinaikkan. **Semester cuti tetap dihitung** agar semester mahasiswa selalu sinkron dengan angkatannya dan paritas Ganjil/Genap tetap cocok. Mata kuliah yang terlewat selama cuti dapat diambil kembali melalui mata kuliah tambahan pada semester dengan paritas yang sama.
- Mahasiswa berstatus Lulus dan Nonaktif tidak dinaikkan.
- Mahasiswa yang mencapai semester 14 dilewati (semester cuti ikut terhitung dalam batas ini).

---

## 4. Struktur Database

| Tabel                       | Keterangan                                         |
| --------------------------- | -------------------------------------------------- |
| `users`                     | Akun dan autentikasi                               |
| `mahasiswa`, `dosen`        | Profil mahasiswa dan dosen                         |
| `program_studi`, `angkatan` | Data master                                        |
| `mata_kuliah`               | Mata kuliah                                        |
| `tahun_akademik`            | Tahun akademik, semester, periode KRS dan nilai    |
| `kelas_kuliah`              | Kelas per mata kuliah, termasuk izin koreksi nilai |
| `jadwal_kuliah`             | Jadwal dan ruangan                                 |
| `krs`, `detail_krs`         | KRS dan mata kuliah yang diambil                   |
| `nilai`, `riwayat_nilai`    | Nilai dan riwayat perubahannya                     |
| `riwayat_status_mahasiswa`  | Riwayat perubahan status mahasiswa                 |
| `kenaikan_semester`         | Catatan kenaikan semester massal                   |

Perubahan struktur database harus dikoordinasikan dengan anggota tim yang terkait.

---

## 5. Teknologi dan Desain

| Teknologi                            | Fungsi            |
| ------------------------------------ | ----------------- |
| Laravel, PHP                         | Backend           |
| MySQL                                | Basis data        |
| Blade, Bootstrap 5, JavaScript, Vite | Antarmuka         |
| Docker Compose                       | Menjalankan MySQL |
| Git, GitHub                          | Version control   |

Konsep desain: **Minimalis Modern Akademik**: font Inter, sidebar kiri, navbar atas, dan komponen card, tabel, badge, serta form yang konsisten. Warna utama `#2563EB` dengan latar `#F3F4F6`.

Komponen bersama berada di `resources/views/components/` (misalnya `page-header` dan `sidebar`). Panduan lebih rinci ada di folder `docs/`.

---

## 6. Menjalankan Proyek

### 6.1 Kebutuhan

Git, PHP 8.4+, Composer, Node.js dan npm, Docker Desktop, serta Visual Studio Code.

```powershell
git --version
php --version
composer --version
node --version
docker compose version
```

### 6.2 Instalasi

```powershell
git clone https://github.com/ArhamMahasin/sistem-informasi-akademik-mini.git
cd sistem-informasi-akademik-mini
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

### 6.3 Konfigurasi database

Nilai database sudah tersedia di `.env.example`. Pastikan pasangan berikut **sama** di `.env`:

| Dipakai Laravel | Dipakai container MySQL |
| --------------- | ----------------------- |
| `DB_DATABASE`   | `MYSQL_DATABASE`        |
| `DB_USERNAME`   | `MYSQL_USER`            |
| `DB_PASSWORD`   | `MYSQL_PASSWORD`        |

Catatan:

- Jangan unggah `.env` ke GitHub dan jangan bagikan password atau token.
- Port MySQL hanya dibuka untuk komputer lokal (`127.0.0.1:3306`).
- Mengubah password di `.env` tidak mengubah password database yang sudah tersimpan di Docker volume.
- Jangan menjalankan `docker compose down -v` karena akan menghapus seluruh data.

### 6.4 Database dan aplikasi

Pastikan Docker Desktop berjalan, lalu:

```powershell
docker compose up -d mysql
docker compose ps          # tunggu status "healthy"
php artisan config:clear
php artisan migrate
php artisan db:seed        # data contoh, hanya untuk lingkungan lokal
```

Jalankan aplikasi di dua terminal:

```powershell
npm run dev
```

```powershell
php artisan serve
```

Buka <http://127.0.0.1:8000>.

### 6.5 Akun contoh

Dibuat oleh seeder dan **hanya untuk lingkungan lokal**. Password semua akun: `password123`.

| Peran     | Username                                 |
| --------- | ---------------------------------------- |
| Admin     | `admin`                                  |
| Dosen     | `dosen01`, `dosen02`                     |
| Mahasiswa | `2026000001`, `2026000002`, `2026000003` |

### 6.6 Masalah umum

| Gejala                                           | Penyebab dan solusi                                                               |
| ------------------------------------------------ | --------------------------------------------------------------------------------- |
| `SQLSTATE[HY000] [2002] ... actively refused it` | MySQL belum berjalan. Jalankan `docker compose up -d mysql` dan tunggu `healthy`. |
| `Unknown column ...`                             | Ada migrasi baru. Jalankan `php artisan migrate`.                                 |
| `composer install` gagal karena versi PHP        | Proyek membutuhkan PHP 8.4 atau lebih baru.                                       |
| Tampilan tidak termuat                           | Jalankan `npm run dev` atau `npm run build`.                                      |

---

## 7. Pengujian

Proyek memiliki tes otomatis (PHPUnit) yang memakai SQLite di memori, sehingga tidak membutuhkan MySQL.

```powershell
php artisan test
```

Jalankan sebelum membuat Pull Request. Tes mencakup autentikasi, hak akses, aturan KRS, penilaian, manajemen pengguna, dan pengaturan akademik.

---

## 8. Kolaborasi Git dan GitHub

### 8.1 Aturan utama

1. Kerjakan fitur sesuai pembagian tugas, pada **branch masing-masing**.
2. **Jangan push langsung ke `main`.** Semua perubahan lewat Pull Request.
3. Pull Request diperiksa dan disetujui ketua. Anggota tidak melakukan merge sendiri.
4. Jangan mengubah Design System dan Master Layout tanpa koordinasi.
5. Jangan mengubah file milik anggota lain tanpa komunikasi.
6. Jangan mengunggah `.env`, password, token, atau file `*.sql` hasil ekspor database.
7. Jalankan `php artisan test` dan uji fitur sebelum mengajukan Pull Request.

### 8.2 Alur kerja

```powershell
git switch main
git pull origin main
git switch -c feature/nama-fitur

# kerjakan fitur, lalu:
git status
git add .
git commit -m "Pesan commit yang jelas"
git push -u origin feature/nama-fitur
```

Setelah itu buka GitHub, pilih **Pull requests → New pull request**, atur base ke `main`, isi judul dan deskripsi, lalu tunggu pemeriksaan ketua.

Contoh deskripsi Pull Request:

```text
## Ringkasan
Menambahkan fitur pengelolaan data pengguna administrator.

## Perubahan
- Halaman daftar pengguna.
- Tambah dan ubah pengguna dengan validasi.

## Pengujian
- [ ] php artisan test lulus
- [ ] Fitur diuji manual di browser
```

### 8.3 Nama branch

| Anggota   | Branch                       |
| --------- | ---------------------------- |
| 1 (Ketua) | `feature/ui-auth-layout`     |
| 2         | `feature/admin-pengguna`     |
| 3         | `feature/admin-akademik`     |
| 4         | `feature/admin-pengaturan`   |
| 5         | `feature/modul-dosen`        |
| 6         | `feature/mahasiswa-krs`      |
| 7         | `feature/mahasiswa-akademik` |

---

## 9. Tim Pengembang

| Anggota   | Tanggung jawab                                                                   |
| --------- | -------------------------------------------------------------------------------- |
| 1 (Ketua) | UI/UX, Design System, Master Layout, autentikasi, integrasi, dan koordinasi      |
| 2         | Admin: Data Pengguna (mahasiswa, dosen, admin, reset password, profil)           |
| 3         | Admin: Data Akademik (program studi, angkatan, mata kuliah, kelas, jadwal)       |
| 4         | Admin: Pengaturan Akademik (tahun akademik, periode, kenaikan semester, laporan) |
| 5         | Modul Dosen (kelas, jadwal, input nilai, rekap)                                  |
| 6         | Modul Mahasiswa: KRS                                                             |
| 7         | Modul Mahasiswa: Akademik (dashboard, IP/IPK, jadwal, riwayat nilai, profil)     |

Setiap anggota mengerjakan frontend dan backend modulnya sendiri, termasuk tampilan, route, controller, validasi, dan kebutuhan database.

---

## 10. Keamanan

- Password disimpan dalam bentuk hash; ganti password meminta password lama.
- Setelah password diubah, sesi lain pada akun itu otomatis keluar.
- Akses dibatasi per peran. Dosen hanya mengelola kelas dan nilainya sendiri, mahasiswa hanya data miliknya.
- Percobaan login dibatasi per akun dan per alamat IP.
- NIM dan NIDN harus unik, dan dipakai sebagai username.
- Validasi dilakukan di sisi server: batas SKS, kapasitas kelas, bentrok jadwal, status mahasiswa, dan periode nilai.
- Data yang sudah dipakai (mata kuliah di KRS, mahasiswa atau dosen yang punya KRS atau jadwal) tidak dapat diubah atau dihapus sembarangan.

**Sebelum aplikasi dipakai di luar komputer lokal:** ganti seluruh password database dan `APP_KEY`, set `APP_ENV=production` dan `APP_DEBUG=false`, serta jangan jalankan seeder contoh.

---

## 11. Status Pengembangan

**Selesai**

- [x] Perencanaan, aturan akademik, dan pembagian tugas.
- [x] Repository, aturan branch, dan Pull Request.
- [x] Design System, UI Showcase, dan Master Layout.
- [x] Autentikasi dan hak akses berdasarkan peran.
- [x] Modul administrator (pengguna, data akademik, pengaturan akademik, laporan).
- [x] Modul dosen.
- [x] Modul mahasiswa (dashboard, KRS, jadwal, riwayat nilai).
- [x] Pengujian otomatis.
- [x] Perbaikan keamanan dan logika akademik.
- [x] Pengelolaan mahasiswa dan dosen dalam satu menu Data Pengguna.
- [x] Pengisian KRS dengan pilihan centang, aturan semester atas, dan penanganan status cuti.
- [x] Koreksi nilai semester lama dengan izin admin.

**Berikutnya**

- [ ] Pengujian manual menyeluruh di browser (desktop dan mobile).
- [ ] Pengujian pada MySQL, termasuk perubahan terbaru.
- [ ] Penyempurnaan dokumentasi.
- [ ] Deployment aplikasi.

Perbarui daftar ini sesuai kondisi implementasi yang sebenarnya.

---

**Sistem Informasi Akademik Mini**
UIN Sunan Gunung Djati Bandung · Fakultas Sains dan Teknologi · Program Studi Teknik Informatika · 2026
