<?php
require __DIR__ . "/../includes/bootstrap.php";
$nama = $_SESSION['user']['nama'] ?? 'Admin';

// Semua angka dihitung dari data database ($D), bukan angka tetap.
$totalKamar = count($D['kamar']);
$kosong  = count(array_filter($D['kamar'], fn($k) => strtolower($k['status']) === 'kosong'));
$terisi  = count(array_filter($D['kamar'], fn($k) => strtolower($k['status']) === 'terisi'));
$okupansi = $totalKamar ? (int)round($terisi / $totalKamar * 100) : 0;
$belumLunas = array_values(array_filter($D['tagihan'], fn($t) => $t['status'] !== 'Lunas'));
$menunggu = array_values(array_filter($D['pembayaran'], fn($p) => $p['status'] === 'Menunggu'));
$validSum = array_sum(array_column(array_filter($D['pembayaran'], fn($p) => $p['status'] === 'Valid'), 'jumlah_bayar'));
$keluhanAktif = array_values(array_filter($D['keluhan'], fn($k) => $k['status'] !== 'Selesai'));
$kontrakAktif = array_filter($D['kontrak'], fn($k) => $k['status'] === 'Aktif');
$batas = date('Y-m-d', strtotime('+30 days'));
$segera = array_filter($kontrakAktif, fn($k) => $k['tgl_selesai'] <= $batas && $k['tgl_selesai'] >= date('Y-m-d'));
$rusak = count(array_filter($D['detailfasilitas'], fn($f) => $f['kondisi'] !== 'Baik'));
$totalBayar = count($D['pembayaran']);
$pctVerif = $totalBayar ? (int)round((($totalBayar - count($menunggu)) / $totalBayar) * 100) : 100;
$juta = $validSum >= 1000000 ? number_format($validSum / 1000000, 1, ',', '.') : number_format($validSum / 1000, 0, ',', '.');
$jutaU = $validSum >= 1000000 ? 'juta Rp' : 'ribu Rp';

page_start('Dashboard Admin', 'admin', 'dashboard');
fz_dashboard([
  'title' => 'Dashboard',
  'sub' => "Selamat datang, $nama. " . count($menunggu) . ' pembayaran menunggu verifikasi dan ' . count($keluhanAktif) . ' keluhan aktif.',
  'orb' => ['label' => 'Okupansi', 'pct' => $okupansi, 'icon' => 'bi-building'],
  'cards' => [
    ['icon' => 'bi-stars', 'title' => 'Ringkasan', 'sub' => 'Perlu ditindaklanjuti', 'variant' => 'grad', 'href' => 'pembayaran.php',
     'value' => count($belumLunas) . ' tagihan belum lunas dan ' . count($menunggu) . ' pembayaran menunggu verifikasi.'],
    ['icon' => 'bi-door-open', 'title' => 'Kamar Kosong', 'sub' => 'Siap dihuni', 'value' => $kosong, 'unit' => "/ $totalKamar", 'href' => 'kamar.php', 'viz' => fz_wave()],
    ['icon' => 'bi-people', 'title' => 'Kamar Terisi', 'sub' => 'Sedang dihuni', 'value' => $terisi, 'unit' => 'kamar', 'href' => 'kontrak.php', 'viz' => fz_dots($okupansi, 3, 8)],
    ['icon' => 'bi-receipt', 'title' => 'Tagihan Belum Lunas', 'sub' => 'Belum bayar / sebagian', 'value' => count($belumLunas), 'unit' => 'tagihan', 'href' => 'tagihan.php', 'viz' => fz_spark(array_column($belumLunas, 'total_tagihan'))],
    ['icon' => 'bi-cash-coin', 'title' => 'Pendapatan Valid', 'sub' => 'Pembayaran berstatus Valid', 'value' => $juta, 'unit' => $jutaU, 'href' => 'laporan.php', 'viz' => fz_wave()],
    ['icon' => 'bi-chat-left-text', 'title' => 'Keluhan Aktif', 'sub' => 'Baru atau diproses', 'value' => count($keluhanAktif), 'unit' => 'keluhan', 'href' => 'keluhan.php', 'viz' => fz_rings(min(5, count($keluhanAktif)))],
  ],
  'panel' => [
    'title' => 'Operasional', 'sub' => 'Ringkasan data seluruh kos',
    'rows' => [['Pengguna', count($D['pengguna'])], ['Kos terdaftar', count($D['kos'])], ['Kontrak Aktif', count($kontrakAktif)]],
    'cards' => [
      ['bi-patch-check', 'Verifikasi Pembayaran', count($menunggu) . ' menunggu', $pctVerif, '%', $pctVerif, 'a'],
      ['bi-tools', 'Fasilitas Rusak', 'Rusak ringan / berat', $rusak, 'item', $rusak ? min(100, $rusak * 20) : 0, 'b'],
      ['bi-calendar-event', 'Kontrak Berakhir', '≤ 30 hari', count($segera), 'kontrak', count($segera) ? min(100, count($segera) * 25) : 0, 'c'],
    ],
    'gauge' => [$okupansi, 'Tingkat hunian', $okupansi, '%'],
  ],
]);
?>
<div class="row g-3">
 <div class="col-lg-7"><section class="fz-card"><div class="fz-bar"><h2>Pembayaran menunggu verifikasi</h2><a class="btn fz-ghost btn-sm" href="pembayaran.php">Buka</a></div>
 <?php table_html(['id_pembayaran'=>'ID','id_tagihan'=>'Tagihan','jumlah_bayar'=>'Jumlah','status'=>'Status'], $menunggu); ?></section></div>
 <div class="col-lg-5"><section class="fz-card"><div class="fz-bar"><h2>Keluhan aktif</h2><a class="btn fz-ghost btn-sm" href="keluhan.php">Buka</a></div>
 <?php table_html(['id_kamar'=>'Kamar','deskripsi_masalah'=>'Masalah','status'=>'Status'], $keluhanAktif); ?></section></div>
</div>
<?php page_end();
