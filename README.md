# Sistem Informasi Pengeluaran Obat — BKK Kelas I Banjarmasin

Aplikasi web lokal (offline-ready) berbasis **PHP Native + MySQL** untuk mencatat transaksi harian pengeluaran obat di **Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin**.

> **Fokus Sistem:** Pencatatan pengeluaran obat murni (multi-jenis identitas pasien, multi-obat per kunjungan, portal pemohon berbasis NIK, laporan & backup Excel) tanpa pengurangan/perhitungan sisa stok obat.

## 1. Struktur Folder Proyek

```text
bkk/
├── admin_backup.php           # Halaman backup seluruh database ke Excel (khusus Admin)
├── admin_backup_excel.php     # Generator workbook Excel (.xls) 4 sheet
├── admin_users.php            # Halaman manajemen akun pengguna (khusus Admin)
├── api_obat.php               # Endpoint JSON autocomplete nama obat dari riwayat
├── export_csv.php             # Export laporan pengeluaran ke CSV/Excel (UTF-8 BOM)
├── index.php                  # Dashboard ringkasan & grafik tren SVG offline (Admin/Petugas)
├── ktp_view.php               # Penampil & pengunduh lampiran identitas terautentikasi
├── laporan_cetak.php          # Laporan cetak resmi Kop Surat + rekap per nama obat
├── login.php                  # Portal login khusus Petugas & Admin
├── logout.php                 # Proses logout (mengarahkan ke portal masing-masing)
├── pengajuan_bukti.php        # Cetak kartu/kode bukti pengambilan obat
├── pengajuan_kelola.php       # Antrean pengajuan obat dari pemohon (Admin/Petugas)
├── pengajuan_proses.php       # Proses verifikasi, persetujuan & penyerahan obat
├── pengajuan_tambah.php       # Form permintaan obat ringkas (Portal Pemohon)
├── pengeluaran_bukti.php      # Cetak bukti penyerahan obat per transaksi/kunjungan
├── pengeluaran_edit.php       # Edit data pengeluaran & lampiran identitas
├── pengeluaran_hapus.php      # Hapus data pengeluaran & lampiran (POST + CSRF)
├── pengeluaran_riwayat.php    # Tabel riwayat, filter cepat, rekap per obat, modal detail
├── pengeluaran_tambah.php     # Form input pengeluaran obat (mendukung multi-obat)
├── profil.php                 # Profil & ubah password (Petugas/Admin)
├── register.php               # Redirect ke user_register.php
├── user_dashboard.php         # Dashboard khusus Pemohon / User (navbar atas tersendiri)
├── user_login.php             # Login khusus Pemohon menggunakan NIK KTP (16 digit)
├── user_profil.php            # Profil data pribadi & KTP pemohon
├── user_register.php          # Daftar akun pemohon (NIK, Nama, No. HP, Upload KTP)
├── user_riwayat.php           # Riwayat pengambilan obat pribadi (Portal Pemohon)
├── logo.png                   # Logo resmi Kemenkes
├── background.jpeg            # Wallpaper gedung kantor BKK Banjarmasin
├── assets/
│   ├── css/style.css          # Stylesheet lokal bertema Kemenkes RI (tanpa CDN)
│   └── js/app.js              # JavaScript murni lokal (preview, modal, multi-obat)
├── config/
│   ├── database.php           # Koneksi PDO MySQL + zona waktu Asia/Makassar
│   └── helpers.php            # Format tanggal Indonesia, CSRF, upload identitas, filter
├── database/
│   └── bkk_obat.sql           # Skema database MySQL (3 tabel) & data awal
├── includes/
│   ├── auth.php               # Manajemen sesi & otorisasi 3 role (admin/petugas/user)
│   ├── footer.php             # Modal Preview, Detail, Konfirmasi Hapus (Petugas/Admin)
│   ├── header.php             # Sidebar Petugas/Admin, Topbar, notifikasi flash
│   ├── user_footer.php        # Footer & modal khusus Portal Pemohon
│   └── user_header.php        # Header/Navbar terpisah khusus Portal Pemohon
└── uploads/
    └── ktp/                   # Penyimpanan lampiran identitas (.htaccess memblokir akses langsung)
```

## 2. Cara Menjalankan di Localhost (Laragon / XAMPP)

1. **Letakkan Folder Proyek**
   - Untuk **Laragon**: pastikan proyek berada di `C:\laragon\www\bkk`.
   - Untuk **XAMPP**: letakkan proyek di `C:\xampp\htdocs\bkk`.

2. **Jalankan Apache & MySQL**
   - Buka **Laragon** lalu klik **Start All** (atau di **XAMPP Control Panel**, klik **Start** pada *Apache* dan *MySQL*).

3. **Import Database SQL**
   - Jalankan `database/bkk_obat.sql` pada MySQL / HeidiSQL / phpMyAdmin.
   - *(Opsional)* Jika username/password MySQL Anda bukan `root` tanpa password, sesuaikan di `config/database.php`.

4. **Akses Aplikasi di Browser (2 Portal Terpisah)**
   - **Portal Pemohon / User (Login NIK):** `http://localhost/bkk/user_login.php`
   - **Portal Petugas & Admin:** `http://localhost/bkk/login.php`

## 3. Akun Login Default

| Portal | Role | Kredensial Login | Nama |
| :--- | :--- | :--- | :--- |
| Portal Petugas (`login.php`) | `admin` | Username `admin` / Sandi `admin123` | Administrator BKK Banjarmasin |
| Portal Petugas (`login.php`) | `petugas` | Username `petugas` / Sandi `petugas123` | Apt. Rina Kartika, S.Farm |
| Portal Pemohon (`user_login.php`) | `user` | NIK `6371011205920001` & Tgl Lahir `1992-05-12` | Budi Santoso |

Pemohon baru dapat mendaftar mandiri melalui `user_register.php` dengan mengisi **NIK (16 digit)**, **Nama Lengkap**, **Tempat & Tanggal Lahir**, **Alamat**, **No. HP**, serta **Foto/Scan KTP** (mendukung kamera HP + kompresi otomatis).

## 4. Panduan Deploy ke Hosting / Server Publik

1. **Salin Konfigurasi Produksi:** Salin `config/config.example.php` menjadi `config/config.local.php`, isi kredensial database hosting Anda, dan pastikan `'APP_ENV' => 'production'` (error SQL mentah disembunyikan dari browser).
2. **Aktifkan HTTPS (SSL):** Cookie sesi otomatis mengaktifkan flag `Secure` ketika diakses melalui `https://`.
3. **Ganti Kata Sandi Default:** Segera ubah kata sandi `admin` dan `petugas` melalui menu **Profil & Kata Sandi** setelah deploy.
4. **Pastikan Ekstensi PHP Aktif:** `pdo_mysql`, `zip` (untuk export `.xlsx` asli), dan `fileinfo`.
5. **Hak Akses Folder Upload:** Pastikan folder `uploads/ktp/` dapat ditulisi (*writable*) oleh web server (`.htaccess` sudah memblokir akses langsung URL ke folder tersebut).

## 4. Kustomisasi Foto Gedung & Logo Resmi

- **Foto Gedung Wallpaper Login:** Ganti file `background.jpeg` di root folder proyek.
- **Logo Resmi Instansi:** Ganti file `logo.png` di root folder proyek.
