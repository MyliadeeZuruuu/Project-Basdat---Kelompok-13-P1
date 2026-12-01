<?php
require __DIR__ . "/../includes/bootstrap.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$uid  = $_SESSION['user']['id_pengguna'] ?? '';
$nama = $_SESSION['user']['nama'] ?? 'Penghuni';

$kontrakSaya = array_values(array_filter($D['kontrak'], fn($k) => $k['id_penghuni'] === $uid));
$aktif       = null;
foreach ($kontrakSaya as $k) if ($k['status'] === 'Aktif') { $aktif = $k; break; }
$aktif       = $aktif ?? ($kontrakSaya[0] ?? null);
$kamar       = $aktif ? (array_values(array_filter($D['kamar'], fn($km) => $km['id_kamar'] === $aktif['id_kamar']))[0] ?? null) : null;
$kos         = $kamar ? (array_values(array_filter($D['kos'], fn($ks) => $ks['id_kos'] === $kamar['id_kos']))[0] ?? null) : null;

$kontrakIds  = array_column($kontrakSaya, 'id_kontrak');
$tagihanSaya = array_filter($D['tagihan'], fn($t) => in_array($t['id_kontrak'], $kontrakIds, true));
$belumLunas  = array_values(array_filter($tagihanSaya, fn($t) => $t['status'] !== 'Lunas'));
$totalBelum  = array_sum(array_column($belumLunas, 'total_tagihan'));
$tagihanIds  = array_column($tagihanSaya, 'id_tagihan');
$bayarSaya   = array_values(array_filter($D['pembayaran'], fn($p) => in_array($p['id_tagihan'], $tagihanIds, true)));
$lastBayar   = $bayarSaya ? end($bayarSaya) : null;
$keluhanAktif = array_values(array_filter($D['keluhan'], fn($kl) => $kl['id_penghuni'] === $uid && $kl['status'] !== 'Selesai'));

// Progres masa kontrak (hari berjalan / total hari)
$pctKontrak = 0; $sisa = 0;
if ($aktif) {
    $m = strtotime($aktif['tgl_mulai']); $s = strtotime($aktif['tgl_selesai']);
    $pctKontrak = $s > $m ? (int)max(0, min(100, round((time() - $m) / ($s - $m) * 100))) : 0;
    $sisa = max(0, (int)ceil(($s - time()) / 86400));
}
$nTag = count($tagihanSaya); $lunas = $nTag - count($belumLunas);
$pctLunas = $nTag ? (int)round($lunas / $nTag * 100) : 100;

page_start('Halo, ' . $nama,'penghuni','dashboard');
fz_dashboard([
  'title' => 'Dashboard',
  'sub' => $aktif && $kamar ? "Halo, $nama. Kamar {$kamar['nomor_kamar']} · " . ($kos['nama_kos'] ?? '') . '.' : "Halo, $nama. Anda belum memiliki kontrak sewa.",
  'orb' => ['label' => 'Masa kontrak berjalan', 'pct' => $pctKontrak, 'icon' => 'bi-door-open'],
  'cards' => [
    ['icon' => 'bi-stars', 'title' => 'Ringkasan', 'sub' => 'Untuk Anda', 'variant' => 'grad', 'href' => 'tagihan.php',
     'value' => count($belumLunas) ? count($belumLunas) . ' tagihan belum lunas, total ' . rupiah($totalBelum) . '.' : 'Semua tagihan Anda sudah lunas.'],
    ['icon' => 'bi-file-earmark-text', 'title' => 'Kontrak', 'sub' => $kamar ? 'Kamar ' . $kamar['nomor_kamar'] . ' · ' . ($kos['nama_kos'] ?? '') : 'Belum ada kontrak', 'value' => $aktif['id_kontrak'] ?? '-', 'unit' => '', 'href' => 'kontrak.php', 'viz' => fz_wave()],
    ['icon' => 'bi-calendar-check', 'title' => 'Sisa Kontrak', 'sub' => $aktif ? 'Sampai ' . $aktif['tgl_selesai'] : '-', 'value' => $sisa, 'unit' => 'hari', 'href' => 'kontrak.php', 'viz' => fz_dots($pctKontrak, 3, 8)],
    ['icon' => 'bi-receipt', 'title' => 'Tagihan Belum Lunas', 'sub' => rupiah($totalBelum), 'value' => count($belumLunas), 'unit' => 'tagihan', 'href' => 'tagihan.php', 'viz' => fz_spark(array_column($belumLunas, 'total_tagihan'))],
    ['icon' => 'bi-wallet2', 'title' => 'Pembayaran Terakhir', 'sub' => $lastBayar ? $lastBayar['status'] . ' · ' . $lastBayar['waktu_bayar'] : 'Belum ada', 'value' => $lastBayar ? number_format($lastBayar['jumlah_bayar'] / 1000, 0, ',', '.') : '-', 'unit' => $lastBayar ? 'ribu Rp' : '', 'href' => 'pembayaran.php', 'viz' => fz_wave()],
    ['icon' => 'bi-chat-left-text', 'title' => 'Keluhan Aktif', 'sub' => $keluhanAktif ? 'Status: ' . $keluhanAktif[0]['status'] : 'Tidak ada', 'value' => count($keluhanAktif), 'unit' => 'keluhan', 'href' => 'keluhan.php', 'viz' => fz_rings(min(5, count($keluhanAktif)))],
  ],
  'panel' => [
    'title' => 'Kontrak Saya', 'sub' => $aktif ? $aktif['tgl_mulai'] . ' – ' . $aktif['tgl_selesai'] : 'Belum ada kontrak',
    'rows' => [['Kos', $kos['nama_kos'] ?? '-'], ['Kamar', ($kamar['nomor_kamar'] ?? '-') . ' · ' . ($kamar['tipe'] ?? '')], ['Harga sewa', $aktif ? rupiah($aktif['harga_sewa']) : '-']],
    'cards' => [
      ['bi-hourglass-split', 'Masa Kontrak', 'Sudah berjalan', $pctKontrak, '%', $pctKontrak, 'a'],
      ['bi-check2-circle', 'Tagihan Lunas', "$lunas dari $nTag tagihan", $pctLunas, '%', $pctLunas, 'b'],
      ['bi-chat-left-text', 'Keluhan', 'Aktif saat ini', count($keluhanAktif), 'keluhan', count($keluhanAktif) ? min(100, count($keluhanAktif) * 25) : 0, 'c'],
    ],
    'gauge' => [$pctKontrak, 'Masa kontrak', $pctKontrak, '%'],
  ],
]); ?>
<section class="fz-card"><div class="fz-bar"><h2>Detail kontrak</h2><a class="btn fz-ghost btn-sm" href="kontrak.php">Buka</a></div>
<?php if ($aktif): ?>
<div class="fz-kv">
  <div><span>Kos</span><b><?= e(($kos['nama_kos'] ?? '-') . ', ' . ($kos['kota'] ?? '')) ?></b></div>
  <div><span>Kamar</span><b><?= e(($kamar['nomor_kamar'] ?? '-') . ' · ' . ($kamar['tipe'] ?? '')) ?></b></div>
  <div><span>Periode</span><b><?= e($aktif['tgl_mulai'] . ' – ' . $aktif['tgl_selesai']) ?></b></div>
  <div><span>Status</span><?= badge($aktif['status']) ?></div>
</div>
<?php else: ?><p class="text-muted mb-2">Belum ada data kontrak.</p><a class="btn fz-btn btn-sm" href="<?= url('index.php') ?>">Cari kamar</a><?php endif; ?>
</section>
<?php page_end();
