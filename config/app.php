<?php
// Konfigurasi aplikasi (UI saja). Belum ada autentikasi/koneksi database.
const APP_NAME = 'FEZIA';
const APP_TAGLINE = 'Sistem Manajemen Kost';
// BASE_URL terdeteksi otomatis dari lokasi folder project terhadap document root.
$root = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$proj = str_replace('\\', '/', dirname(__DIR__));
define('BASE_URL', $root && strpos($proj, $root) === 0 ? substr($proj, strlen($root)) : '');

// Menu per peran, diturunkan dari hak akses Fase 1 (Maintain/Query/Report).
const MENUS = [
  'admin' => [
    'dashboard' => ['Dashboard', 'bi-grid-1x2'], 'pengguna' => ['Pengguna', 'bi-people'],
    'kos' => ['Kos', 'bi-building'], 'kamar' => ['Kamar', 'bi-door-closed'],
    'fasilitas' => ['Fasilitas & Foto', 'bi-images'], 'kontrak' => ['Kontrak Sewa', 'bi-file-earmark-text'],
    'tagihan' => ['Tagihan', 'bi-receipt'], 'pembayaran' => ['Verifikasi Pembayaran', 'bi-patch-check'],
    'refund' => ['Refund', 'bi-arrow-counterclockwise'], 'keluhan' => ['Keluhan', 'bi-chat-left-text'],
    'laporan' => ['Laporan', 'bi-bar-chart'],
  ],
  'penghuni' => [
    'dashboard' => ['Dashboard', 'bi-grid-1x2'], 'kontrak' => ['Kontrak Saya', 'bi-file-earmark-text'],
    'tagihan' => ['Tagihan', 'bi-receipt'], 'pembayaran' => ['Pembayaran', 'bi-wallet2'],
    'keluhan' => ['Keluhan', 'bi-chat-left-text'],
  ],
  'pemilik' => [
    'dashboard' => ['Dashboard', 'bi-grid-1x2'], 'kos' => ['Kos & Kamar', 'bi-building'],
    'kontrak' => ['Penghuni & Kontrak', 'bi-people'], 'laporan' => ['Laporan', 'bi-bar-chart'],
  ],
];
const ROLE_LABEL = ['admin' => 'Admin', 'penghuni' => 'Penghuni', 'pemilik' => 'Pemilik'];
