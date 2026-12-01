<?php
require __DIR__ . "/../includes/bootstrap.php";

if (session_status() === PHP_SESSION_NONE) session_start();
$pdo = db();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_tagihan   = trim($_POST['id_tagihan'] ?? '');
        $id_metode    = trim($_POST['id_metode'] ?? '');
        $jumlah_bayar = (float)($_POST['jumlah_bayar'] ?? 0);

        if ($id_tagihan === '' || $id_metode === '' || $jumlah_bayar <= 0) {
            throw new Exception('Lengkapi tagihan, metode, dan nominal pembayaran.');
        }

        // Upload bukti pembayaran
        $bukti_bayar = 'bukti-default.jpg';
        if (!empty($_FILES['bukti_bayar']['name'])) {
            $dir = __DIR__ . '/../uploads/bukti';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $ext  = pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION);
            $file = 'bukti-' . strtolower($id_tagihan) . '-' . time() . '.' . ($ext ?: 'jpg');
            move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $dir . '/' . $file);
            $bukti_bayar = 'uploads/bukti/' . $file;
        }

        $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_pembayaran FROM 2) AS INTEGER)), 0) FROM pembayaran")->fetchColumn();
        $newId  = 'P' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

        $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, id_tagihan, id_metode, waktu_bayar, jumlah_bayar, bukti_bayar, status) VALUES (?, ?, ?, NOW(), ?, ?, 'Menunggu')")
            ->execute([$newId, $id_tagihan, $id_metode, $jumlah_bayar, $bukti_bayar]);

        header('Location: pembayaran.php?ok=1');
        exit;
    } catch (Throwable $e) {
        $errMsg = $e->getMessage();
    }
}

// Ambil kontrak, tagihan, dan riwayat pembayaran milik penghuni yang login
$kontrakIds = array_column(array_filter($D['kontrak'], fn($k) => $k['id_penghuni'] === $uid), 'id_kontrak');
$tagihanSaya = array_filter($D['tagihan'], fn($t) => in_array($t['id_kontrak'], $kontrakIds, true));
$tagihanBelumLunas = array_filter($tagihanSaya, fn($t) => $t['status'] !== 'Lunas');
$tagihanIds = array_column($tagihanSaya, 'id_tagihan');
$riwayatSaya = array_filter($D['pembayaran'], fn($p) => in_array($p['id_tagihan'], $tagihanIds, true));

$metodeList = $pdo->query("SELECT id_metode, nama_metode, provider FROM metodepembayaran ORDER BY id_metode")->fetchAll();

page_start('Pembayaran','penghuni','pembayaran');
if (!empty($_GET['ok'])) echo '<div class="alert alert-success">Pembayaran berhasil dikirim dan menunggu verifikasi Admin.</div>';
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
?>
<section class="fz-card"><div class="fz-bar"><h2>Catat pembayaran &amp; unggah bukti</h2></div>
<p class="text-muted small">Pembayaran dilakukan di luar sistem (transfer/e-wallet), lalu dicatat di sini beserta bukti. Admin akan memverifikasi.</p>
<form method="post" enctype="multipart/form-data">
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Tagihan</label>
    <select class="form-select" name="id_tagihan" required>
      <?php if (!$tagihanBelumLunas): ?><option value="">Tidak ada tagihan aktif</option><?php endif; ?>
      <?php foreach ($tagihanBelumLunas as $t): ?>
        <option value="<?= e($t['id_tagihan']) ?>"><?= e($t['id_tagihan'] . ' · ' . $t['periode_bulan'] . ' (' . rupiah($t['total_tagihan']) . ')') ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Metode</label>
    <select class="form-select" name="id_metode" required>
      <?php foreach ($metodeList as $m): ?>
        <option value="<?= e($m['id_metode']) ?>"><?= e($m['nama_metode'] . ($m['provider'] ? ' (' . $m['provider'] . ')' : '')) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4"><label class="form-label">Jumlah dibayar</label><input class="form-control" type="number" name="jumlah_bayar" placeholder="800000" required></div>
  <div class="col-md-8"><label class="form-label">Bukti pembayaran</label><input class="form-control" type="file" name="bukti_bayar" accept="image/*,.pdf" required></div>
  <div class="col-md-4 d-flex align-items-end"><button type="submit" class="btn fz-btn w-100">Kirim pembayaran</button></div>
</div>
</form></section>
<section class="fz-card"><div class="fz-bar"><h2>Riwayat pembayaran</h2></div><?php table_html(['id_pembayaran'=>'ID','id_tagihan'=>'Tagihan','waktu_bayar'=>'Waktu','jumlah_bayar'=>'Jumlah','metode'=>'Metode','status'=>'Status'], $riwayatSaya); ?></section>
<?php page_end();