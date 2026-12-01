<?php
require __DIR__ . '/../includes/bootstrap.php';

$roles = ['admin' => 'Admin', 'pemilik' => 'Pemilik', 'penghuni' => 'Penghuni'];
$role  = strtolower($_GET['role'] ?? 'penghuni');
if (!isset($roles[$role])) $role = 'penghuni';
$label = $roles[$role];

// Sudah login: langsung ke dashboard sesuai peran akun.
if (!empty($_SESSION['user'])) {
    $nx = fz_next($_GET['next'] ?? '');
    header('Location: ' . url($nx ?: strtolower(trim($_SESSION['user']['peran'])) . '/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    try {
        $stmt = db()->prepare("SELECT id_pengguna, nama, email, no_hp, password, peran FROM pengguna WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Catatan: perbandingan teks biasa hanya karena data contoh SQL masih plaintext. Hapus saat password sudah di-hash.
        $ok = $user && (password_verify($password, $user['password']) || hash_equals((string)$user['password'], $password));
        if ($ok && strtolower(trim($user['peran'])) === $role) {
            unset($user['password']);
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            $nx = ($role === 'penghuni') ? fz_next($_GET['next'] ?? '') : '';
            header('Location: ' . url($nx ?: $role . '/dashboard.php'));
            exit;
        }
        $error = "Email atau password salah, atau akun ini bukan akun $label.";
    } catch (Throwable $t) {
        $error = 'Tidak dapat terhubung ke database. Pastikan PostgreSQL berjalan dan config/database.php benar.';
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk <?= e($label) ?> · FEZIA</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/fezia.css') ?>" rel="stylesheet"></head>
<body><div class="fz-login">
  <div class="fz-login-art">
    <a class="fz-brand" href="<?= url('index.php') ?>"><span class="fz-mark">F</span><span><b>FEZIA</b><small>Sistem Manajemen Kost</small></span></a>
    <div><h2>Kelola kost dalam satu tempat.</h2><p>Kamar, kontrak, tagihan, dan pembayaran tercatat rapi untuk admin, pemilik, dan penghuni.</p></div>
    <small class="text-white-50">Kelompok 13 · Basis Data · IPB University</small>
  </div>
  <div class="fz-login-form"><div class="box">
    <a href="<?= url('index.php') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke daftar kamar</a>
    <h1 class="h3 mt-3 mb-1">Masuk sebagai <?= e($label) ?></h1>
    <p class="text-muted mb-4">Gunakan email dan password akun yang dibuat Admin.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="">
      <label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      <label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
      <button class="btn fz-btn w-100 py-2" type="submit">Masuk</button>
    </form>
    <?php if ($role === 'penghuni'): ?><p class="small mt-3">Belum punya akun? <a href="<?= url('auth/daftar.php') ?>">Daftar sebagai penyewa</a></p>
    <?php else: ?><p class="small text-muted mt-3">Akun <?= e($label) ?> dibuat oleh Admin.</p><?php endif; ?>
    <p class="small mb-0">Bukan <?= e($label) ?>? <?php foreach ($roles as $k => $v) if ($k !== $role): ?><a href="?role=<?= $k ?><?= !empty($_GET['next']) && $k === 'penghuni' ? '&next=' . urlencode($_GET['next']) : '' ?>"><?= $v ?></a> &nbsp;<?php endif; ?></p>
  </div></div></div></body></html>
