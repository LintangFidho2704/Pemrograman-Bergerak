# Hasil pengujian prototipe

Pengujian dilakukan pada PHP 8.4.28, Laravel 12 (versi pasti ada di composer.lock), pada 22 Desember 2026.

## Pengujian integrasi otomatis

- SQLite in-memory: 8 tes, 106 assertion, semuanya lulus.
- MariaDB 11.8.9 dengan koneksi PDO mysql: 8 tes, 106 assertion, semuanya lulus. Database uji terpisah, tidak disertakan dalam proyek.
- 39 route aplikasi terdaftar, seluruh halaman yang diperiksa menghasilkan HTTP 200 untuk akun sesuai role.
- Lint PHP, kompilasi Blade, validasi sintaks JavaScript dan manifest JSON berhasil.

Skenario:
1. Login/keluar, password salah, pembatasan akses role.
2. Check-in di luar radius ditolak, jarak 25 m diterima, sesi ganda ditolak, check-out dan rekap.
3. OFF, jadwal draft, izin disetujui memblokir check-in.
4. Semua halaman admin/crew utama, penerbitan jadwal, benturan jadwal, pembacaan crew.
5. Pengajuan, alasan penolakan wajib, notifikasi, koreksi, audit, CSV.
6. Pemilihan tanggal kalender tidak mengubah tanggal presensi; check-out lintas tengah malam.
7. Validasi jarak/akurasi GPS pada server dan penghentian akses akun nonaktif.
8. Cek konflik tanpa menyimpan, hak akses lampiran, pembatalan pengajuan milik sendiri dan header no-store.

## Pengujian browser lokal

Chromium headless, viewport 390 × 844 px. Beranda diuji pada lebar 320, 390, 480, dan 1000 px; tidak ada horizontal scroll dokumen. Halaman admin beranda, karyawan, jadwal, presensi, lainnya, pengajuan, laporan, pengaturan, form jadwal dan shift diuji pada lebar 320 px; semua HTTP 200 tanpa horizontal scroll dokumen. Tampilan login, beranda, sesi aktif, rekap, dan dashboard admin diperiksa secara visual. Alur login, check-in jarak 1.200 m ditolak, check-in 25 m berhasil, timer, check-out, logout serta login admin dijalankan. Tidak terdeteksi error JavaScript. Service worker teraktivasi pada localhost; fallback navigasi offline berfungsi.

## Batas pengujian

MySQL Oracle dan lingkungan Windows Laragon serta instalasi langsung di perangkat Android fisik belum dijalankan. MariaDB menggunakan driver mysql yang sama, tetapi pengujian pada MySQL/Laragon Anda tetap diperlukan. GPS fisik dan sertifikat HTTPS smartphone tidak diuji; logika Haversine server diuji dengan koordinat masukan. Peta adalah ilustrasi/simulasi dan koordinat default mengikuti nilai contoh desain. Tidak ada jaminan keamanan produksi. Prototipe menggunakan data dummy dan password sederhana.

Jalankan ulang tes setelah composer install dengan php artisan test. Default phpunit.xml memakai SQLite in-memory. Jika ingin menggunakan server MySQL untuk tes, buat database khusus uji, atur DB_CONNECTION=mysql dan DB_DATABASE=coffee_attendance_test pada environment proses test. Jangan menggunakan database operasional: RefreshDatabase dapat menghapus isi database tes.
