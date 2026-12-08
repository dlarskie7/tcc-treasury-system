<?php /** Variables: $payments, $total. */ ?>
<div class="panel">
  <div class="panel-header">
    <h2>Payment History</h2>
    <div class="header-actions">
      <a class="btn btn-pdf btn-sm" href="<?= e(url('student/payments/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View PDF</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url('student/payments/pdf?download=1')) ?>">Download</a>
    </div>
  </div>
  <?php if (!$payments): ?>
    <div class="empty-state">No payments have been recorded for you yet.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Date</th><th>OR No.</th><th>Term</th><th>Payment For</th><th>Mode</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr class="<?= $p['status'] === 'void' ? 'row-void' : '' ?>">
            <td><?= e(ph_date($p['paid_at'])) ?></td>
            <td><strong><?= e($p['or_number']) ?></strong></td>
            <td><?= e(term_label($p)) ?></td>
            <td><?= e($p['fee_name'] ?: 'Account payment') ?></td>
            <td><?= e($p['payment_method']) ?><?= $p['reference_no'] ? '<div class="cell-sub">Ref. ' . e($p['reference_no']) . '</div>' : '' ?></td>
            <td><?= $p['status'] === 'void' ? '<span class="badge badge-void">Void</span>' : '<span class="badge badge-posted">Posted</span>' ?></td>
            <td class="num amt"><?= e(money_plain($p['amount'])) ?></td>
            <td class="actions-cell"><a class="btn btn-pdf btn-sm" href="<?= e(url('student/payments/' . $p['payment_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Receipt</a></td>
          </tr>
        <?php endforeach; ?>
        <tr class="row-total"><td colspan="6">Total paid (posted receipts)</td><td class="num"><?= e(money_plain($total)) ?></td><td></td></tr>
      </tbody>
    </table>
  <?php endif; ?>
</div>
