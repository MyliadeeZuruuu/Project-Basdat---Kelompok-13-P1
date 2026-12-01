<?php
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function url($p) { return BASE_URL . '/' . ltrim($p, '/'); }

function badge($s) {
  $m = ['Aktif'=>'ok','Valid'=>'ok','Lunas'=>'ok','Selesai'=>'muted','Terisi'=>'info','Baik'=>'ok',
        'Kosong'=>'warn','Menunggu'=>'warn','Sebagian'=>'warn','Baru'=>'warn','Diproses'=>'info','Rusak Ringan'=>'warn',
        'Belum Bayar'=>'bad','Ditolak'=>'bad','Perbaikan'=>'bad','Rusak Berat'=>'bad','Dibatalkan'=>'muted'];
  return '<span class="fz-badge fz-' . ($m[$s] ?? 'muted') . '">' . e($s) . '</span>';
}

function cell($k, $v) {
  if (preg_match('/^(harga|total_tagihan|jumlah_bayar|jumlah_refund|deposit)/', $k) && is_numeric($v)) return rupiah($v);
  if ($k === 'jumlah' && is_numeric($v) && $v >= 1000) return rupiah($v);
  if ($k === 'status' || $k === 'kondisi') return badge($v);
  if (($k === 'url_foto' || $k === 'bukti_bayar') && !empty($v)) {
    $href = preg_match('/^https?:\/\//', $v) ? $v : url($v);
    return '<a class="btn btn-sm fz-ghost" href="' . e($href) . '" target="_blank"><i class="bi bi-image"></i> Lihat</a>';
  }
  return e($v);
}


function page_start($title, $role, $active) {
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  // Pastikan sudah login dan perannya sesuai dengan halaman yang dibuka
  if (empty($_SESSION['user']) || strtolower(trim($_SESSION['user']['peran'])) !== strtolower($role)) {
    header('Location: ' . url('auth/login.php?role=' . $role));
    exit;
  }

  $namaUser = $_SESSION['user']['nama'] ?? ROLE_LABEL[$role];
  $menus = MENUS[$role];
  // Menu admin dikelompokkan supaya navigasi atas tetap ringkas (isi menu tetap sama dengan config/app.php).
  $nav = [];
  if ($role === 'admin') {
    $grp = ['Data' => ['pengguna','kos','kamar','fasilitas'], 'Transaksi' => ['kontrak','tagihan','pembayaran','refund']];
    $done = [];
    foreach ($menus as $slug => $m) {
      if (in_array($slug, $done, true)) continue;
      $g = null; foreach ($grp as $gn => $sl) if (in_array($slug, $sl, true)) $g = $gn;
      if ($g) { $items = []; foreach ($grp[$g] as $sl) { $items[$sl] = $menus[$sl]; $done[] = $sl; } $nav[] = ['group', $g, $items]; }
      else { $nav[] = ['link', $slug, $m]; $done[] = $slug; }
    }
  } else {
    foreach ($menus as $slug => $m) $nav[] = ['link', $slug, $m];
  }
  $initial = strtoupper(substr($namaUser, 0, 1)); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/fezia.css') ?>" rel="stylesheet"></head>
<body class="fz-app"><div class="fz-shell"><div class="fz-canvas">
<header class="fz-nav">
  <a class="fz-logo" href="<?= url($role . '/dashboard.php') ?>"><i class="bi bi-flower2"></i><b>fezia</b><small>.kos</small></a>
  <nav class="fz-pills" aria-label="Menu utama">
  <?php foreach ($nav as $n): ?>
    <?php if ($n[0] === 'link'): [, $slug, [$label, $icon]] = $n; ?>
      <a href="<?= url("$role/$slug.php") ?>" class="<?= $slug === $active ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php else: [, $gname, $items] = $n; ?>
      <div class="dropdown d-inline-block">
        <a href="#" class="dropdown-toggle <?= isset($items[$active]) ? 'on' : '' ?>" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><?= e($gname) ?></a>
        <ul class="dropdown-menu fz-drop">
          <?php foreach ($items as $slug => [$label, $icon]): ?>
          <li><a class="dropdown-item <?= $slug === $active ? 'active' : '' ?>" href="<?= url("$role/$slug.php") ?>"><i class="bi <?= $icon ?>"></i><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
  </nav>
  <div class="fz-tools">
    <a class="fz-circle d-none d-md-grid" href="<?= url('index.php') ?>" title="Daftar kamar"><i class="bi bi-door-open"></i></a>
    <a class="fz-circle" href="<?= url('auth/logout.php') ?>" title="Keluar"><i class="bi bi-box-arrow-right"></i></a>
    <span class="fz-avatar" title="<?= e($namaUser) ?> · <?= e(ROLE_LABEL[$role]) ?>"><?= e($initial) ?></span>
  </div>
</header>
<main class="fz-content">
<?php if ($active !== 'dashboard'): ?>
  <div class="fz-head"><h1><?= e($title) ?></h1><span class="fz-rolechip"><?= e(ROLE_LABEL[$role]) ?> · <?= e($namaUser) ?></span></div>
<?php endif;
}

function page_end() { ?>
</main></div></div>
<div class="toast-container position-fixed bottom-0 end-0 p-3"><div id="fzToast" class="toast fz-toast" role="status"><div class="toast-body"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/fezia.js') ?>"></script></body></html>
<?php }

function stat_card($icon, $label, $value, $hint = '') { ?>
  <div class="col-6 col-xl-3"><div class="fz-stat"><i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span><strong><?= e($value) ?></strong><small><?= e($hint) ?></small></div></div>
<?php }

function table_html($cols, $rows, $actions = null) { ?>
  <div class="table-responsive"><table class="table fz-table align-middle"><thead><tr>
  <?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; if ($actions): ?><th class="text-end">Aksi</th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <?php foreach ($cols as $k => $c): ?><td><?= cell($k, $r[$k] ?? '') ?></td><?php endforeach;
    if ($actions): ?><td class="text-end text-nowrap"><?= $actions($r) ?></td><?php endif; ?></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($cols)+1 ?>" class="text-center text-muted py-4">Belum ada data.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php }

function crud_list($cols, $rows, $o = []) {
  $id = 'm' . substr(md5(json_encode($cols)), 0, 6);
  $pk = array_key_first($cols);
  $fields = $o['fields'] ?? []; $edit = $o['edit'] ?? true; $del = $o['delete'] ?? true; ?>
  <section class="fz-card">
    <div class="fz-bar">
      <?php if (!empty($o['title'])): ?><h2><?= e($o['title']) ?></h2><?php endif; ?>
      <input class="form-control fz-search" placeholder="Cari di tabel…" data-filter>
      <?php if (!empty($o['add'])): ?><button class="btn fz-btn" data-bs-toggle="modal" data-bs-target="#<?= $id ?>" data-mode="Tambah"><i class="bi bi-plus-lg"></i> <?= e($o['add']) ?></button><?php endif; ?>
    </div>
    <?php table_html($cols, $rows, ($edit || $del || isset($o['extra'])) ? function ($r) use ($id, $pk, $edit, $del, $o) {
      $h = isset($o['extra']) ? $o['extra']($r) : '';
      if ($edit && !empty($o['fields'])) $h .= '<button class="btn btn-sm fz-ghost" data-bs-toggle="modal" data-bs-target="#' . $id . '" data-mode="Ubah" data-row="' . e(json_encode($r)) . '" aria-label="Ubah"><i class="bi bi-pencil"></i></button> ';
      if ($del) {
        $extraHidden = isset($r['id_fasilitas']) ? '<input type="hidden" name="id_fasilitas" value="' . e($r['id_fasilitas']) . '">' : '';
        $h .= '<form method="post" class="d-inline" onsubmit="return confirm(\'Hapus data ini?\')">'
            . '<input type="hidden" name="aksi" value="hapus">'
            . '<input type="hidden" name="id" value="' . e($r[$pk] ?? '') . '">'
            . $extraHidden
            . '<button type="submit" class="btn btn-sm fz-ghost text-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form>';
      }
      return $h;
    } : null); ?>
  </section>
  <?php if ($fields): ?>
  <div class="modal fade" id="<?= $id ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content fz-modal">
    <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="">
    <div class="modal-header"><h5 class="modal-title"><span data-mode-label>Tambah</span> <?= e($o['title'] ?? 'Data') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row g-3">
    <?php foreach ($fields as $k => $f): [$lbl, $type] = $f; ?>
      <div class="col-12 col-md-6"><label class="form-label"><?= e($lbl) ?></label>
      <?php if ($type === 'select'): ?><select class="form-select" name="<?= $k ?>"><?php foreach ($f[2] as $op): ?><option><?= e($op) ?></option><?php endforeach; ?></select>
      <?php elseif ($type === 'textarea'): ?><textarea class="form-control" name="<?= $k ?>" rows="2"></textarea>
      <?php elseif ($type === 'file'): ?><input class="form-control" type="file" name="<?= $k ?>">
      <?php else: ?><input class="form-control" type="<?= $type ?>" name="<?= $k ?>"><?php endif; ?></div>
    <?php endforeach; ?></div></div>
    <div class="modal-footer"><button type="button" class="btn fz-ghost" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn fz-btn">Simpan perubahan</button></div>
    </form>
  </div></div></div>
  <?php endif;
}
