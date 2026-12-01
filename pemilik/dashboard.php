<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid  = $_SESSION['user']['id_pengguna'] ?? '';
$nama = $_SESSION['user']['nama'] ?? 'Pemilik';

$kosSaya     = array_values(array_filter($D['kos'], fn($k) => $k['id_pemilik'] === $uid));
$kosIds      = array_column($kosSaya, 'id_kos');
$kamarSaya   = array_values(array_filter($D['kamar'], fn($km) => in_array($km['id_kos'], $kosIds, true)));
$kamarIds    = array_column($kamarSaya, 'id_kamar');
$terisi      = count(array_filter($kamarSaya, fn($km) => strtolower($km['status']) === 'terisi'));
$kosong      = count(array_filter($kamarSaya, fn($km) => strtolower($km['status']) === 'kosong'));
$totalKamar  = count($kamarSaya);
$okupansi    = $totalKamar > 0 ? (int)round(($terisi / $totalKamar) * 100) : 0;

$kontrakSaya = array_values(array_filter($D['kontrak'], fn($ks) => in_array($ks['id_kamar'], $kamarIds, true)));
$kontrakIds  = array_column($kontrakSaya, 'id_kontrak');
$tagihanSaya = array_values(array_filter($D['tagihan'], fn($t) => in_array($t['id_kontrak'], $kontrakIds, true)));
$tagihanIds  = array_column($tagihanSaya, 'id_tagihan');
$belumLunas  = array_values(array_filter($tagihanSaya, fn($t) => $t['status'] !== 'Lunas'));
$bayarValid  = array_filter($D['pembayaran'], fn($p) => in_array($p['id_tagihan'], $tagihanIds, true) && $p['status'] === 'Valid');
$pendapatan  = array_sum(array_column($bayarValid, 'jumlah_bayar'));
$batas = date('Y-m-d', strtotime('+30 days'));
$aktif = array_filter($kontrakSaya, fn($ks) => $ks['status'] === 'Aktif');
$segeraHabis = array_values(array_filter($aktif, fn($ks) => $ks['tgl_selesai'] <= $batas && $ks['tgl_selesai'] >= date('Y-m-d')));
$rusak = count(array_filter($D['detailfasilitas'], fn($f) => in_array($f['id_kamar'], $kamarIds, true) && $f['kondisi'] !== 'Baik'));
$juta = $pendapatan >= 1000000 ? number_format($pendapatan / 1000000, 1, ',', '.') : number_format($pendapatan / 1000, 0, ',', '.');
$jutaU = $pendapatan >= 1000000 ? 'juta Rp' : 'ribu Rp';

page_start('Dashboard Pemilik','pemilik','dashboard');
fz_dashboard([
  'title' => 'Dashboard',
  'sub' => "Selamat datang, $nama. Okupansi kos Anda saat ini $okupansi% ($terisi dari $totalKamar kamar).",
  'orb' => ['label' => 'Okupansi', 'pct' => $okupansi, 'icon' => 'bi-building'],
  'cards' => [
    ['icon' => 'bi-stars', 'title' => 'Ringkasan', 'sub' => 'Kondisi kos Anda', 'variant' => 'grad', 'href' => 'laporan.php',
     'value' => count($belumLunas) . ' tagihan belum lunas dan ' . count($segeraHabis) . ' kontrak berakhir dalam 30 hari.'],
    ['icon' => 'bi-building', 'title' => 'Kos Saya', 'sub' => $kosSaya[0]['nama_kos'] ?? '-', 'value' => count($kosSaya), 'unit' => 'kos', 'href' => 'kos.php', 'viz' => fz_wave()],
    ['icon' => 'bi-door-open', 'title' => 'Kamar Kosong', 'sub' => 'Siap dihuni', 'value' => $kosong, 'unit' => "/ $totalKamar", 'href' => 'kos.php', 'viz' => fz_dots($okupansi, 3, 8)],
    ['icon' => 'bi-exclamation-circle', 'title' => 'Tunggakan', 'sub' => 'Tagihan belum lunas', 'value' => count($belumLunas), 'unit' => 'tagihan', 'href' => 'laporan.php', 'viz' => fz_spark(array_column($belumLunas, 'total_tagihan'))],
    ['icon' => 'bi-cash-coin', 'title' => 'Pendapatan Valid', 'sub' => 'Dari pembayaran valid', 'value' => $juta, 'unit' => $jutaU, 'href' => 'laporan.php', 'viz' => fz_wave()],
    ['icon' => 'bi-people', 'title' => 'Penghuni Aktif', 'sub' => 'Kontrak berstatus Aktif', 'value' => count($aktif), 'unit' => 'orang', 'href' => 'kontrak.php', 'viz' => fz_rings(min(5, count($aktif)))],
  ],
  'panel' => [
    'title' => 'Kondisi Kos', 'sub' => 'Hanya kos milik Anda',
    'rows' => [['Total kamar', $totalKamar], ['Kamar terisi', $terisi], ['Kontrak total', count($kontrakSaya)]],
    'cards' => [
      ['bi-door-closed', 'Okupansi', "$terisi dari $totalKamar kamar", $okupansi, '%', $okupansi, 'a'],
      ['bi-tools', 'Fasilitas Rusak', 'Rusak ringan / berat', $rusak, 'item', $rusak ? min(100, $rusak * 20) : 0, 'b'],
      ['bi-calendar-event', 'Kontrak Berakhir', '≤ 30 hari', count($segeraHabis), 'kontrak', count($segeraHabis) ? min(100, count($segeraHabis) * 25) : 0, 'c'],
    ],
    'gauge' => [$okupansi, 'Tingkat hunian', $okupansi, '%'],
  ],
]); ?>
<div class="row g-3">
  <div class="col-lg-7"><section class="fz-card"><div class="fz-bar"><h2>Kamar</h2><a class="btn fz-ghost btn-sm" href="kos.php">Lihat semua</a></div><?php table_html(['nomor_kamar'=>'No.','tipe'=>'Tipe','harga'=>'Harga','status'=>'Status'], $kamarSaya); ?></section></div>
  <div class="col-lg-5"><section class="fz-card"><div class="fz-bar"><h2>Kontrak berakhir ≤ 30 hari</h2></div><?php table_html(['penghuni'=>'Penghuni','tgl_selesai'=>'Selesai'], $segeraHabis); ?></section></div>
</div>
<?php page_end();
