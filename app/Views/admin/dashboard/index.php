<?php /** Variables: $term, $students, $staff, $totals, $today, $month, $daily, $byCategory, $recentPayments, $recentActivity. */
$sumCat = array_sum(array_map('floatval', array_column($byCategory, 'total')));
?>
<div class="stat-grid">
  <div class="stat-card tone-green"><span class="stat-icon"><?= nav_icon('wallet') ?></span><div class="stat-value is-money"><?= e(peso($today['total'])) ?></div><div class="stat-label">Collected Today</div><div class="stat-sub"><?= (int) $today['count'] ?> receipt(s)</div></div>
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('trend') ?></span><div class="stat-value is-money"><?= e(peso($month['total'])) ?></div><div class="stat-label">Collected This Month</div><div class="stat-sub"><?= (int) $month['count'] ?> receipt(s)</div></div>
  <div class="stat-card tone-red"><span class="stat-icon"><?= nav_icon('alert') ?></span><div class="stat-value is-money"><?= e(peso($totals['receivable'] ?? 0)) ?></div><div class="stat-label">Receivables (<?= e($term ? term_label($term) : '—') ?>)</div><div class="stat-sub"><?= (int) ($totals['with_balance'] ?? 0) ?> student(s) with a balance</div></div>
  <div class="stat-card tone-amber"><span class="stat-icon"><?= nav_icon('clearance') ?></span><div class="stat-value"><?= (int) ($totals['cleared'] ?? 0) ?></div><div class="stat-label">Students Cleared</div><div class="stat-sub">of <?= number_format($students) ?> active students &middot; <?= (int) $staff ?> treasury staff</div></div>
</div>

<div class="chart-grid">
  <div class="panel chart-panel chart-panel-wide">
    <div class="panel-header"><h2>Collections — Last 14 Days</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports')) ?>">Reports</a></div>
    <?php $series = $daily; require APP_PATH . '/Views/partials/bar_chart.php'; ?>
  </div>
  <div class="panel chart-panel">
    <div class="panel-header"><h2>This Month by Category</h2></div>
    <?php if (!$byCategory): ?>
      <div class="empty-state">No collections this month.</div>
    <?php else: ?>
      <div class="bar-list">
        <?php foreach ($byCategory as $r): $pct = $sumCat > 0 ? round((float) $r['total'] / $sumCat * 100) : 0; ?>
          <div class="bar-row"><div class="bar-top"><span><?= e($r['label']) ?></span><strong><?= e(peso($r['total'])) ?></strong></div><div class="progress"><span style="width:<?= (int) $pct ?>%"></span></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="two-col" style="margin-top:22px;">
  <div class="panel">
    <div class="panel-header"><h2>Recent Receipts</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/transactions')) ?>">View all</a></div>
    <?php if (!$recentPayments): ?>
      <div class="empty-state">No payments recorded yet.</div>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($recentPayments as $p): ?>
          <li>
            <span class="notif-icon"><?= nav_icon('receipt') ?></span>
            <div class="feed-main">
              <div class="feed-title"><a href="<?= e(url('admin/transactions/' . $p['payment_id'])) ?>" style="text-decoration:none;"><?= e($p['or_number']) ?></a><?= $p['status'] === 'void' ? ' <span class="badge badge-void">Void</span>' : '' ?></div>
              <div class="feed-sub"><?= e(student_name($p)) ?> &middot; <?= e(ph_datetime($p['paid_at'])) ?></div>
            </div>
            <div class="feed-amt <?= $p['status'] === 'void' ? 'amt-muted' : 'amt-ok' ?>"><?= e(peso($p['amount'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-header"><h2>Recent Activity</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/activity-logs')) ?>">All logs</a></div>
    <?php if (!$recentActivity): ?>
      <div class="empty-state">Nothing yet.</div>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($recentActivity as $a): ?>
          <li>
            <div class="feed-main">
              <div class="feed-title"><?= e(action_label($a['action'])) ?></div>
              <div class="feed-sub"><?= e($a['full_name']) ?> (<?= e($a['role']) ?>) &middot; <?= e(ph_datetime($a['created_at'])) ?></div>
              <?php if (!empty($a['details'])): ?><div class="feed-sub"><?= e(mb_strimwidth($a['details'], 0, 110, '…')) ?></div><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
