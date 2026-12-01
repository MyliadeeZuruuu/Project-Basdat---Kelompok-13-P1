<?php
// Komponen tampilan dashboard bergaya "serene": kartu kaca, strip tanggal, titik-titik, grafik mini, panel gelap.

function fz_hari(): array { return ['Sen','Sel','Rab','Kam','Jum','Sab','Min']; }
function fz_bulan(int $n): string { return ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][$n]; }

// Strip satu minggu berjalan; hari ini ditandai.
function fz_week(): string {
    $t = new DateTime('today');
    $mon = (clone $t)->modify('monday this week');
    $sun = (clone $mon)->modify('+6 days');
    $h = '<div class="fz-week"><span class="wk-m">' . fz_bulan((int)$mon->format('n')) . '</span><i class="bi bi-chevron-left wk-b"></i>';
    for ($i = 0; $i < 7; $i++) {
        $d = (clone $mon)->modify("+$i days");
        $on = $d->format('Y-m-d') === $t->format('Y-m-d');
        $h .= '<div class="wk-d' . ($on ? ' on' : '') . '"><b>' . $d->format('j') . ($on ? '<u></u>' : '') . '</b><small>' . fz_hari()[$i] . '</small></div>';
    }
    return $h . '<i class="bi bi-chevron-right wk-b"></i><span class="wk-m">' . fz_bulan((int)$sun->format('n')) . '</span></div>';
}

// Matriks titik: persentase terisi.
function fz_dots(float $pct, int $rows = 3, int $cols = 14): string {
    $total = $rows * $cols; $fill = (int)round($total * max(0, min(100, $pct)) / 100);
    $h = '<div class="fz-dots" style="--c:' . $cols . '">';
    for ($i = 0; $i < $total; $i++) $h .= '<i class="' . ($i < $fill ? 'f' : '') . '"></i>';
    return $h . '</div>';
}

// Batang mini; $vals = daftar angka.
function fz_spark(array $vals, int $n = 14): string {
    $vals = array_values($vals);
    if (!$vals) $vals = [0];
    $max = max($vals) ?: 1; $h = '<div class="fz-spark">';
    for ($i = 0; $i < $n; $i++) {
        $v = $vals[$i % count($vals)] ?? 0;
        $hgt = 18 + (int)(82 * ($v / $max) * (0.55 + 0.45 * (($i * 7) % 10) / 9));
        $h .= '<i style="height:' . $hgt . '%"></i>';
    }
    return $h . '</div>';
}

// Lingkaran kecil (skala 0..5).
function fz_rings(int $on, int $n = 5): string {
    $h = '<div class="fz-rings">';
    for ($i = 0; $i < $n; $i++) $h .= '<i class="' . ($i < $on ? 'f' : '') . '"></i>';
    return $h . '</div>';
}

// Garis kurva hias (tanpa data semu: bentuk tetap, hanya penanda).
function fz_wave(): string {
    return '<svg class="fz-wave" viewBox="0 0 80 28"><path d="M2 14 C12 2 20 2 28 14 S44 26 52 14 S68 2 78 14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';
}

function fz_gauge(float $pct, string $label, string $value, string $unit): string {
    $pct = max(0, min(100, $pct)); $cx = 90; $cy = 88; $r = 66;
    $a = M_PI * (1 - $pct / 100);
    $x = $cx + $r * cos($a); $y = $cy - $r * sin($a);
    $x2 = $cx + ($r + 10) * cos($a); $y2 = $cy - ($r + 10) * sin($a);
    return '<div class="fz-gauge"><svg viewBox="0 0 180 100"><path d="M24 88 A66 66 0 0 1 156 88" fill="none" stroke="#ffffff26" stroke-width="14" stroke-linecap="round"/>'
        . '<path d="M24 88 A66 66 0 0 1 ' . round($x, 1) . ' ' . round($y, 1) . '" fill="none" stroke="url(#gg)" stroke-width="14" stroke-linecap="round"/>'
        . '<defs><linearGradient id="gg" x1="0" x2="1"><stop offset="0" stop-color="#f3b98f"/><stop offset="1" stop-color="#9ec2ee"/></linearGradient></defs>'
        . '<line x1="' . $cx . '" y1="' . $cy . '" x2="' . round($x2, 1) . '" y2="' . round($y2, 1) . '" stroke="#fff" stroke-width="2"/><circle cx="' . $cx . '" cy="' . $cy . '" r="5" fill="#fff"/></svg>'
        . '<small>' . e($label) . '</small><div><b>' . e($value) . '</b> <span>' . e($unit) . '</span></div></div>';
}

/* Kartu utama: ['icon','title','sub','value','unit','href','viz','variant'] */
function fz_card(array $o): string {
    $v = $o['variant'] ?? 'glass';
    $h = '<article class="fz-gc ' . ($v === 'grad' ? 'fz-gc-grad' : '') . '"><div class="gc-top"><span class="gc-ic"><i class="bi ' . e($o['icon']) . '"></i></span>';
    if (!empty($o['href'])) $h .= '<a class="gc-go" href="' . e($o['href']) . '" aria-label="Buka ' . e($o['title']) . '"><i class="bi bi-arrow-up-right"></i></a>';
    $h .= '</div><div class="gc-t">' . e($o['title']) . '</div><div class="gc-s">' . e($o['sub'] ?? '') . '</div>';
    if ($v === 'grad') $h .= '<p class="gc-p">' . e($o['value']) . '</p>';
    else $h .= '<div class="gc-v"><strong>' . e($o['value']) . '</strong>' . (isset($o['unit']) ? '<span>' . e($o['unit']) . '</span>' : '') . '<div class="gc-viz">' . ($o['viz'] ?? '') . '</div></div>';
    return $h . '</article>';
}

/*
 * Dashboard gaya serene.
 * $o: title, sub, orb=>[label,pct,icon], cards=>[6 x fz_card], panel=>['title','sub','rows'=>[[label,val]..],'cards'=>[[icon,title,sub,big,unit,pct,tone]..],'gauge'=>[pct,label,value,unit]]
 */
function fz_dashboard(array $o): void { ?>
<section class="fz-dash">
  <div class="fz-dash-head">
    <div><h1><?= e($o['title']) ?></h1><p><?= e($o['sub']) ?></p></div>
    <?= fz_week() ?>
  </div>
  <div class="fz-dash-body">
    <div class="fz-orb-wrap">
      <div class="fz-orb"><i class="bi <?= e($o['orb']['icon'] ?? 'bi-building') ?>"></i><span class="o1"></span><span class="o2"></span></div>
      <div class="fz-float">
        <small><?= e($o['orb']['label']) ?></small><b><?= (int)$o['orb']['pct'] ?><em>%</em></b>
        <?= fz_dots((float)$o['orb']['pct'], 3, 12) ?>
      </div>
      <div class="fz-orb-dots"><i></i><i></i><i></i></div>
    </div>
    <div class="fz-cards"><?php foreach ($o['cards'] as $c) echo fz_card($c); ?></div>
  </div>
</section>
<?php $p = $o['panel']; ?>
<section class="fz-panel">
  <span class="fz-notch"><i class="bi bi-chevron-up"></i></span>
  <div class="fz-panel-left"><h2><?= e($p['title']) ?></h2><p><?= e($p['sub']) ?></p>
    <?php foreach ($p['rows'] as [$l, $val]): ?><div class="pn-row"><span><?= e($l) ?></span><i></i><b><?= e($val) ?></b></div><?php endforeach; ?>
  </div>
  <div class="fz-panel-cards">
    <?php foreach ($p['cards'] as [$ic, $t, $s, $big, $unit, $pct, $tone]): ?>
    <article class="pn-card pn-<?= e($tone) ?>"><div class="pn-h"><span class="gc-ic"><i class="bi <?= e($ic) ?>"></i></span><div><b><?= e($t) ?></b><small><?= e($s) ?></small></div></div>
      <div class="pn-v"><strong><?= e($big) ?></strong><span><?= e($unit) ?></span></div>
      <div class="pn-bar"><i style="width:<?= max(0, min(100, (float)$pct)) ?>%"></i></div></article>
    <?php endforeach; ?>
  </div>
  <?= fz_gauge((float)$p['gauge'][0], $p['gauge'][1], $p['gauge'][2], $p['gauge'][3]) ?>
</section>
<?php }
