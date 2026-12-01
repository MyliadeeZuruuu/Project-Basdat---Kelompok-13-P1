<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

$kosIds      = array_column(array_filter($D['kos'], fn($k) => $k['id_pemilik'] === $uid), 'id_kos');
$kamarIds    = array_column(array_filter($D['kamar'], fn($km) => in_array($km['id_kos'], $kosIds, true)), 'id_kamar');
$kontrakSaya = array_values(array_filter($D['kontrak'], fn($ks) => in_array($ks['id_kamar'], $kamarIds, true)));

page_start('Penghuni & Kontrak','pemilik','kontrak');
crud_list(['id_kontrak'=>'ID','penghuni'=>'Penghuni','id_kamar'=>'Kamar','tgl_mulai'=>'Mulai','tgl_selesai'=>'Selesai','harga_sewa'=>'Harga sewa','status'=>'Status'], $kontrakSaya, ['title'=>'Kontrak (hanya lihat)','edit'=>false,'delete'=>false]);
page_end();