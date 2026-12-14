# Sistem Manajemen Inventaris Barang (InventarisKu)

Aplikasi web berbasis **PHP Native**, **MySQL**, dan **CSS3 Native** untuk mengelola katalog barang, kategori, stok, dan status ketersediaan inventaris, dilengkapi halaman dashboard dengan grafik batang vertikal stok per kategori serta fitur CRUD barang.

## Fitur Utama
- **Katalog (`index.php`):** Menampilkan daftar barang dengan pencarian nama/kode barang, filter kategori, foto barang, serta badge status (`Tersedia`, `Stok Menipis`, `Habis`).
- **Autentikasi (`auth/login.php` & `auth/register.php`):** Fitur login dan registrasi akun pengguna.
- **Dashboard (`pages/dashboard.php`):** Ringkasan statistik stok, grafik batang vertikal stok per kategori, pencarian/filter, serta tambah, edit, dan hapus data barang (`tambah.php`, `edit.php`, `hapus.php`).

## Cara Instalasi di Localhost (XAMPP / Laragon)
1. Letakkan folder proyek di direktori server lokal, misalnya `C:\xampp\htdocs\Project-Web Dasar` (atau folder *www* pada Laragon).
2. Jalankan layanan **Apache** dan **MySQL** dari XAMPP Control Panel atau Laragon.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database bernama `inventaris_db`, lalu **Import** file `database.sql` yang ada di folder proyek.
4. Sesuaikan pengaturan koneksi database pada `config/koneksi.php` bila diperlukan (`localhost`, `root`, password default kosong).
5. Buka aplikasi di browser melalui `http://localhost/Project-Web%20Dasar/index.php`.

## Akun Demo (Admin)
- **Username:** `Admin10`
- **Password:** `admin1234`
