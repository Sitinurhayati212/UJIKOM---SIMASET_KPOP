# UJIKOM---SIMASET_KPOP

# SIMASET KPOP — Sistem Manajemen Data Pengguna dan Produk
Aplikasi web berbasis PHP Native yang digunakan untuk mengelola data pengguna dan produk pada SIMASET KPOP. Aplikasi ini menerapkan konsep CRUD (Create, Read, Update, Delete) dengan tampilan antarmuka menggunakan Bootstrap 5 serta notifikasi interaktif menggunakan SweetAlert2.

## Fitur Utama
Dashboard: Menampilkan ringkasan jumlah data produk dan pengguna serta informasi data terbaru.

Manajemen Data Produk: Menampilkan, menambahkan, mengedit, dan menghapus data produk.

Manajemen Data Pengguna: Menampilkan, menambahkan, mengedit, dan menghapus data pengguna.

Pencarian Data: Memudahkan pengguna menemukan data berdasarkan kata kunci.

Filter dan Sorting: Mengatur tampilan data berdasarkan kriteria tertentu.

Pagination: Membagi tampilan data ke dalam beberapa halaman.

Validasi Input: Memastikan data yang dimasukkan sesuai dengan ketentuan sistem.

Keamanan Data: Menggunakan Prepared Statements (mysqli) untuk query database dan htmlspecialchars() untuk membantu mencegah serangan XSS.

Notifikasi SweetAlert2: Menampilkan pemberitahuan keberhasilan maupun kegagalan saat melakukan operasi data.

## Teknologi yang Digunakan
PHP Native

MySQL / MariaDB

Bootstrap 5

SweetAlert2

HTML5

## Cara Menjalankan di Lokal (Laragon)
Salin folder proyek ke C:\laragon\www\simaset.

Jalankan Apache dan MySQL melalui Laragon.

Buka phpMyAdmin melalui http://localhost/phpmyadmin.

Buat database sesuai nama database yang digunakan pada proyek.

Import file database SQL ke dalam database tersebut.

Sesuaikan konfigurasi koneksi database pada koneksi.php.

Buka aplikasi melalui browser dengan alamat http://localhost/simaset/index.php.

Sesuaikan konfigurasi koneksi database pada koneksi.php.

Buka aplikasi melalui browser dengan alamat http://localhost/simaset/index.php
