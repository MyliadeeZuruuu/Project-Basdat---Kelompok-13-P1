<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

$kontrakIds = array_column(array_filter($D['kontrak'], fn($k) => $k['id_penghuni'] === $uid), 'id_kontrak');
$mine       = array_values(array_filter($D['tagihan'], fn($r) => in_array($r['id_kontrak'], $kontrakIds, true)));
$mineIds    = array_column($mine, 'id_tagihan');
$detailMine = array_filter($D['detailtagihan'], fn($d) => in_array($d['id_tagihan'], $mineIds, true));

page_start('Tagihan','penghuni','tagihan'); ?>
<section class="fz-card"><div class="fz-bar"><h2>Tagihan saya</h2></div><?php table_html(['id_tagihan'=>'ID','periode_bulan'=>'Periode','jatuh_tempo'=>'Jatuh tempo','total_tagihan'=>'Total','status'=>'Status'], $mine, fn($r)=>$r['status']!=='Lunas' ? '<a class="btn btn-sm fz-ghost" href="pembayaran.php">Catat pembayaran</a>' : ''); ?></section>
<section class="fz-card"><div class="fz-bar"><h2>Rincian Komponen Tagihan</h2></div><?php table_html(['id_tagihan'=>'Tagihan','no_item'=>'No','komponen'=>'Komponen','jumlah'=>'Jumlah'], $detailMine); ?></section>
<?php page_end();