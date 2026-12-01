<?php
require __DIR__ . "/../includes/bootstrap.php";
require __DIR__ . '/../includes/laporan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

$D_pemilik = $D;
$D_pemilik['kos']        = array_values(array_filter($D['kos'], fn($k) => $k['id_pemilik'] === $uid));
$kosIds                  = array_column($D_pemilik['kos'], 'id_kos');
$D_pemilik['kamar']      = array_values(array_filter($D['kamar'], fn($km) => in_array($km['id_kos'], $kosIds, true)));
$kamarIds                = array_column($D_pemilik['kamar'], 'id_kamar');
$D_pemilik['kontrak']    = array_values(array_filter($D['kontrak'], fn($ks) => in_array($ks['id_kamar'], $kamarIds, true)));
$kontrakIds              = array_column($D_pemilik['kontrak'], 'id_kontrak');
$D_pemilik['tagihan']    = array_values(array_filter($D['tagihan'], fn($t) => in_array($t['id_kontrak'], $kontrakIds, true)));
$tagihanIds              = array_column($D_pemilik['tagihan'], 'id_tagihan');
$D_pemilik['pembayaran'] = array_values(array_filter($D['pembayaran'], fn($p) => in_array($p['id_tagihan'], $tagihanIds, true)));

page_start('Laporan','pemilik','laporan'); ?>
<div class="row g-3"><?php foreach (laporan_set($D_pemilik) as $k=>[$t,$c,$r]): if(!in_array($k,['b','d','c','e'])) continue; ?><div class="col-xl-6"><section class="fz-card h-100"><div class="fz-bar"><h2><?= e($t) ?></h2><button type="button" class="btn btn-sm fz-ghost" onclick="window.print()" title="Cetak Laporan"><i class="bi bi-printer"></i></button></div><?php table_html($c,$r); ?></section></div><?php endforeach; ?></div>
<?php page_end();