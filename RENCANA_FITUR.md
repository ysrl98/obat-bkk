# Catatan Status & Rencana Pengembangan Fitur
**Proyek:** Sistem Informasi Pengeluaran Obat Berbasis Web — Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin  
**Batasan Sistem:** Fokus murni pada pencatatan **pengeluaran obat** (tanpa manajemen/perhitungan sisa stok obat) dan berjalan **100% lokal (offline-ready)**.

---

## 1. Gambaran Singkat BKK & Sistem Manual Sebelumnya
- **Peran BKK Kelas I Banjarmasin:** Unit Pelaksana Teknis (UPT) vertikal Kementerian Kesehatan RI (sebelumnya KKP) yang bertugas menjaga pintu masuk negara (pelabuhan laut, bandara, dan wilayah kerja) dari risiko penyakit berpotensi wabah, sekaligus menyelenggarakan layanan vaksinasi internasional, pengawasan sanitasi/vektor, dan pelayanan kesehatan terbatas (P3K/klinik).
- **Pemohon/Pasien di BKK:** Beragam sesuai lingkungan pintu masuk — meliputi penumpang domestik/internasional, Anak Buah Kapal (ABK)/pelaut, jemaah umrah/haji, pegawai pelabuhan/bandara, maupun masyarakat umum/anak-anak.
- **Sistem Manual Sebelumnya:**
  1. Pencatatan tulis tangan pada **Buku Register / Buku Log Pengeluaran Obat**.
  2. Pengarsipan terpisah berupa **fotokopi atau foto identitas pasien** di map/ponsel petugas.
  3. Rekap ulang secara manual ke **Microsoft Excel/Word** setiap akhir bulan untuk keperluan pelaporan.
  - *Kendala utama:* arsip identitas terpisah dari catatan, pencarian riwayat lambat, pekerjaan ganda saat rekap bulanan, dan penulisan tidak seragam.

---

## 2. Fitur yang Sudah Tersedia Saat Ini
- [x] Halaman Login dengan wallpaper full-screen gedung kantor (`background.jpeg`), card *glassmorphism* bertema Kemenkes RI, dan `logo.png`.
- [x] Pendaftaran akun petugas mandiri (`register.php`).
- [x] Dashboard ringkasan (transaksi hari ini, bulan ini, akumulasi jumlah obat keluar bulan ini, total seluruh catatan, 5 transaksi terbaru, dan Top 5 obat bulan berjalan).
- [x] Formulir input pengeluaran obat (8 field PRD: tanggal + format Indonesia, nama peminta, keluhan, nama obat dengan autocomplete, jumlah, satuan, nama pemberi otomatis, dan upload lampiran identitas dengan live preview gambar/PDF sebelum & sesudah disimpan).
- [x] Tabel riwayat dengan pencarian kata kunci, filter rentang tanggal, pagination, modal detail, modal preview lampiran, edit data, dan hapus data.
- [x] Export laporan ke Excel/CSV (UTF-8 BOM) dan cetak laporan resmi dengan Kop Surat (siap Print / Save as PDF).

---

## 3. Fitur yang Belum Ada (Rencana Pengembangan)

### A. Pencatatan Transaksi & Identitas
- [x] **Pilihan Jenis Identitas Selain KTP**  
  Mendukung beragam identitas pemohon di lingkungan pelabuhan/bandara: **KTP, Paspor, Buku Pelaut (Seaman Book), SIM, Kartu Pegawai / ID Card, KIA / Kartu Pelajar, Kartu Keluarga (KK), dan Lainnya**, beserta kolom opsional **Nomor Identitas**.
- [x] **Input Beberapa Obat dalam 1 Kunjungan Pasien**  
  Memungkinkan petugas menambahkan lebih dari satu jenis obat dalam satu transaksi/kunjungan pasien tanpa perlu menginput ulang nama pasien dan mengunggah ulang identitas.
- [x] **Cetak Bukti Penyerahan Obat per Transaksi**  
  Tombol cetak tanda terima/struk penyerahan obat untuk masing-masing transaksi beserta kolom tanda tangan penerima dan petugas pemberi obat.
- [x] **Kategori Pemohon & Lokasi Pelayanan (Wilker)** *(opsional)*  
  Pencatatan asal lokasi pelayanan (misal: *Kantor Induk, Pelabuhan Trisakti, Bandara Syamsudin Noor*) dan kategori pemohon (*Penumpang, ABK/Pelaut, Pegawai, Umum*).

### B. Manajemen Akun & Hak Akses
- [x] **Pembedaan Hak Akses Admin vs Petugas & Halaman Kelola User**  
  Halaman khusus `admin` untuk melihat daftar akun terdaftar, mengubah role (`admin`/`petugas`/`user`), mereset kata sandi, atau menonaktifkan/menghapus akun pengguna.
- [x] **Halaman Profil & Ubah Password**  
  Menu bagi user yang sedang login untuk memperbarui nama lengkap, identitas pribadi, dan mengganti kata sandinya sendiri.

### C. Laporan, Visualisasi & Keamanan Data Lokal
- [x] **Filter Cepat Periode & Rekapitulasi per Nama Obat**  
  Tombol filter cepat (*Hari Ini, 7 Hari Terakhir, Bulan Ini, Bulan Lalu*) serta ringkasan rekap total kuantitas pengeluaran per nama obat pada halaman laporan cetak/riwayat.
- [x] **Grafik Tren Pengeluaran Obat (Offline)**  
  Visualisasi grafik transaksi harian/bulanan di dashboard menggunakan SVG lokal tanpa koneksi internet.
- [x] **Tombol Export / Backup Database ke Excel (`.xlsx` / `.xls`)**  
  Fitur unduh cadangan seluruh data database langsung ke format file Excel oleh Admin agar mudah dibuka, diarsipkan, dan diamankan di komputer lokal (Laragon/XAMPP).

### D. Fitur Peran User / Pemohon (Konsep 3 Role: Admin, Petugas, User)
- [x] **Pendaftaran Mandiri & Profil Identitas Pribadi**  
  User mendaftar mandiri (`register.php` otomatis menjadi role `user`), melengkapi nama lengkap, jenis identitas (*KTP, Paspor, Buku Pelaut, SIM, Kartu Pegawai, KIA, dll.*), serta mengunggah foto identitas agar tersimpan di profil (tidak perlu unggah ulang setiap mengajukan permintaan obat).
- [x] **Pengajuan Permintaan Obat Mandiri**  
  Formulir sederhana bagi user untuk menuliskan keluhan medis (serta catatan/permintaan obat opsional) yang masuk ke antrean petugas dengan status `Menunggu`.
- [x] **Pelacakan Status Pengajuan (`Status Permintaan Saya`)**  
  User dapat memantau perkembangan pengajuan: `Menunggu` -> `Disetujui / Siap Diambil` -> `Selesai (Sudah Diserahkan)` atau `Ditolak` (disertai catatan/alasan dari petugas).
- [x] **Riwayat Pengambilan Obat Pribadi (Privasi Terjaga)**  
  User hanya dapat melihat riwayat pengambilan obat miliknya sendiri (tanggal, keluhan, obat yang diterima, jumlah/satuan, dan nama petugas pemberi) tanpa mengakses data pasien lain.
- [x] **Bukti / Kode Pengambilan Obat**  
  Nomor atau kartu bukti pengajuan setelah disetujui untuk ditunjukkan kepada petugas saat mengambil obat di loket/poliklinik BKK.
- [x] **Verifikasi & Pemrosesan Pengajuan oleh Petugas / Admin**  
  Halaman antrean pengajuan bagi Petugas/Admin untuk meninjau keluhan user, menentukan nama obat, jumlah, dan satuan, lalu menyetujui/menyerahkan obat sehingga otomatis tercatat ke data pengeluaran obat.

### Ringkasan Pembagian Hak Akses (3 Role)

| Fitur / Menu | Admin | Petugas | User (Pemohon) |
| :--- | :---: | :---: | :---: |
| Daftar Mandiri | - | - | Ya |
| Ajukan Permintaan Obat & Lihat Status | - | - | Ya (milik sendiri) |
| Riwayat Pengambilan Obat | Semua data | Semua data | Milik sendiri saja |
| Verifikasi & Proses Pengajuan User | Ya | Ya | Tidak |
| Input Pengeluaran Obat Langsung (Walk-in) | Ya | Ya | Tidak |
| Edit / Hapus Data Pengeluaran | Ya | Ya (atau dibatasi) | Tidak |
| Export Excel & Cetak Laporan Instansi | Ya | Ya | Tidak |
| Kelola Akun (Admin/Petugas/User) & Backup Excel | Ya | Tidak | Tidak |

> *Catatan tambahan (opsional):* Jika diperlukan peran **Pimpinan / Kepala Balai**, dapat ditambahkan akses khusus *Read-Only* untuk melihat Dashboard Statistik, Grafik Tren, Riwayat, dan Cetak/Export Laporan tanpa tombol tambah/edit/hapus.

---

## 4. Urutan Pengerjaan (Roadmap Bertahap)

Urutan berikut disusun agar perubahan database, hak akses, alur pasien/user, hingga laporan saling mendukung tanpa perlu bongkar-pasang ulang kode:

### Tahap 1 — Pembaruan Struktur Data Identitas & Kategori Pelayanan (Fondasi)
1. **Multi-Jenis Identitas Pasien (Selain KTP)**  
   Perbarui tabel `pengeluaran_obat`, form tambah/edit, modal detail, viewer lampiran, export CSV/Excel, dan laporan cetak agar mendukung pilihan jenis identitas (**KTP, Paspor, Buku Pelaut, SIM, Kartu Pegawai / ID Card, KIA / Kartu Pelajar, KK, Lainnya**) beserta kolom opsional **Nomor Identitas**.
2. **Kategori Pemohon & Lokasi Pelayanan (Wilker)** *(opsional)*  
   Tambahkan pilihan kategori pemohon (*Penumpang, ABK/Pelaut, Pegawai, Umum*) dan lokasi pelayanan (*Kantor Induk, Pelabuhan Trisakti, Bandara Syamsudin Noor*) ke form dan filter laporan.

### Tahap 2 — Sistem 3 Role, Profil & Manajemen Akun
3. **Skema 3 Role (`admin`, `petugas`, `user`) & Pembatasan Hak Akses**  
   Perbarui enum `role` pada tabel `users`, helper otorisasi di `includes/auth.php`, serta penyesuaian menu sidebar berdasarkan role yang login.
4. **Pembaruan Pendaftaran Mandiri (`register.php`) & Profil User**  
   Arahkan pendaftaran mandiri ke role `user` (pemohon) beserta halaman **Profil & Ubah Password** (menyimpan jenis identitas, nomor identitas, dan file identitas pribadi agar tidak perlu unggah ulang saat mengajukan obat).
5. **Halaman Kelola Akun (Khusus Admin)**  
   Buat halaman manajemen akun bagi `admin` untuk melihat daftar user, menambah petugas/admin baru, mengubah role, atau mereset kata sandi.

### Tahap 3 — Alur Pengajuan Obat Mandiri oleh User & Verifikasi Petugas
6. **Form Pengajuan Permintaan Obat Mandiri (Role `user`)**  
   Buat halaman pengajuan permintaan obat bagi `user` (input keluhan & catatan obat opsional, otomatis memakai identitas dari profil) yang masuk dengan status `Menunggu`.
7. **Pelacakan Status, Riwayat Pribadi & Bukti Pengambilan (Role `user`)**  
   Tampilkan halaman status permintaan & riwayat pengambilan pribadi milik `user` sendiri, dilengkapi kode/kartu bukti pengambilan saat status `Disetujui / Siap Diambil`.
8. **Antrean & Verifikasi Pengajuan (Role `petugas` & `admin`)**  
   Buat halaman antrean pengajuan bagi Petugas/Admin untuk meninjau keluhan, mengisi obat/jumlah/satuan, menyetujui atau menolak pengajuan, dan otomatis mencatatnya ke tabel `pengeluaran_obat` saat obat diserahkan (`Selesai`).

### Tahap 4 — Kemudahan Input Harian & Bukti Penyerahan
9. **Input Beberapa Obat dalam 1 Kunjungan Pasien**  
   Tambahkan fitur baris obat dinamis (`+ Tambah Obat`) pada form input agar 1 pasien yang menerima lebih dari satu jenis obat cukup diinput sekali tanpa unggah identitas berulang.
10. **Cetak Bukti Penyerahan Obat per Transaksi**  
    Tambahkan tombol cetak tanda terima/struk per transaksi pada tabel riwayat dan detail transaksi lengkap dengan kolom tanda tangan penerima & petugas pemberi obat.

### Tahap 5 — Laporan Lanjutan, Grafik Offline & Backup Excel
11. **Filter Cepat Periode & Rekapitulasi per Nama Obat**  
    Tambahkan tombol filter cepat (*Hari Ini, Bulan Ini, Bulan Lalu*) serta ringkasan total pengeluaran per jenis obat pada laporan cetak/export.
12. **Grafik Tren Pengeluaran Obat (Offline)**  
    Tambahkan grafik tren pengeluaran harian/bulanan di dashboard menggunakan SVG/Canvas lokal tanpa CDN eksternal.
13. **Tombol Export / Backup Database ke Excel (`.xlsx` / `.xls`)**  
    Sediakan tombol khusus `admin` untuk mengunduh cadangan seluruh data tabel aplikasi langsung dalam format file Excel.
