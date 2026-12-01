<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid = $_SESSION['user']['id_pengguna'] ?? '';

$kosSaya   = array_values(array_filter($D['kos'], fn($k) => $k['id_pemilik'] === $uid));
$kosIds    = array_column($kosSaya, 'id_kos');
$kamarSaya = array_values(array_filter($D['kamar'], fn($km) => in_array($km['id_kos'], $kosIds, true)));

page_start('Kos & Kamar','pemilik','kos');
crud_list(['id_kos'=>'ID','nama_kos'=>'Nama kos','alamat'=>'Alamat','kota'=>'Kota'], $kosSaya, ['title'=>'Kos (hanya lihat)','edit'=>false,'delete'=>false]);
crud_list(['id_kamar'=>'ID','nomor_kamar'=>'No.','tipe'=>'Tipe','kapasitas'=>'Kapasitas','harga'=>'Harga','status'=>'Status'], $kamarSaya, ['title'=>'Kamar (hanya lihat)','edit'=>false,'delete'=>false]);
page_end();