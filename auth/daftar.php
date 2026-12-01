<?php
require __DIR__ . '/../includes/bootstrap.php';

// Pendaftaran penyewa (Penghuni). Dengan ?kamar=ID, sekaligus menyewa kamar tersebut.
if (!empty($_SESSION['user'])) {
    $to = !empty($_GET['kamar']) ? 'kamar.php?id=' . urlencode($_GET['kamar']) : strtolower(trim($_SESSION['user']['peran'])) . '/dashboard.php';
    header('Location: ' . url($to)); exit;
}

$pdo = db();
$idKamar = trim($_GET['kamar'] ?? $_POST['kamar'] ?? '');
$room = null;
if ($idKamar !== '') {
    $st = $pdo->prepare('SELECT k.id_kamar, k.nomor_kamar, k.tipe, k.harga, k.status, s.nama_kos FROM kamar k JOIN kos s ON s.id_kos = k.id_kos WHERE k.id_kamar = ?');
    $st->execute([$idKamar]); $room = $st->fetch() ?: null;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? '');
    $hp = trim($_POST['no_hp'] ?? ''); $pw = $_POST['password'] ?? '';
    try {
        if (!fz_csrf_ok()) throw new Exception('Sesi tidak valid, muat ulang halaman.');
        if ($nama === '' || $email === '' || $hp === '') throw new Exception('Nama, email, dan nomor HP wajib diisi.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Format email tidak valid.');
        if (strlen($pw) < 6) throw new Exception('Password minimal 6 karakter.');
        if ($idKamar !== '' && !$room) throw new Exception('Kamar tidak ditemukan.');

        $pdo->beginTransaction();
        $max = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_pengguna FROM 2) AS INTEGER)), 0) FROM pengguna")->fetchColumn();
        $uid = 'U' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
        $pdo->prepare('INSERT INTO pengguna (id_pengguna, nama, email, no_hp, password, peran) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $nama, $email, $hp, password_hash($pw, PASSWORD_DEFAULT), 'Penghuni']);
        $pdo->prepare('INSERT INTO penghuni (id_pengguna) VALUES (?) ON CONFLICT (id_pengguna) DO NOTHING')->execute([$uid]);
        if ($room) fz_sewa($pdo, $uid, $idKamar, trim($_POST['tgl_mulai'] ?? ''), (int)($_POST['durasi'] ?? 0));
        $pdo->commit();

        session_regenerate_id(true);
        $_SESSION['user'] = ['id_pengguna' => $uid, 'nama' => $nama, 'email' => $email, 'no_hp' => $hp, 'peran' => 'Penghuni'];
        header('Location: ' . url($room ? 'penghuni/kontrak.php' : 'penghuni/dashboard.php')); exit;
    } catch (PDOException $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $t->getCode() === '23505' ? 'Email atau nomor HP sudah terdaftar. Silakan masuk.' : 'Pendaftaran gagal: ' . $t->getMessage();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $t->getMessage();
    }
}
$next = $room ? 'kamar.php?id=' . urlencode($room['id_kamar']) : '';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Penyewa · FEZIA</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/fezia.css') ?>" rel="stylesheet"></head>
<body><div class="fz-login">
  <div class="fz-login-art">
    <a class="fz-brand" href="<?= url('index.php') ?>"><span class="fz-mark">F</span><span><b>FEZIA</b><small>Sistem Manajemen Kost</small></span></a>
    <div><h2>Daftar &amp; sewa kamar.</h2><p>Buat akun penyewa, pilih tanggal mulai dan lama sewa, kontrak langsung tercatat.</p></div>
    <small class="text-white-50">Kelompok 13 · Basis Data · IPB University</small>
  </div>
  <div class="fz-login-form"><div class="box">
    <a href="<?= url($room ? 'kamar.php?id=' . urlencode($room['id_kamar']) : 'index.php') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a>
    <h1 class="h3 mt-3 mb-1">Daftar sebagai Penyewa</h1>
    <?php if ($room): ?><p class="text-muted mb-3">Kamar <?= e($room['nomor_kamar']) ?> · <?= e($room['tipe']) ?> · <?= e($room['nama_kos']) ?> · <?= rupiah($room['harga']) ?>/bulan</p>
      <?php if (strtolower(trim($room['status'])) !== 'kosong'): ?><div class="alert alert-warning py-2 small">Kamar ini sedang tidak tersedia.</div><?php endif; ?>
    <?php else: ?><p class="text-muted mb-3">Buat akun Penghuni. Anda dapat memilih kamar setelah masuk.</p><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(fz_csrf()) ?>"><input type="hidden" name="kamar" value="<?= e($room['id_kamar'] ?? '') ?>">
      <label class="form-label">Nama lengkap</label><input class="form-control mb-2" name="nama" value="<?= e($_POST['nama'] ?? '') ?>" required>
      <div class="row g-2"><div class="col-sm-6"><label class="form-label">Email</label><input class="form-control mb-2" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
      <div class="col-sm-6"><label class="form-label">No. HP</label><input class="form-control mb-2" name="no_hp" value="<?= e($_POST['no_hp'] ?? '') ?>" required></div></div>
      <label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" minlength="6" required>
      <?php if ($room): ?>
      <div class="row g-2 mb-3"><div class="col-sm-6"><label class="form-label">Tanggal mulai</label><input class="form-control" type="date" name="tgl_mulai" value="<?= e($_POST['tgl_mulai'] ?? date('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>" required></div>
      <div class="col-sm-6"><label class="form-label">Lama sewa</label><select class="form-select" name="durasi"><?php foreach (SEWA_DURASI as $b => $l): ?><option value="<?= $b ?>" <?= (int)($_POST['durasi'] ?? 1) === $b ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
      <?php endif; ?>
      <button class="btn fz-btn w-100 py-2" type="submit"><?= $room ? 'Daftar &amp; Sewa Kamar' : 'Daftar' ?></button>
    </form>
    <p class="small mt-3 mb-0">Sudah punya akun? <a href="<?= url('auth/login.php?role=penghuni' . ($next ? '&next=' . urlencode($next) : '')) ?>">Masuk</a></p>
  </div></div></div></body></html>
