<<<<<<< HEAD
# Coffee Attendance

Prototipe presensi kedai kopi, mobile-first (390 px; maksimum 480 px), Laravel 12 / PHP 8.2+ / Blade / MySQL / PWA. Berdasarkan desain Figma dan analisis kebutuhan dua role. Tidak memakai React, REST API terpisah atau Firebase.

## 1. Instalasi di Laragon (Windows)

1. Pasang Laragon dengan PHP 8.2 atau lebih baru, Composer 2 dan MySQL. Pilih **Start All**. Pastikan ekstensi PHP pdo_mysql, mbstring, openssl, fileinfo, XML, ctype, curl, dom aktif. Untuk tes SQLite aktifkan juga pdo_sqlite dan sqlite3.
2. Ekstrak ZIP ke folder C:/laragon/www/coffee-attendance. Pastikan berkas artisan berada langsung di folder tersebut.
3. Buka **Terminal Laragon** dan jalankan:

       cd C:/laragon/www/coffee-attendance
       composer install
       copy .env.example .env
       php artisan key:generate

4. Buka HeidiSQL atau MySQL di Laragon, buat database kosong:

       CREATE DATABASE coffee_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

5. Periksa .env (sesuaikan port, username/password MySQL):

       APP_URL=http://localhost:8000
       DB_CONNECTION=mysql
       DB_HOST=127.0.0.1
       DB_PORT=3306
       DB_DATABASE=coffee_attendance
       DB_USERNAME=root
       DB_PASSWORD=
       SESSION_DRIVER=file

6. Jalankan:

       php artisan config:clear
       php artisan migrate --seed
       php artisan serve

   Buka **http://localhost:8000**. Direktori public harus menjadi document root jika memakai virtual host Apache/Nginx Laragon. Jangan arahkan document root ke folder proyek. Jika port berbeda, sesuaikan APP_URL.
7. Untuk reset seluruh data demo (menghapus data yang ada!) jalankan php artisan migrate:fresh --seed. Gunakan hanya pada database demo.

Tidak perlu npm atau build frontend. Font DM Sans serta ikon PWA tersedia secara lokal; dependency Laravel diinstal melalui Composer. File .env berisi rahasia lokal dan tidak disertakan di ZIP.

## 2. Akun demo

| Role | Login | Password |
|---|---|---|
| Admin outlet | admin | 123 |
| Crew Rizky | crew | 123 |
| Crew Lintang | lintang | 123 |
| Crew Nadia | nadia | 123 |
| Crew Dimas | dimas | 123 |
| Crew Ayu | ayu | 123 |

Password sederhana hanya untuk demonstrasi lokal. Semua password di-hash oleh Laravel. Untuk penerapan sungguhan gunakan password kuat, APP_DEBUG=false, HTTPS, dan validasi keamanan tambahan. Jadwal dibuat relatif terhadap tanggal seeder (12 hari sebelumnya dan 14 hari ke depan); crew memiliki shift Pagi pada hari seeder.

## 3. Demonstrasi

- Buka splash 1,5 detik, login sebagai crew. Pilih simulasi 1.200 m dan tekan Check In: harus ditolak; pilih 25 m dan tekan Check In: harus berhasil. Reload halaman, timer berlanjut sesuai jam masuk tersimpan. Check Out menutup sesi; percobaan ulang ditolak. Rekap menghitung data database; sesi terbuka tidak menambah total/jam rata-rata selesai.
- Kalender: pindah bulan dan tanggal. Pemilihan tanggal hanya untuk detail, tidak mengubah tanggal presensi server.
- Buat izin/sakit/cuti/koreksi, unggah lampiran (PDF/JPG/PNG maks 5 MB), batalkan jika masih menunggu.
- Login admin, buat jadwal tunggal atau rentang tanggal, pilih hari berulang dan Terbitkan. Gunakan Cek Benturan untuk pratinjau tanpa menyimpan. Jadwal ganda atau bentrok antarhari ditolak secara atomik. Ubah draft menjadi terbit via form edit. Jadwal dengan presensi terkunci agar histori tetap benar.
- Pada admin → Presensi, filter periode/nama/shift/status; buka koreksi dengan alasan. Laporan menyediakan filter, CSV serta Cetak browser. Admin → Pengajuan: setujui atau tolak (alasan wajib untuk tolak). Koreksi yang disetujui menerapkan usulan waktu pada presensi dan menghasilkan audit. Lampiran hanya dapat diunduh oleh pemilik atau admin.
- Admin → Lainnya: pengaturan outlet, jenis shift, notifikasi, pengumuman, audit, profil. Akun karyawan dapat diarsipkan tanpa menghapus riwayat. Pengumuman ditujukan kepada semua staf aktif atau satu staf.
- Toleransi default 15 menit; status tepat waktu dihitung hingga batas toleransi. Waktu dihitung di server Asia/Jakarta. Check-out boleh lintas tengah malam. Koreksi manual menggunakan tanggal jam penuh; usulan koreksi dengan jam pulang lebih awal ditafsirkan sebagai hari berikutnya.
- Peta adalah ilustrasi, bukan peta geografis aktual. Koordinat awal adalah nilai contoh dari desain, bukan verifikasi alamat outlet. Pengaturan simulasi dapat diubah admin; mode GPS mengirim koordinat dan akurasi saat presensi, jarak Haversine dihitung ulang oleh server. GPS browser dapat dipalsukan; ini bukan sistem anti-fraud produksi.

## 4. PWA pada Android

- Pada Chrome desktop, localhost dipercaya sebagai secure context. Di Android, buka URL HTTPS dengan sertifikat yang dipercaya ponsel (localhost hanya menunjuk perangkat itu sendiri).
- Untuk eksperimen pada Wi-Fi lokal: jalankan php artisan serve --host=0.0.0.0 --port=8000 dan buka IP komputer dari ponsel (mis. http://192.168.x.x:8000). Izinkan port pada firewall jaringan privat. Ini cukup untuk menguji tampilan dan transaksi dasar, **bukan** instalasi PWA/GPS jika HTTP biasa.
- Untuk instalasi dan GPS gunakan Laragon Auto SSL/virtual host HTTPS dengan sertifikat lokal yang dipercaya perangkat dan hostname yang dapat di-resolve dari ponsel, atau reverse proxy HTTPS/tunnel/server HTTPS milik Anda. Set APP_URL=https://nama-host, SESSION_SECURE_COOKIE=true dan konfigurasi document root ke public. Jika memakai reverse proxy, konfigurasi trusted proxy sesuai lingkungan. Jangan mengekspos akun demo dan APP_DEBUG ke internet publik.
- Di Chrome Android pilih menu ⋮ → **Instal aplikasi** / **Tambahkan ke layar utama**. Tombol instal dalam aplikasi muncul apabila browser mengirim event instalasi. Buka dari ikon untuk standalone portrait.
- Uji DevTools → Application → Manifest dan Service Workers. Aktifkan Offline, navigasi ulang: halaman offline muncul. Service worker hanya cache CSS/JS/font/ikon/manifest/fallback; login, halaman privat, lampiran dan transaksi tidak di-cache. Matikan offline untuk presensi. Jika mengubah aset, naikkan versi CACHE pada service-worker.js untuk pembaruan.

## 5. Struktur MVC

- app/Models: 8 model Eloquent dan relasi. Model LeaveRequest mewakili tabel requests, Notice mewakili notifications.
- app/Http/Controllers: login/profil, crew, administrasi.
- app/Http/Middleware: autentikasi sesi aktif, pemeriksaan role, Cache-Control no-store.
- app/Services: validasi lokasi, audit/notifikasi, koreksi, benturan jadwal.
- resources/views: Blade layout, komponen yang dapat dipakai ulang, halaman autentikasi, crew dan admin.
- database/migrations: 8 tabel, foreign key, unique schedule dan attendance. database/seeders: akun/jadwal/log contoh.
- public/css/app.css, public/js/app.js, manifest/service worker.
- tests/Feature: tes integrasi dengan SQLite memory agar tidak mengubah MySQL demo. Jalankan php artisan test. Pemeriksaan MySQL nyata tetap disarankan.

## 6. Catatan prototype

Desain lima layar crew mengikuti Figma; layar admin/pengajuan/profil dikembangkan dalam design system yang sama. Status ketidakhadiran dihitung dari jadwal terbit, izin disetujui, dan batas akhir shift. Status sesi belum lengkap bukan jam pulang otomatis. Aplikasi memerlukan jaringan untuk semua mutasi. Jika koneksi putus, coba muat ulang beranda dahulu untuk memastikan sesi mana yang tersimpan sebelum mengulang aksi. Lampiran tersimpan privat di storage/app/private. Tidak ada registrasi publik, pelacakan terus-menerus, autentikasi eksternal, atau sinkronisasi presensi offline.

## 7. Diagnosis

- Error koneksi DB: pastikan MySQL berjalan, nama database benar, periksa password/port, php artisan config:clear.
- Key tidak ada: php artisan key:generate.
- Blade/config lama: php artisan optimize:clear.
- Cache lama PWA: DevTools → Application → Clear storage/Unregister; load ulang.
- Jika mendapat 403, pastikan login dengan role yang benar. Jika akun nonaktif/arsip, hubungi admin.
=======

# ☕ Coffee Attendance

### Mobile Employee Attendance System

![Platform](https://img.shields.io/badge/Platform-Android-green)
![Flutter](https://img.shields.io/badge/Framework-Flutter-blue)
![Dart](https://img.shields.io/badge/Language-Dart-0175C2)
![Firebase](https://img.shields.io/badge/Backend-Firebase-orange)
![Figma](https://img.shields.io/badge/Design-Figma-purple)
![Status](https://img.shields.io/badge/Status-In%20Development-yellow)

## 📖 Deskripsi Aplikasi

Coffee Attendance merupakan rancangan aplikasi presensi berbasis mobile yang ditujukan bagi barista dan staf outlet kedai kopi.

Aplikasi ini dirancang untuk mempermudah pencatatan kehadiran karyawan, pemantauan durasi kerja, pemeriksaan lokasi, pengelolaan jadwal shift, serta akses riwayat presensi secara terintegrasi melalui perangkat Android.

Proyek ini dikembangkan sebagai bagian dari tugas mata kuliah Pemrograman Perangkat Bergerak di Universitas PGRI Madiun.

## 🎯 Tujuan Pengembangan

- Mendigitalisasi sistem presensi karyawan kedai kopi.
- Mengurangi potensi kesalahan pencatatan jam kerja.
- Mendukung validasi kehadiran berdasarkan lokasi GPS.
- Mempermudah akses informasi jadwal shift.
- Mengotomatisasi perhitungan durasi kerja.
- Mempermudah akses riwayat dan rekapitulasi presensi.

## ✨ Rancangan Fitur Utama

| Fitur | Deskripsi |
|---|---|
| Splash Screen | Menampilkan identitas aplikasi |
| Login Karyawan | Autentikasi menggunakan ID karyawan dan password |
| Dashboard | Menampilkan profil, status kerja, dan informasi shift |
| Check-in | Mencatat waktu masuk karyawan |
| Check-out | Mencatat waktu pulang karyawan |
| GPS Validation | Memeriksa lokasi karyawan terhadap lokasi outlet |
| Work Duration | Menampilkan durasi kerja selama sesi aktif |
| Shift Calendar | Menampilkan kalender jadwal kerja |
| Attendance History | Menampilkan riwayat kehadiran karyawan |
| Attendance Summary | Menampilkan total jam, hari, dan rata-rata durasi kerja |

## 🛠️ Rencana Teknologi

| Teknologi | Kegunaan |
|---|---|
| Flutter | Framework pengembangan aplikasi mobile |
| Dart | Bahasa pemrograman |
| Firebase Authentication | Autentikasi pengguna |
| Cloud Firestore | Penyimpanan data aplikasi |
| Cloud Functions | Validasi dan pemrosesan data pada server |
| Google Maps SDK | Visualisasi peta dan lokasi |
| GPS / Geolocation | Pemeriksaan lokasi presensi |
| Figma | Perancangan UI/UX |
| Visual Studio Code | Code editor |
| Android SDK | Build dan pengujian aplikasi |
| Git & GitHub | Version control |

## 📱 Spesifikasi Minimum Perangkat

| Komponen | Spesifikasi |
|---|---|
| Platform | Android |
| Sistem Operasi | Android 10 (API 29) |
| RAM | 3 GB |
| Prosesor | Quad-core 64-bit |
| Penyimpanan Kosong | 500 MB |
| Resolusi Layar | 720 x 1280 px |
| Ukuran Layar | 5 inci |
| Lokasi | GPS/GNSS |
| Koneksi Internet | 4G atau Wi-Fi |

## 🔄 Alur Sistem

1. Karyawan membuka aplikasi.
2. Karyawan login menggunakan ID dan password.
3. Sistem melakukan autentikasi akun.
4. Sistem menampilkan dashboard presensi.
5. Sistem memeriksa jadwal shift.
6. Sistem melakukan validasi lokasi.
7. Karyawan melakukan check-in.
8. Sistem menampilkan durasi kerja berjalan.
9. Karyawan melakukan check-out.
10. Sistem menghitung durasi kerja.
11. Sistem menyimpan dan menampilkan rekap presensi.

## 🎨 Rancangan UI/UX

Coffee Attendance menggunakan konsep desain minimalis dengan kombinasi warna cokelat, krem, dan peach yang menyesuaikan identitas visual kedai kopi.

Rancangan antarmuka terdiri dari:

- Splash Screen
- Login Screen
- Dashboard Check-in
- Dashboard Check-out
- Rekap Absensi Karyawan
- Kalender Shift
- Peta Lokasi Outlet

## 🔐 Target Keamanan Sistem

- Autentikasi akun karyawan.
- Validasi waktu presensi melalui server.
- Pembatasan akses data berdasarkan akun.
- Pencegahan pencatatan presensi ganda.
- Penggunaan lokasi hanya saat diperlukan.
- Perlindungan privasi data karyawan.
- Komunikasi data melalui HTTPS.

## 📊 Development Roadmap

- [x] Analisis kebutuhan pengguna
- [x] Analisis permasalahan
- [x] Perancangan flowchart sistem
- [x] Perancangan UI/UX melalui Figma
- [x] Penentuan spesifikasi perangkat
- [x] Penentuan kebutuhan fungsional
- [x] Penentuan kebutuhan nonfungsional
- [ ] Validasi kebutuhan pengguna
- [ ] Implementasi Flutter
- [ ] Integrasi Firebase
- [ ] Implementasi validasi GPS
- [ ] Implementasi sistem presensi
- [ ] Pengujian Black Box
- [ ] Pengujian perangkat Android
- [ ] Pengembangan dashboard manajer

## 📂 Repository

Untuk mengunduh repository ini, jalankan perintah:

    git clone https://github.com/LintangFidho2704/Pemrograman-Bergerak.git

## 👨‍💻 Developer

| Identitas | Keterangan |
|---|---|
| Nama | Muhammad Lintang Fidho A M. |
| NIM | 2305101138 |
| Kelas | TIF 7E |
| Program Studi | Teknik Informatika |
| Mata Kuliah | Pemrograman Perangkat Bergerak |
| Universitas | Universitas PGRI Madiun |
| Tahun | 2026 |

## 📌 Project Status

Proyek Coffee Attendance berada pada tahap analisis kebutuhan, perancangan UI/UX, dan persiapan pengembangan aplikasi mobile.

Implementasi dan pengujian sistem menjadi bagian dari tahap pengembangan berikutnya.

---

<div align="center">

### ☕ Coffee Attendance

Presensi Digital untuk Barista dan Staf Outlet

Developed by Muhammad Lintang Fidho A M.

Universitas PGRI Madiun © 2026

</div>
>>>>>>> 4339adda389776c265fe8a564381cf98ff1f683d
