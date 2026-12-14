# Sistem Manajemen Karyawan & Absensi dengan Integrasi WhatsApp Gateway Fonnte

Aplikasi web berbasis **PHP Native (PDO)**, **MySQL/MariaDB**, **Bootstrap 5**, **JavaScript**, dan **PHP cURL** untuk mengelola data karyawan, absensi masuk/pulang, serta pengiriman notifikasi WhatsApp otomatis melalui **Fonnte API**.

## Struktur Folder Proyek
```text
karyawan-wa/
├── absensi/
│   ├── index.php                  # Halaman absensi mandiri karyawan (mobile-friendly)
│   ├── masuk.php                  # Proses absensi masuk + validasi 1x/hari + WA
│   └── pulang.php                 # Proses absensi pulang + validasi sudah masuk + WA
├── admin/
│   ├── index.php                  # Dashboard admin (4 kartu statistik & monitoring)
│   └── laporan.php                # Laporan absensi dengan filter tanggal & cetak
├── api/
│   └── fonnte.php                 # Integrasi cURL WhatsApp Gateway Fonnte & test mode
├── assets/
│   ├── css/style.css              # Styling dashboard sidebar & responsif
│   └── js/app.js                  # Jam real-time, toggle sidebar, & validasi form
├── auth/
│   ├── login.php                  # Autentikasi session Admin & Karyawan
│   ├── logout.php                 # Penghancuran session aman
│   └── register.php               # Registrasi karyawan + notifikasi WA karyawan & admin
├── config/
│   ├── database.php               # Koneksi PDO `db_karyawan`, session, & CSRF helper
│   ├── fonnte_config.example.php  # Template konfigurasi token Fonnte
│   └── fonnte_config.php          # Konfigurasi token Fonnte (diabaikan .gitignore)
├── includes/
│   ├── admin_footer.php
│   └── admin_header.php           # Layout sidebar navigasi admin
├── karyawan/
│   ├── edit.php                   # Edit karyawan + notifikasi WA
│   ├── hapus.php                  # Ambil data & kirim WA sebelum hapus data
│   ├── index.php                  # Daftar data karyawan
│   └── tambah.php                 # Tambah data karyawan + notifikasi WA
├── .gitignore                     # Mengecualikan config/fonnte_config.php & logs/
├── database.sql                   # Skema database `db_karyawan` + data awal
├── index.php                      # Halaman utama / portal login & registrasi
└── README.md                      # Dokumentasi instalasi & pengujian
```

## Panduan Instalasi dari Awal (XAMPP)
1. **Ekstrak Proyek**:
   Ekstrak folder `karyawan-wa` ke direktori `C:\xampp\htdocs\karyawan-wa`.
2. **Aktifkan Layanan XAMPP**:
   Buka **XAMPP Control Panel**, lalu jalankan **Apache** dan **MySQL**.
   *(Pastikan ekstensi `curl` aktif pada `C:\xampp\php\php.ini` — baris `extension=curl` tidak diawali tanda `;`)*.
3. **Import Database**:
   - Buka `http://localhost/phpmyadmin`.
   - Klik tab **Import**, pilih file `C:\xampp\htdocs\karyawan-wa\database.sql`, lalu klik **Import**.
   - Database `db_karyawan` beserta tabel `admins`, `karyawan`, dan `absensi` akan otomatis terbentuk lengkap dengan 6 data karyawan contoh.
4. **Jalankan Aplikasi**:
   Akses melalui browser: `http://localhost/karyawan-wa/`

## Panduan Konfigurasi Token Fonnte & Nomor Admin
1. Daftar/masuk ke dashboard [Fonnte](https://fonnte.com) dan hubungkan perangkat WhatsApp Anda hingga berstatus **Connected**.
2. Salin **Token** perangkat Anda dari menu Device di Fonnte.
3. Buka file `config/fonnte_config.php`, lalu ubah baris berikut:
   ```php
   define('FONNTE_TOKEN', 'ISI_TOKEN_ASLI_FONNTE_ANDA');
   define('ADMIN_WHATSAPP', '6281234567890'); // Ganti dengan nomor WA Admin (format 628xxx)
   ```
4. **Mode Pengujian Tanpa Token**:
   Jika `FONNTE_TOKEN` belum diisi (masih berisi placeholder), aplikasi **tetap berjalan normal** dalam **Mode Pengujian**: pesan tidak dikirim ke server WhatsApp sungguhan, status ditampilkan secara transparan di notifikasi layar, dan detail pesan dicatat ke `logs/wa_test.log`.
5. **Keamanan GitHub**:
   File `config/fonnte_config.php` dan folder `logs/` sudah terdaftar di `.gitignore` sehingga token rahasia tidak akan ikut terunggah saat melakukan `git push`.

## Akun Login untuk Pengujian
- **Login Administrator**:
  - Username: `admin`
  - Password: `password`
- **Login Karyawan (Data Contoh)**:
  - Email: `ahmad.fauzi@perusahaan.co.id` (atau NIK `EMP-2026001`)
  - Password: `password`
