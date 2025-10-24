# Aplikasi Absensi Dosen

Aplikasi Absensi Dosen adalah sistem manajemen kehadiran untuk dosen yang memungkinkan pencatatan dan pelaporan kehadiran secara efisien.

## Fitur Utama

- **Sistem Login**: Autentikasi untuk dosen dan admin
- **Pencatatan Kehadiran**: Check-in dan check-out dengan timestamp otomatis
- **Pengajuan Ketidakhadiran**: Dosen dapat mengajukan izin, sakit, atau cuti
- **Laporan Absensi**: Laporan detail dan ringkasan kehadiran
- **Ekspor Data**: Ekspor laporan ke format Excel
- **Manajemen Pengguna**: Admin dapat mengelola akun dosen
- **Impor Data**: Admin dapat mengimpor data dosen dari file CSV/Excel

## Persyaratan Sistem

- PHP 7.0 atau lebih tinggi
- MySQL 5.6 atau lebih tinggi
- Web server (Apache/Nginx)
- Browser web modern

## Instalasi

1. Clone atau download repository ini ke direktori web server Anda
2. Buat database MySQL baru
3. Konfigurasi koneksi database di file `config.php`
4. Akses aplikasi melalui browser

## Konfigurasi Database

Buka file `config.php` dan sesuaikan pengaturan koneksi database:

```php
$host = "localhost";
$username = "username_database";
$password = "password_database";
$database = "nama_database";
```

## Penggunaan

### Login

- Admin default: username `admin`, password `admin123`
- Dosen: username sesuai yang diatur oleh admin, password default `dosen123`

### Pencatatan Kehadiran

1. Login ke sistem
2. Pada dashboard, klik tombol "Check In" saat memulai kerja
3. Klik tombol "Check Out" saat selesai kerja
4. Untuk ketidakhadiran, klik "Ajukan Ketidakhadiran" dan isi formulir

### Manajemen Pengguna (Admin)

1. Login sebagai admin
2. Akses menu "Kelola Pengguna"
3. Tambah, edit, atau hapus pengguna

### Laporan Absensi (Admin)

1. Login sebagai admin
2. Akses menu "Laporan"
3. Filter berdasarkan bulan, tahun, dan dosen
4. Klik "Export ke Excel" untuk mengunduh laporan

### Import Data Dosen (Admin)

1. Login sebagai admin
2. Akses menu "Kelola Pengguna"
3. Klik "Import Data" dan unggah file CSV/Excel

## Struktur Aplikasi

- `index.php` - Halaman login
- `dashboard.php` - Dashboard utama
- `attendance_process.php` - Proses pencatatan kehadiran
- `reports.php` - Laporan absensi
- `export_report.php` - Ekspor laporan ke Excel
- `manage_users.php` - Manajemen pengguna
- `add_user.php` - Tambah pengguna baru
- `edit_user.php` - Edit pengguna
- `import_data.php` - Import data dosen
- `profile.php` - Profil pengguna
- `logout.php` - Proses logout

## Keamanan

- Autentikasi berbasis session
- Password di-hash menggunakan password_hash()
- Validasi input untuk mencegah SQL injection
- Pembatasan akses berdasarkan peran pengguna

## Pengembangan Lebih Lanjut

- Integrasi dengan Google Sheets API untuk sinkronisasi data otomatis
- Notifikasi email untuk pengajuan ketidakhadiran
- Dashboard statistik kehadiran yang lebih detail
- Sistem QR code untuk check-in/check-out

## Lisensi

© 2023 Aplikasi Absensi Dosen - All Rights Reserved