<?php
require __DIR__ . '/includes/bootstrap.php';

// Halaman publik: ketersediaan kamar (data langsung dari tabel kos, kamar, fasilitas, fotokamar).
$sql = "SELECT k.id_kamar, k.nomor_kamar, k.tipe, k.luas_m2, k.kapasitas, k.harga, k.status,
               s.id_kos, s.nama_kos, s.alamat, s.kota,
               (SELECT string_agg(f.nama_fasilitas, ', ' ORDER BY f.nama_fasilitas)
                  FROM detailfasilitaskamar d JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas
                 WHERE d.id_kamar = k.id_kamar) AS fasilitas,
               (SELECT url_foto FROM fotokamar WHERE id_kamar = k.id_kamar ORDER BY id_foto LIMIT 1) AS foto
          FROM kamar k JOIN kos s ON s.id_kos = k.id_kos
         ORDER BY s.nama_kos, k.nomor_kamar";
$rows = []; $err = '';
try { $rows = db()->query($sql)->fetchAll(); }
catch (Throwable $t) { $err = 'Tidak dapat terhubung ke database. Pastikan PostgreSQL berjalan dan config/database.php benar.'; }

$kos = []; $cnt = ['Kosong' => 0, 'Terisi' => 0, 'Perbaikan' => 0];
foreach ($rows as $r) {
    $r['status'] = ucfirst(strtolower(trim($r['status'])));
    $cnt[$r['status']] = ($cnt[$r['status']] ?? 0) + 1;
    $kos[$r['id_kos']]['info'] = $r;
    $kos[$r['id_kos']]['kamar'][] = $r;
}
$me = $_SESSION['user'] ?? null;
$meRole = $me ? strtolower(trim($me['peran'])) : '';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FEZIA · Ketersediaan Kamar</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/fezia.css') ?>" rel="stylesheet"></head>
<body class="pub">
<nav class="pub-nav"><div class="pub-wrap">
  <a class="pub-brand" href="<?= url('index.php') ?>"><span class="fz-mark">F</span><b>FEZIA</b></a>
  <div class="pub-actions">
  <?php if ($me): ?>
    <span class="d-none d-md-inline text-muted small">Halo, <?= e($me['nama']) ?></span>
    <a class="btn fz-btn btn-sm" href="<?= url($meRole . '/dashboard.php') ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/logout.php') ?>">Keluar</a>
  <?php else: ?>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/login.php?role=penghuni') ?>">Masuk Penghuni</a>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/daftar.php') ?>">Daftar</a>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/login.php?role=pemilik') ?>"><i class="bi bi-person-badge"></i> Pemilik</a>
    <a class="btn fz-btn btn-sm" href="<?= url('auth/login.php?role=admin') ?>"><i class="bi bi-shield-lock"></i> Admin</a>
  <?php endif; ?>
  </div>
</div></nav>

<header class="pub-hero"><div class="pub-wrap">
  <h1>Kamar mana yang siap dihuni?</h1>
  <p>Ketersediaan kamar di semua kos, diperbarui langsung dari database. Klik kamar untuk melihat detail dan menyewa. Kamar berstatus <b>Kosong</b> berarti siap dihuni.</p>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <div class="row g-3 mt-1">
    <?php stat_card('bi-building', 'Kos', count($kos), 'Terdaftar'); stat_card('bi-door-open', 'Siap dihuni', $cnt['Kosong'], 'Kamar berstatus Kosong'); stat_card('bi-person-check', 'Terisi', $cnt['Terisi'], 'Sedang dihuni'); stat_card('bi-tools', 'Perbaikan', $cnt['Perbaikan'], 'Belum dapat dihuni'); ?>
  </div>
</div></header>

<main class="pub-wrap pub-main">
  <div class="pub-filter">
    <div class="btn-group" role="group" aria-label="Filter status">
      <button class="btn fz-ghost active" data-st="">Semua</button>
      <button class="btn fz-ghost" data-st="Kosong">Siap dihuni</button>
      <button class="btn fz-ghost" data-st="Terisi">Terisi</button>
      <button class="btn fz-ghost" data-st="Perbaikan">Perbaikan</button>
    </div>
    <select class="form-select" id="fKos" aria-label="Filter kos"><option value="">Semua kos</option>
      <?php foreach ($kos as $id => $g): ?><option value="<?= e($id) ?>"><?= e($g['info']['nama_kos']) ?></option><?php endforeach; ?></select>
  </div>

  <?php foreach ($kos as $id => $g): $i = $g['info']; $kosong = count(array_filter($g['kamar'], fn($r) => $r['status'] === 'Kosong')); ?>
  <section class="pub-kos" data-kos="<?= e($id) ?>">
    <div class="pub-kos-head">
      <div><h2><?= e($i['nama_kos']) ?></h2><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($i['alamat']) ?>, <?= e($i['kota']) ?></small></div>
      <span class="fz-badge <?= $kosong ? 'fz-ok' : 'fz-bad' ?>"><?= $kosong ? "$kosong kamar kosong" : 'Penuh' ?> dari <?= count($g['kamar']) ?></span>
    </div>
    <div class="row g-3">
    <?php foreach ($g['kamar'] as $r): ?>
      <div class="col-sm-6 col-lg-4 col-xl-3 pub-room" data-st="<?= e($r['status']) ?>">
        <a class="room-link" href="<?= url('kamar.php?id=' . urlencode($r['id_kamar'])) ?>"><article class="room-card">
          <div class="room-img"><i class="bi bi-door-closed"></i>
            <?php if (!empty($r['foto'])): $f = $r['foto']; $src = preg_match('#^https?://#', $f) ? $f : url($f); ?><img src="<?= e($src) ?>" alt="Kamar <?= e($r['nomor_kamar']) ?>" loading="lazy" onerror="this.remove()"><?php endif; ?>
            <span class="room-status"><?= badge($r['status']) ?></span></div>
          <div class="room-body">
            <h3>Kamar <?= e($r['nomor_kamar']) ?></h3>
            <p class="room-meta"><?= e($r['tipe']) ?> · <?= e(rtrim(rtrim((string)$r['luas_m2'], '0'), '.')) ?> m² · <?= (int)$r['kapasitas'] ?> orang</p>
            <p class="room-fas"><i class="bi bi-check2-circle"></i> <?= e($r['fasilitas'] ?: 'Fasilitas belum dicatat') ?></p>
            <div class="room-price"><?= rupiah($r['harga']) ?><small> / bulan</small></div>
          </div>
        </article></a>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>
  <?php if (!$kos && !$err): ?><p class="text-muted text-center py-5">Belum ada data kos dan kamar.</p><?php endif; ?>
  <p class="text-muted small text-center mt-4">Klik kamar untuk melihat foto, fasilitas, dan harga, lalu tekan Book untuk menyewa kamar yang siap dihuni.</p>
</main>

<script>
(function(){
  let st='';const sel=document.getElementById('fKos');
  function apply(){
    document.querySelectorAll('.pub-kos').forEach(k=>{
      let any=false;
      k.querySelectorAll('.pub-room').forEach(r=>{const ok=(!st||r.dataset.st===st);r.hidden=!ok;if(ok)any=true;});
      k.hidden=!any||(sel.value&&k.dataset.kos!==sel.value);
    });
  }
  document.querySelectorAll('[data-st]').forEach(b=>{ if(b.tagName==='BUTTON') b.addEventListener('click',()=>{
    document.querySelectorAll('button[data-st]').forEach(x=>x.classList.remove('active'));b.classList.add('active');st=b.dataset.st;apply();});});
  sel.addEventListener('change',apply);
})();
</script>
</body></html>
