<?php
/**
 * Inline SVG column chart (no external libraries, works offline and prints well).
 * Variables: $series (label => amount, in order), $color (optional CSS colour), $money (bool, default true).
 */
$color = $color ?? 'var(--accent)';
$money = $money ?? true;
$values = array_map('floatval', array_values($series));
$labels = array_keys($series);
$n = max(1, count($values));
$max = max(1.0, ...$values);
// round the axis maximum up to a "nice" number
$pow = 10 ** max(0, (int) floor(log10($max)));
$niceMax = ceil($max / $pow) * $pow;
$W = 640; $H = 230; $padL = 56; $padR = 10; $padT = 14; $padB = 30;
$plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
$slot = $plotW / $n; $barW = min(34, $slot * 0.62);
$fmt = static fn(float $v): string => $v >= 1000 ? number_format($v / 1000, $v >= 10000 ? 0 : 1) . 'k' : number_format($v, 0);
?>
<svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Column chart" style="width:100%;height:auto;max-height:260px;display:block;">
  <?php for ($i = 0; $i <= 4; $i++): $y = $padT + $plotH - ($plotH * $i / 4); $v = $niceMax * $i / 4; ?>
    <line x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= $y ?>" y2="<?= $y ?>" stroke="#e5e9f0" stroke-width="1"/>
    <text x="<?= $padL - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end" font-size="11" fill="#6b7280"><?= e($money ? $fmt($v) : number_format($v, 0)) ?></text>
  <?php endfor; ?>
  <?php foreach ($values as $i => $v):
      $h = $niceMax > 0 ? $plotH * $v / $niceMax : 0;
      $x = $padL + $slot * $i + ($slot - $barW) / 2;
      $y = $padT + $plotH - $h;
      $label = (string) $labels[$i];
      $short = preg_match('/^\d{4}-\d{2}-\d{2}$/', $label) ? date('M j', strtotime($label)) : $label;
  ?>
    <g>
      <title><?= e($short . ': ' . ($money ? peso($v) : number_format($v))) ?></title>
      <rect x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($barW, 1) ?>" height="<?= round(max($h, $v > 0 ? 2 : 0), 1) ?>" rx="3" fill="<?= e($color) ?>" opacity="<?= $v > 0 ? '0.92' : '0.25' ?>"/>
      <?php if ($n <= 16 || $i % 2 === 0): ?>
        <text x="<?= round($x + $barW / 2, 1) ?>" y="<?= $H - 10 ?>" text-anchor="middle" font-size="10.5" fill="#6b7280"><?= e($short) ?></text>
      <?php endif; ?>
    </g>
  <?php endforeach; ?>
</svg>
