<?php
require __DIR__ . '/includes/bootstrap.php';

$id  = trim($_GET['id'] ?? '');
$pdo = db();
$me  = $_SESSION['user'] ?? null;
$meRole = $me ? strtolower(trim($me['peran'])) : '';

$st = $pdo->prepare('SELECT k.id_kamar, k.nomor_kamar, k.tipe, k.luas_m2, k.kapasitas, k.harga, k.status,
                            s.id_kos, s.nama_kos, s.alamat, s.kota, s.deskripsi
                       FROM kamar k JOIN kos s ON s.id_kos = k.id_kos WHERE k.id_kamar = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    http_response_code(404);
    echo '<!doctype html><meta charset="utf-8"><title>Kamar tidak ditemukan</title><body style="font-family:sans-serif;padding:40px"><h2>Kamar tidak ditemukan</h2><a href="' . e(url('index.php')) . '">&larr; Kembali ke daftar kamar</a>';
    exit;
}
$r['status'] = ucfirst(strtolower(trim($r['status'])));
$tersedia = $r['status'] === 'Kosong';

// Proses Book oleh penghuni yang sudah login.
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'sewa') {
    try {
        if ($meRole !== 'penghuni') throw new Exception('Hanya akun Penghuni yang dapat menyewa kamar.');
        if (!fz_csrf_ok()) throw new Exception('Sesi tidak valid, muat ulang halaman.');
        fz_sewa($pdo, $me['id_pengguna'], $r['id_kamar'], trim($_POST['tgl_mulai'] ?? ''), (int)($_POST['durasi'] ?? 0));
        header('Location: ' . url('penghuni/kontrak.php'));
        exit;
    } catch (Throwable $t) { $err = $t->getMessage(); }
}

$fotos = $pdo->prepare('SELECT url_foto, caption FROM fotokamar WHERE id_kamar = ? ORDER BY id_foto');
$fotos->execute([$id]); $fotos = $fotos->fetchAll();
$fas = $pdo->prepare('SELECT f.nama_fasilitas, d.jumlah FROM detailfasilitaskamar d JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas WHERE d.id_kamar = ? ORDER BY f.nama_fasilitas');
$fas->execute([$id]); $fas = $fas->fetchAll();
$hist = $pdo->prepare('SELECT harga, valid_from, valid_to FROM riwayathargasewa WHERE id_kamar = ? ORDER BY valid_from DESC');
$hist->execute([$id]); $hist = $hist->fetchAll();

$luas = rtrim(rtrim((string)$r['luas_m2'], '0'), '.');
$srcOf = fn($f) => preg_match('#^https?://#', $f) ? $f : url($f);
$bookUrl = url('auth/daftar.php?kamar=' . urlencode($r['id_kamar']));
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($r['tipe']) ?> · Kamar <?= e($r['nomor_kamar']) ?> · FEZIA</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/fezia.css') ?>" rel="stylesheet"></head>
<body class="ht" style="font-family:'Roboto','Manrope',sans-serif;background:#fff">
<header class="ht-top"><div class="pub-wrap">
  <a class="pub-brand" href="<?= url('index.php') ?>"><span class="fz-mark">F</span><b>FEZIA</b></a>
  <div class="pub-actions">
  <?php if ($me): ?>
    <a class="btn fz-btn btn-sm" href="<?= url($meRole . '/dashboard.php') ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/logout.php') ?>">Keluar</a>
  <?php else: ?>
    <a class="btn fz-ghost btn-sm" href="<?= url('auth/login.php?role=penghuni&next=' . urlencode('kamar.php?id=' . $r['id_kamar'])) ?>">Masuk</a>
    <a class="btn fz-btn btn-sm" href="<?= e($bookUrl) ?>">Daftar</a>
  <?php endif; ?>
  </div>
</div></header>

<div class="ht-wrap">
  <div class="ht-crumb"><a href="<?= url('index.php') ?>">Daftar kamar</a> › <?= e($r['nama_kos']) ?> › Kamar <?= e($r['nomor_kamar']) ?></div>
  <h1 class="ht-title"><?= e($r['tipe']) ?></h1>
  <?php if ($err && $meRole === 'penghuni'): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

  <div class="ht-grid">
    <!-- Kiri: foto + spesifikasi + fasilitas -->
    <div class="ht-media">
      <div class="ht-photo">
      <?php if ($fotos): ?>
        <div id="ht-car" class="carousel slide" data-bs-ride="false">
          <?php if (count($fotos) > 1): ?><div class="carousel-indicators"><?php foreach ($fotos as $i => $f): ?><button type="button" data-bs-target="#ht-car" data-bs-slide-to="<?= $i ?>" class="<?= $i ? '' : 'active' ?>" aria-label="Foto <?= $i + 1 ?>"></button><?php endforeach; ?></div><?php endif; ?>
          <div class="carousel-inner"><?php foreach ($fotos as $i => $f): ?>
            <div class="carousel-item <?= $i ? '' : 'active' ?>"><img src="<?= e($srcOf($f['url_foto'])) ?>" alt="<?= e($f['caption'] ?: 'Kamar ' . $r['nomor_kamar']) ?>" onerror="this.style.display='none'"></div>
          <?php endforeach; ?></div>
          <?php if (count($fotos) > 1): ?>
          <button class="carousel-control-prev" type="button" data-bs-target="#ht-car" data-bs-slide="prev" aria-label="Sebelumnya"><span class="ht-arrow"><i class="bi bi-chevron-left"></i></span></button>
          <button class="carousel-control-next" type="button" data-bs-target="#ht-car" data-bs-slide="next" aria-label="Berikutnya"><span class="ht-arrow"><i class="bi bi-chevron-right"></i></span></button>
          <?php endif; ?>
        </div>
      <?php else: ?><i class="bi bi-door-closed"></i><?php endif; ?>
      </div>
      <div class="ht-area"><i class="bi bi-aspect-ratio"></i><?= e($luas) ?> m²</div>
      <div class="ht-chips">
        <?php foreach ($fas as $i => $f): ?><span class="ht-chip <?= $i >= 5 ? 'd-none extra' : '' ?>"><?= e($f['nama_fasilitas']) ?><?= (int)$f['jumlah'] > 1 ? ' <small>×' . (int)$f['jumlah'] . '</small>' : '' ?></span><?php endforeach; ?>
        <?php if (!$fas): ?><span class="ht-chip">Fasilitas belum dicatat</span><?php endif; ?>
        <?php if (count($fas) > 5): ?><button type="button" class="ht-more" id="htMore">Lihat Semua</button><?php endif; ?>
      </div>
    </div>

    <!-- Kanan: pilihan sewa -->
    <div>
      <section class="ht-plan">
        <div class="ht-plan-h"><div><h2>Sewa Bulanan</h2><p>Kamar <?= e($r['nomor_kamar']) ?> · <?= e($r['nama_kos']) ?>, <?= e($r['kota']) ?></p></div><i class="bi bi-chevron-right"></i></div>
        <div class="ht-rows">
          <div class="ht-row ht-warn"><i class="bi bi-info-circle"></i>Deposit &amp; tagihan bulanan diatur Admin.</div>
          <div><span class="ht-tag"><i class="bi bi-credit-card-2-front"></i>BAYAR TIAP BULAN</span></div>
          <div class="ht-row"><i class="bi bi-people-fill"></i><?= (int)$r['kapasitas'] ?> Orang</div>
          <div class="ht-row"><i class="bi bi-door-closed-fill"></i>Kamar <?= e($r['nomor_kamar']) ?></div>
          <div class="ht-row"><i class="bi bi-geo-alt-fill"></i><?= e($r['alamat']) ?></div>
          <div class="ht-row"><i class="bi bi-circle-fill" style="font-size:.7rem"></i><?= badge($r['status']) ?></div>
        </div>
        <div class="ht-foot">
          <div class="ht-price"><?= rupiah($r['harga']) ?><small><?= rupiah($r['harga']) ?> per bulan · komponen lain (listrik, air, wifi) tercantum di tagihan</small></div>
          <?php if (!$tersedia): ?>
            <button class="ht-book" disabled>Tidak tersedia</button>
          <?php elseif (!$me): ?>
            <a class="ht-book" style="text-decoration:none" href="<?= e($bookUrl) ?>">Book</a>
          <?php else: ?>
            <button class="ht-book" data-bs-toggle="modal" data-bs-target="#sewaModal">Book</button>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($hist): ?>
      <section class="ht-plan">
        <div class="ht-plan-h"><div><h2>Riwayat Harga</h2><p>Perubahan harga sewa kamar ini</p></div></div>
        <table class="ht-hist mt-2"><?php foreach ($hist as $h): ?><tr><td><?= e($h['valid_from']) ?> – <?= e($h['valid_to'] ?: 'sekarang') ?></td><td class="text-end fw-bold"><?= rupiah($h['harga']) ?></td></tr><?php endforeach; ?></table>
      </section>
      <?php endif; ?>

      <?php if (!empty($r['deskripsi'])): ?>
      <section class="ht-plan"><div class="ht-plan-h"><div><h2>Tentang <?= e($r['nama_kos']) ?></h2></div></div><p class="mt-3 mb-0"><?= e($r['deskripsi']) ?></p></section>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($me && $tersedia): ?>
<div class="modal fade" id="sewaModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="post">
    <input type="hidden" name="aksi" value="sewa"><input type="hidden" name="csrf" value="<?= e(fz_csrf()) ?>">
    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Sewa Kamar <?= e($r['nomor_kamar']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <?php if ($meRole !== 'penghuni'): ?>
        <div class="alert alert-warning mb-0">Anda masuk sebagai <?= e(ROLE_LABEL[$meRole] ?? $meRole) ?>. Penyewaan dilakukan oleh akun Penghuni; Admin dapat membuat kontrak lewat menu Kontrak Sewa.</div>
      <?php else: ?>
        <p class="mb-3"><b><?= e($r['tipe']) ?></b> · <?= e($r['nama_kos']) ?> · <?= rupiah($r['harga']) ?>/bulan</p>
        <label class="form-label">Tanggal mulai sewa</label>
        <input class="form-control mb-3" type="date" name="tgl_mulai" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
        <label class="form-label">Lama sewa</label>
        <select class="form-select" name="durasi"><?php foreach (SEWA_DURASI as $b => $l): ?><option value="<?= $b ?>"><?= $l ?></option><?php endforeach; ?></select>
        <p class="small text-muted mt-3 mb-0">Kontrak langsung berstatus Aktif dan kamar menjadi Terisi. Deposit dan tagihan bulanan diatur Admin.</p>
      <?php endif; ?>
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn fz-ghost" data-bs-dismiss="modal">Batal</button><?php if ($meRole === 'penghuni'): ?><button class="btn btn-maroon" type="submit">Konfirmasi Sewa</button><?php endif; ?></div>
  </form>
</div></div></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  const b=document.getElementById('htMore');
  if(b)b.addEventListener('click',function(){const hide=b.dataset.open!=='1';document.querySelectorAll('.ht-chip.extra').forEach(c=>c.classList.toggle('d-none',!hide));b.dataset.open=hide?'1':'0';b.textContent=hide?'Sembunyikan':'Lihat Semua';});
  <?php if ($err && $meRole === 'penghuni' && $tersedia): ?>new bootstrap.Modal(document.getElementById('sewaModal')).show();<?php endif; ?>
})();
</script>
</body></html>
