<?php /** Variables: $term, $todayAll, $todayMine, $month, $totals, $eligible, $daily, $recent, $topDebtors, $announcements. */ ?>
<div class="quick-actions">
  <a class="quick-action" href="<?= e(url('treasury/payments/new')) ?>"><?= nav_icon('payment') ?>Accept Payment</a>
  <a class="quick-action" href="<?= e(url('treasury/assessment')) ?>"><?= nav_icon('assessment') ?>Fee Assessment</a>
  <a class="quick-action" href="<?= e(url('treasury/clearance')) ?>"><?= nav_icon('clearance') ?>Clearance Verification</a>
  <a class="quick-action" href="<?= e(url('treasury/reports')) ?>"><?= nav_icon('reports') ?>Financial Reports</a>
</div>

<div class="stat-grid">
  <div class="stat-card tone-green">
    <span class="stat-icon"><?= nav_icon('wallet') ?></span>
    <div class="stat-value is-money"><?= e(peso($todayAll['total'])) ?></div>
    <div class="stat-label">Collected Today</div>
    <div class="stat-sub"><?= (int) $todayAll['count'] ?> receipt(s) &middot; mine: <?= e(peso($todayMine['total'])) ?></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon"><?= nav_icon('trend') ?></span>
    <div class="stat-value is-money"><?= e(peso($month['total'])) ?></div>
    <div class="stat-label">Collected This Month</div>
    <div class="stat-sub"><?= (int) $month['count'] ?> receipt(s)</div>
  </div>
  <div class="stat-card tone-red">
    <span class="stat-icon"><?= nav_icon('alert') ?></span>
    <div class="stat-value is-money"><?= e(peso($totals['receivable'] ?? 0)) ?></div>
    <div class="stat-label">Receivables (<?= e($term ? term_label($term) : '—') ?>)</div>
    <div class="stat-sub"><?= (int) ($totals['with_balance'] ?? 0) ?> student(s) with a balance</div>
  </div>
  <div class="stat-card tone-amber">
    <span class="stat-icon"><?= nav_icon('clearance') ?></span>
    <div class="stat-value"><?= (int) $eligible ?></div>
    <div class="stat-label">Ready to Clear</div>
    <div class="stat-sub"><?= (int) ($totals['cleared'] ?? 0) ?> already cleared this term</div>
  </div>
</div>

<div class="chart-grid">
  <div class="panel chart-panel chart-panel-wide">
    <div class="panel-header"><h2>Collections — Last 14 Days</h2></div>
    <?php $series = $daily; require APP_PATH . '/Views/partials/bar_chart.php'; ?>
  </div>
  <div class="panel chart-panel">
    <div class="panel-header"><h2>Highest Balances</h2><a class="btn btn-outline btn-sm" href="<?= e(url('treasury/balances?standing=with_balance&sort=balance')) ?>">All</a></div>
    <?php if (!$topDebtors): ?>
      <div class="empty-state">Nobody owes anything for this term.</div>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($topDebtors as $d): ?>
          <li>
            <div class="feed-main">
              <div class="feed-title"><a href="<?= e(url('treasury/balances/' . $d['student_id'])) ?>" style="text-decoration:none;"><?= e(student_name($d)) ?></a></div>
              <div class="feed-sub"><?= e($d['student_no']) ?> &middot; <?= e($d['course_code']) ?> <?= (int) $d['year_level'] ?></div>
            </div>
            <div class="feed-amt amt-due"><?= e(peso($d['balance'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<div class="two-col" style="margin-top:22px;">
  <div class="panel">
    <div class="panel-header"><h2>Recent Receipts</h2><a class="btn btn-outline btn-sm" href="<?= e(url('treasury/transactions')) ?>">View all</a></div>
    <?php if (!$recent): ?>
      <div class="empty-state">No payments recorded yet.</div>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($recent as $p): ?>
          <li>
            <span class="notif-icon"><?= nav_icon('receipt') ?></span>
            <div class="feed-main">
              <div class="feed-title"><a href="<?= e(url('treasury/transactions/' . $p['payment_id'])) ?>" style="text-decoration:none;"><?= e($p['or_number']) ?></a><?= $p['status'] === 'void' ? ' <span class="badge badge-void">Void</span>' : '' ?></div>
              <div class="feed-sub"><?= e(student_name($p)) ?> &middot; <?= e(ph_datetime($p['paid_at'])) ?></div>
            </div>
            <div class="feed-amt <?= $p['status'] === 'void' ? 'amt-muted' : 'amt-ok' ?>"><?= e(peso($p['amount'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Announcements</h2><a class="btn btn-outline btn-sm" href="<?= e(url('treasury/announcements')) ?>">Manage</a></div>
    <?php if (!$announcements): ?>
      <div class="empty-state">No announcements.</div>
    <?php else: foreach ($announcements as $a): ?>
      <div class="announcement-item">
        <div class="announcement-title"><?= e($a['title']) ?></div>
        <div class="announcement-meta"><?= e($a['author']) ?> &middot; <?= e(ph_datetime($a['created_at'])) ?></div>
        <div class="announcement-body"><?= nl2br(e(mb_strimwidth($a['body'], 0, 220, '…'))) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
