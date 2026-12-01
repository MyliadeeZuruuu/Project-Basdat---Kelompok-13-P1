# FEZIA — Catatan Proyek (Tahap Frontend/UI)

Sistem Manajemen Kost FEZIA. Acuan: laporan Fase 1–4 dan SQL kelompok.
Status: **UI saja**. Belum ada database, autentikasi, atau penyimpanan data.

## Cara menjalankan
Syarat: PHP 7.4+ dan koneksi internet (Bootstrap, Bootstrap Icons, Google Fonts dimuat dari CDN).

    cd fezia
    php -S localhost:8000

Buka http://localhost:8000. Halaman login punya tautan "Pratinjau" ke tiap peran (bukan login sungguhan).

## Keputusan yang diikuti
Kontrak dibuat Admin; Penghuni hanya melihat kontraknya; Pemilik hanya Query dan Report; kos dan kamar dikelola Admin; satu Penghuni maksimal satu kontrak Aktif; tanpa registrasi mandiri; tanpa pengunjung; tanpa tabel baru.

## Struktur
    config/app.php        nama aplikasi, BASE_URL otomatis, definisi menu per peran
    config/database.php   kerangka PDO PostgreSQL (BELUM dipakai)
    includes/bootstrap.php, helpers.php (layout, tabel, modal CRUD, badge), dummy.php, laporan.php
    assets/css/fezia.css, assets/js/fezia.js
    auth/login.php
    admin/      dashboard, pengguna, kos, kamar, fasilitas (+detail fasilitas kamar, foto), kontrak, tagihan, pembayaran, refund, keluhan, laporan
    penghuni/   dashboard, kontrak, tagihan, pembayaran, keluhan
    pemilik/    dashboard, kos (+kamar), kontrak, laporan

## Halaman yang sudah dibuat
Semua yang tercantum di struktur di atas (31 file PHP). Modal tambah/ubah, konfirmasi hapus (`confirm()`), dan tombol aksi hanya menampilkan notifikasi "pratinjau"; tidak ada yang tersimpan.

## Belum dibuat
- Autentikasi, session, `require_role()`, logout.
- Koneksi PDO dan semua query; validasi server; CSRF.
- Upload bukti bayar dan foto kamar yang sebenarnya.
- Halaman detail tagihan per baris, profil pengguna (Fase 1: Penghuni hanya Query*), cetak/ekspor laporan.
- Modul admin untuk metode pembayaran (tabel `metodepembayaran` ada di database, tetapi tidak ada di daftar menu permintaan).
- Riwayat harga dan status kamar sebagai halaman tersendiri (saat ini hanya muncul di laporan g).

## Komponen desain
Palet: pine #12372f, mint #e4eee8, kertas #f5f6f3, aksen brass #b9852c. Font: Bricolage Grotesque (judul), Figtree (isi). Bootstrap 5.3 + Bootstrap Icons. Komponen: sidebar per peran (responsif, tombol menu di HP), topbar, kartu statistik, tabel dengan pencarian, badge status, modal form, toast, banner "data dummy".

## Data dummy
Semua di `includes/dummy.php` dan `includes/laporan.php`. Nama kolom mengikuti SQL Fase 3. Sumber data awal: contoh INSERT di Fase 3 (Dina, Eko, Pagi, Gita; kos Kos Melati; KM001–KM004) lalu dilengkapi angka karangan untuk tagihan, pembayaran, refund, dan keluhan. Dashboard menampilkan angka tetap, bukan hasil hitung.
Penghuni dipratinjau sebagai Dina (U001), dengan data difilter ke miliknya sendiri.

## Catatan integrasi PHP + PostgreSQL
1. Isi `config/database.php`, require dari `bootstrap.php`, ganti `$D` dengan query PDO prepared statement.
2. Jalankan tiga query pengecekan (constraint, trigger, nilai status/peran) sebelum menulis query berbasis status. Fase 3 memakai peran `Penghuni/Pemilik/Admin`, tagihan `Belum Bayar/Sebagian/Lunas`, pembayaran `Valid/Menunggu/Ditolak`; file SQL yang dikirim sebelumnya memakai nilai berbeda (huruf kecil, `Belum Lunas`, `Pending`). Badge di `helpers.php` mengikuti Fase 3.
3. Semua PK `VARCHAR(10)` tanpa auto-increment: ID dibuat aplikasi di dalam transaksi.
4. Jika trigger tidak ada di database, PHP harus menjaga: total tagihan = jumlah detail, status tagihan mengikuti pembayaran, riwayat harga/status tidak tumpang tindih, maksimal satu kontrak Aktif per penghuni, kapasitas kamar, keluhan hanya untuk kamar berkontrak Aktif.
5. Password: simpan dengan `password_hash`, cek dengan `password_verify`. Password contoh di SQL plaintext harus diganti.
6. Tiap halaman terproteksi memanggil `require_role('admin'|'penghuni'|'pemilik')`; Penghuni difilter `id_pengguna` session; Pemilik hanya baca.
7. Hal yang masih BELUM DIJELASKAN di laporan (jangan diasumsikan): password awal akun, ganti password, cakupan data Pemilik (semua kos atau miliknya), hubungan kontrak dengan status kamar, alur pembatalan kontrak, pengaruh refund ke status tagihan.

## Pembaruan: halaman awal publik + login per peran
- `index.php` kini halaman awal publik: ketersediaan kamar per kos (data dari tabel kos, kamar, fasilitas, fotokamar). "Siap dihuni" = kamar.status Kosong (sesuai query (a) Fase 1). Filter status dan kos.
- Tombol kanan atas: Penghuni, Pemilik, Admin -> `auth/login.php?role=...`. Login hanya diterima bila peran akun cocok dengan tombol yang dipilih.
- `auth/logout.php` ditambahkan (sebelumnya tombol Keluar mengarah ke file yang belum ada).
- `includes/bootstrap.php` menjaga akses per folder (admin/, pemilik/, penghuni/) sebelum kode halaman jalan, termasuk blok POST.
- PERUBAHAN DARI LAPORAN (perlu persetujuan kelompok): Fase 1 tidak punya aktor Pengunjung. Halaman publik ini hanya membaca data properti (tanpa data pribadi, tanpa aksi tulis).
- Login masih menerima password plaintext karena data contoh SQL plaintext. Hapus `hash_equals(...)` di auth/login.php setelah semua password di-hash.
- Belum diubah: admin/dashboard.php, admin/laporan.php, pemilik/* masih memakai data dummy (`$D`).
- `config/database.php` berisi password database: jangan diunggah ke repo publik. `test_koneksi.php` hapus sebelum dikumpulkan.

## Pembaruan: perbaikan layout, tema serene, detail kamar, sewa (Book)
- PERBAIKAN BUG: `includes/helpers.php` terpotong di dalam `page_start()` (topbar, `<main>`, dan fungsi `page_end()` hilang) sehingga semua halaman di dalam dashboard tampil kosong. Sudah dipulihkan.
- Tema baru bergaya "serene" (navigasi pil di atas, kartu kaca, panel gelap): `assets/css/fezia.css`, `includes/ui.php`; dashboard admin/pemilik/penghuni menghitung angka dari database.
- `kamar.php?id=KM001`: halaman detail kamar bergaya hotel (foto, fasilitas, harga, tombol Book).
- `auth/daftar.php` + `includes/sewa.php`: pengunjung dapat mendaftar sebagai Penghuni dan langsung menyewa kamar; penghuni yang sudah login menyewa lewat modal. Memakai tabel yang sudah ada (pengguna, penghuni, kontraksewa, kamar); SQL database tidak diubah.
- PERUBAHAN DARI LAPORAN (perlu persetujuan kelompok): Fase 1 menyatakan akun dibuat Admin dan kontrak dibuat Admin; kini Penghuni bisa mendaftar sendiri dan membuat kontrak Aktif lewat Book. Deposit diisi 0 (Admin dapat mengubah di Kontrak Sewa).
