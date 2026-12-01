# FEZIA — Sistem Manajemen Kost

Aplikasi web berbasis PHP dan PostgreSQL untuk mengelola operasional kost secara terpusat (Admin, Penghuni, dan Pemilik). Sistem ini mencakup pengelolaan kos, kamar, fasilitas, kontrak sewa, tagihan bulanan, upload & verifikasi bukti bayar, refund, sampai laporan keluhan penghuni.

---

## Yang Perlu Disiapkan di Komputer
Sebelum mulai, pastikan di komputer sudah ada:
* **XAMPP** (PHP 7.4 atau 8.x)
* **PostgreSQL**
* **DBeaver** (atau pgAdmin, bebas yang biasa dipakai)
* **Koneksi internet** (wajib nyala karena tampilan Bootstrap dan ikonnya dimuat lewat CDN)

---

## Cara Menjalankan Proyek

### 1. Pindahkan Folder ke XAMPP
1. *Clone* atau download folder proyek ini.
2. Taruh folder **`fezia`** ke dalam folder `htdocs` XAMPP kamu (biasanya di `C:\xampp\htdocs\fezia`).

### 2. Nyalakan Ekstensi PostgreSQL di XAMPP
Biar PHP di XAMPP bisa baca database PostgreSQL, aktifkan dulu ekstensinya:
1. Buka **XAMPP Control Panel**.
2. Di sebelah tombol Apache, klik **Config** → pilih **`PHP (php.ini)`**.
3. Tekan `Ctrl + F`, lalu cari tulisan `pdo_pgsql`.
4. Hapus tanda titik koma (`;`) di depan dua baris ini:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
5. Save filenya (`Ctrl + S`), lalu klik **Start** (atau **Restart** kalau sudah nyala) pada modul **Apache** di XAMPP.

### 3. Buat Database & Masukkan Kode SQL-nya
1. Buka **DBeaver** dan koneksikan ke PostgreSQL lokal kamu.
2. Klik kanan di bagian *Databases* → pilih **Create New Database**, lalu beri nama **`fezia_db`**.
3. Klik kanan pada `fezia_db` → pilih **SQL Editor** → **New SQL Script**.
4. Salin (*copy-paste*) semua isi file SQL dari proyek ini ke editor tersebut, lalu jalankan semuanya (tekan `Alt + X` di DBeaver).
5. *Refresh* database `fezia_db` dan pastikan semua tabelnya (`pengguna`, `kos`, `kamar`, `kontraksewa`, `tagihan`, `pembayaran`, dll.) sudah masuk.

### 4. Sesuaikan Password Database di PHP
1. Buka file **`config/database.php`** pakai VS Code atau Notepad.
2. Ubah bagian `$password` (dan `$dbname` kalau beda) sesuai dengan password PostgreSQL di laptop kamu:
   ```php
   $host     = 'localhost';
   $port     = '5432';
   $dbname   = 'fezia_db';
   $user     = 'postgres';
   $password = 'password_postgres_kamu'; // Ganti bagian ini
   ```

### 5. Siapkan Folder Upload Bukti Bayar
1. Masuk ke dalam folder `fezia`.
2. Buat folder baru bernama **`uploads`**, lalu di dalamnya buat folder lagi bernama **`bukti`** (jadi jalurnya `fezia/uploads/bukti/`). Folder ini dipakai untuk menampung foto bukti transfer dari penghuni.

### 6. Buka di Browser
1. Pastikan **Apache** di XAMPP sudah hijau (*Running*) dan servis PostgreSQL aktif.
2. Buka browser dan ketik:
   ```text
   http://localhost/fezia
   ```
3. Kamu akan langsung diarahkan ke halaman login. Silakan masuk pakai email dan password yang ada di tabel `pengguna`.

---

## Gambaran Singkat Alur Sistem
* **Admin:** Menginput data pengguna, mengatur kos & kamar, membuat kontrak sewa baru (`Aktif`), bikin tagihan, mengecek bukti transfer dari penghuni (`Valid`/`Ditolak`), sampai mengurus keluhan.
* **Penghuni:** Mengecek detail kontrak aktifnya, melihat tagihan bulanan, mengunggah foto bukti pembayaran, dan melapor kalau ada fasilitas kamar yang rusak.
* **Pemilik:** Memantau daftar kos, kamar, kontrak penghuni, dan melihat laporan okupansi serta pendapatan kost.
