<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

$kontrakSaya = array_values(array_filter($D['kontrak'], fn($k) => $k['id_penghuni'] === $uid));
$aktif       = $kontrakSaya[0] ?? null;
$kamar       = $aktif ? (array_values(array_filter($D['kamar'], fn($km) => $km['id_kamar'] === $aktif['id_kamar']))[0] ?? null) : null;
$kos         = $kamar ? (array_values(array_filter($D['kos'], fn($ks) => $ks['id_kos'] === $kamar['id_kos']))[0] ?? null) : null;
$fasilitasKm = $aktif ? array_filter($D['detailfasilitas'], fn($r) => $r['id_kamar'] === $aktif['id_kamar']) : [];

page_start('Kontrak Saya','penghuni','kontrak'); ?>
<?php if ($aktif): ?>
<section class="fz-card"><div class="fz-bar"><h2>Kontrak <?= e($aktif['id_kontrak']) ?></h2><?= badge($aktif['status']) ?></div>
<div class="fz-kv">
  <div><span>Kos</span><b><?= e($kos['nama_kos'] ?? '-') ?></b></div>
  <div><span>Alamat</span><b><?= e(($kos['alamat'] ?? '-') . ', ' . ($kos['kota'] ?? '')) ?></b></div>
  <div><span>Kamar</span><b><?= e(($kamar['nomor_kamar'] ?? '-') . ' · ' . ($kamar['tipe'] ?? '') . ' · ' . ($kamar['luas_m2'] ?? '0') . ' m²') ?></b></div>
  <div><span>Mulai</span><b><?= e($aktif['tgl_mulai']) ?></b></div>
  <div><span>Selesai</span><b><?= e($aktif['tgl_selesai']) ?></b></div>
  <div><span>Harga sewa</span><b><?= rupiah($aktif['harga_sewa']) ?></b></div>
  <div><span>Deposit</span><b><?= rupiah($aktif['deposit']) ?></b></div>
</div></section>
<section class="fz-card"><div class="fz-bar"><h2>Fasilitas kamar</h2></div><?php table_html(['id_fasilitas'=>'Fasilitas','jumlah'=>'Jumlah','kondisi'=>'Kondisi'], $fasilitasKm); ?></section>
<?php else: ?><section class="fz-card"><p class="text-muted mb-0">Belum ada data kontrak untuk akun ini.</p></section><?php endif; ?>
<p class="text-muted small">Penghuni hanya dapat melihat kontrak miliknya. Perubahan kontrak dilakukan Admin.</p>
<?php page_end();