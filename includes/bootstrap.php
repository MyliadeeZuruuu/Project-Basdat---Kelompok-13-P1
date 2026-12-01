<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/sewa.php';
require_once __DIR__ . '/dummy.php';

// Penjaga akses: semua file di folder admin/, pemilik/, penghuni/ hanya untuk peran yang sama.
// Dijalankan di sini (bukan hanya di page_start) supaya blok POST yang berjalan lebih dulu ikut terlindungi.
$__folder = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
if (in_array($__folder, ['admin', 'pemilik', 'penghuni'], true)) {
    $__u = $_SESSION['user'] ?? null;
    if (!$__u || strtolower(trim($__u['peran'] ?? '')) !== $__folder) {
        header('Location: ' . url('auth/login.php?role=' . $__folder));
        exit;
    }
}
