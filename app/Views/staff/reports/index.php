<?php /** Variables: $panel, $from, $to, $totals, $voided, $byCategory, $byFee, $byMethod, $byCashier, $byCourse, $daily. */
$base = $panel . '/reports';
$qs = http_build_query(['from' => $from, 'to' => $to]);
$sum = static fn(array $rows): float => array_sum(array_map('floatval', array_column($rows, 'total')));
$blocks = ['By Fee Category' => $byCategory, 'By Fee' => $byFee, 'By Mode of Payment' => $byMethod, 'By Cashier' => $byCashier, 'By Course' => $byCourse];
?>
<div class="panel">
  <div class="panel-header">
    <h2>Collection Report</h2>
    <div class="header-actions">
      <a class="btn btn-pdf btn-sm" href="<?= e(url($base . '/pdf?' . $qs)) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View PDF</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url($base . '/pdf?' . $qs . '&download=1')) ?>">Download</a>
    </div>
  </div>
  <form method="GET" class="toolbar" style="margin-bottom:0;">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
    <div class="toolbar-actions" style="margin-left:0;"><button class="btn btn-primary" type="submit" style="height:40px;">Apply</button>
      <a class="btn btn-outline" style="height:40px;" href="<?= e(url($base . '?from=' . date('Y-m-d') . '&to=' . date('Y-m-d'))) ?>">Today</a>
      <a class="btn btn-outline" style="height:40px;" href="<?= e(url($base . '?from=' . date('Y-m-d', strtotime('monday this week')) . '&to=' . date('Y-m-d'))) ?>">This week</a>
      <a class="btn btn-outline" style="height:40px;" href="<?= e(url($base . '?from=' . date('Y-m-01') . '&to=' . date('Y-m-d'))) ?>">This month</a></div>
  </form>
</div>

<div class="stat-grid">
  <div class="stat-card tone-green"><span class="stat-icon"><?= nav_icon('wallet') ?></span><div class="stat-value is-money"><?= e(peso($totals['total'])) ?></div><div class="stat-label">Total collections</div></div>
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('receipt') ?></span><div class="stat-value"><?= number_format($totals['count']) ?></div><div class="stat-label">Receipts posted</div></div>
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('trend') ?></span><div class="stat-value is-money"><?= e(peso($totals['count'] ? $totals['total'] / $totals['count'] : 0)) ?></div><div class="stat-label">Average per receipt</div></div>
  <div class="stat-card tone-amber"><span class="stat-icon"><?= nav_icon('alert') ?></span><div class="stat-value"><?= (int) $voided['count'] ?></div><div class="stat-label">Voided receipts</div><div class="stat-sub"><?= e(peso($voided['total'])) ?> not counted</div></div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Daily Collections — Last 14 Days</h2></div>
  <?php $series = $daily; require APP_PATH . '/Views/partials/bar_chart.php'; ?>
</div>

<div class="chart-grid equal">
  <?php foreach ($blocks as $title => $rows): $total = $sum($rows); ?>
    <div class="panel chart-panel">
      <div class="panel-header"><h2>Collections <?= e($title) ?></h2></div>
      <?php if (!$rows): ?>
        <div class="empty-state">No collections in this period.</div>
      <?php else: ?>
        <div class="bar-list">
          <?php foreach ($rows as $r): $pct = $total > 0 ? round((float) $r['total'] / $total * 100) : 0; ?>
            <div class="bar-row">
              <div class="bar-top"><span><?= e($r['label']) ?> <span class="muted small">(<?= (int) $r['cnt'] ?>)</span></span><strong><?= e(peso($r['total'])) ?></strong></div>
              <div class="progress"><span style="width:<?= (int) $pct ?>%"></span></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
