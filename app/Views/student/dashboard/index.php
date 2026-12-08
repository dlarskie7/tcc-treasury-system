<?php
/** Variables: $student, $term, $summary, $outstanding, $clearance, $payments, $announcements. */
$bal = $summary ? (float) $summary['balance'] : 0.0;
$gross = $summary ? $summary['previous'] + $summary['assessed'] - $summary['discount'] : 0.0;
$pct = $gross > 0 ? max(0, min(100, round($summary['paid'] / $gross * 100))) : 0;
$assessed = $summary && $summary['assessed'] > 0;
$clear = $assessed && $bal <= 0;
?>
<div class="balance-hero">
  <div class="balance-card<?= $clear ? ' is-clear' : '' ?>">
    <div class="bc-label"><?= e($term ? term_label($term) : 'No term') ?> &middot; Remaining Balance</div>
    <div class="bc-amount"><?= e(peso(max(0, $bal))) ?></div>
    <div class="bc-note">
      <?php if (!$assessed && $bal <= 0): ?>
        Your fees for this term have not been assessed yet by the Treasury Office.
      <?php elseif ($bal > 0): ?>
        Please settle this at the Treasury Office. Pay before the deadline to avoid a hold on your clearance.
      <?php elseif ($bal < 0): ?>
        You have an overpayment of <?= e(peso(abs($bal))) ?> — it will be credited to your next assessment.
      <?php else: ?>
        You are fully paid. Thank you!
      <?php endif; ?>
    </div>
    <?php if ($summary): ?>
    <div class="bc-row">
      <?php if ($summary['previous'] != 0): ?><div><span>Previous balance</span><strong><?= e(peso($summary['previous'])) ?></strong></div><?php endif; ?>
      <div><span>Assessed</span><strong><?= e(peso($summary['assessed'])) ?></strong></div>
      <div><span>Discounts</span><strong><?= e(peso($summary['discount'])) ?></strong></div>
      <div><span>Paid</span><strong><?= e(peso($summary['paid'])) ?></strong></div>
    </div>
    <?php endif; ?>
  </div>

  <div class="panel" style="margin-bottom:0;">
    <div class="panel-header"><h2>Payment Progress</h2></div>
    <div class="progress" role="progressbar" aria-valuenow="<?= (int) $pct ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= (int) $pct ?>%"></span></div>
    <p class="note" style="margin-top:8px;"><?= (int) $pct ?>% of your account paid</p>

    <div class="clearance-status" style="margin-top:16px;">
      <?php if ($clearance && $clearance['status'] === 'cleared'): ?>
        <span class="cs-icon ok"><?= nav_icon('clearance') ?></span>
        <div><strong>Cleared</strong><div class="small muted">Control No. <?= e($clearance['control_no']) ?> &middot; <?= e(ph_date($clearance['cleared_at'])) ?></div>
          <a class="btn btn-pdf btn-sm" style="margin-top:8px;" href="<?= e(url('student/clearance/' . $clearance['clearance_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Clearance PDF</a></div>
      <?php elseif ($clearance && $clearance['status'] === 'revoked'): ?>
        <span class="cs-icon bad"><?= nav_icon('alert') ?></span>
        <div><strong>Clearance revoked</strong><div class="small muted"><?= e($clearance['revoke_reason']) ?></div></div>
      <?php elseif ($clear): ?>
        <span class="cs-icon no"><?= nav_icon('clearance') ?></span>
        <div><strong>Eligible for clearance</strong><div class="small muted">You owe nothing. Ask the Treasury Office to verify and issue your clearance.</div></div>
      <?php else: ?>
        <span class="cs-icon no"><?= nav_icon('clearance') ?></span>
        <div><strong>Not yet cleared</strong><div class="small muted">Clearance is issued once your balance is fully paid.</div></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="quick-actions">
  <a class="quick-action" href="<?= e(url('student/statement')) ?>"><?= nav_icon('ledger') ?>Statement of Account</a>
  <a class="quick-action" href="<?= e(url('student/payments')) ?>"><?= nav_icon('receipt') ?>Payment History</a>
  <a class="quick-action" href="<?= e(url('student/clearance')) ?>"><?= nav_icon('clearance') ?>Clearance</a>
  <a class="quick-action" href="<?= e(url('student/statement/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Download Statement (PDF)</a>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-header"><h2>My Account</h2></div>
    <dl class="kv">
      <dt>Student No.</dt><dd><?= e($student['student_no']) ?></dd>
      <dt>Name</dt><dd><?= e(student_name($student)) ?></dd>
      <dt>Course</dt><dd><?= e($student['course_code'] . ' — ' . $student['course_name']) ?></dd>
      <dt>Year Level</dt><dd><?= e(year_label($student['year_level'])) ?></dd>
    </dl>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Latest Payments</h2><a class="btn btn-outline btn-sm" href="<?= e(url('student/payments')) ?>">View all</a></div>
    <?php if (!$payments): ?>
      <div class="empty-state">No payments recorded yet.</div>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($payments as $p): ?>
          <li>
            <span class="notif-icon"><?= nav_icon('receipt') ?></span>
            <div class="feed-main">
              <div class="feed-title"><?= e($p['or_number']) ?><?= $p['status'] === 'void' ? ' <span class="badge badge-void">Void</span>' : '' ?></div>
              <div class="feed-sub"><?= e(ph_date($p['paid_at'])) ?> &middot; <?= e($p['fee_name'] ?: 'Account payment') ?> &middot; <?= e($p['payment_method']) ?></div>
            </div>
            <div class="feed-amt <?= $p['status'] === 'void' ? 'amt-muted' : 'amt-ok' ?>"><?= e(peso($p['amount'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php if ($announcements): ?>
<div class="panel">
  <div class="panel-header"><h2>Announcements</h2></div>
  <?php foreach ($announcements as $a): ?>
    <div class="announcement-item">
      <div class="announcement-title"><?= e($a['title']) ?></div>
      <div class="announcement-meta"><?= e($a['author']) ?> &middot; <?= e(ph_datetime($a['created_at'])) ?></div>
      <div class="announcement-body"><?= nl2br(e($a['body'])) ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
