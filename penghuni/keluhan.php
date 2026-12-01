<?php
require __DIR__ . "/../includes/bootstrap.php";

if (session_status() === PHP_SESSION_NONE) session_start();
$pdo = db();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_kamar = trim($_POST['id_kamar'] ?? '');
        $masalah  = trim($_POST['deskripsi_masalah'] ?? '');

        if ($id_kamar === '' or $masalah === '') {
            throw new Exception('Pilih kamar dan isi deskripsi masalah.');
        }

        $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_keluhan FROM 3) AS INTEGER)), 0) FROM keluhan")->fetchColumn();
        $newId  = 'KL' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

        $pdo->prepare("INSERT INTO keluhan (id_keluhan, tanggal_lapor, id_penghuni, id_kamar, deskripsi_masalah, status) VALUES (?, CURRENT_DATE, ?, ?, ?, 'Baru')")
            ->execute([$newId, $uid, $id_kamar, $masalah]);

        header('Location: keluhan.php?ok=1');
        exit;
    } catch (Throwable $e) {
        $errMsg = $e->getMessage();
    }
}

$kontrakSaya = array_filter($D['kontrak'], fn($k) => $k['id_penghuni'] === $uid && $k['status'] === 'Aktif');
$kamarIds    = array_unique(array_column($kontrakSaya, 'id_kamar'));
$kamarSaya   = array_filter($D['kamar'], fn($km) => in_array($km['id_kamar'], $kamarIds, true));
$keluhanSaya = array_filter($D['keluhan'], fn($r) => $r['id_penghuni'] === $uid);

page_start('Keluhan','penghuni','keluhan');
if (!empty($_GET['ok'])) echo '<div class="alert alert-success">Keluhan berhasil dikirim.</div>';
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
?>
<section class="fz-card"><div class="fz-bar"><h2>Buat keluhan</h2></div>
<form method="post">
<div class="row g-3">
  <div class="col-md-3"><label class="form-label">Kamar</label>
    <select class="form-select" name="id_kamar" required>
      <?php foreach ($kamarSaya as $km): ?>
        <option value="<?= e($km['id_kamar']) ?>"><?= e($km['id_kamar'] . ' · ' . $km['nomor_kamar']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-7"><label class="form-label">Deskripsi masalah</label><input class="form-control" name="deskripsi_masalah" placeholder="Jelaskan masalahnya" required></div>
  <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn fz-btn w-100">Kirim</button></div>
</div>
</form></section>
<section class="fz-card"><div class="fz-bar"><h2>Keluhan saya</h2></div><?php table_html(['id_keluhan'=>'ID','tanggal_lapor'=>'Tanggal','id_kamar'=>'Kamar','deskripsi_masalah'=>'Masalah','status'=>'Status'], $keluhanSaya); ?></section>
<?php page_end();