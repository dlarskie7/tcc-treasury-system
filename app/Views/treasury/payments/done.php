<?php /** Variables: $p (payment), $after (balance summary after it). */
$bal = (float) $after['balance'];
?>
<div class="panel" style="max-width:640px;margin:0 auto;">
  <div class="success-box">
    <div class="big-check"><?= nav_icon('check') ?></div>
    <h2>Payment recorded</h2>
    <div class="muted"><?= e(student_name($p)) ?> &middot; <?= e($p['student_no']) ?></div>
    <div class="or-big"><?= e($p['or_number']) ?></div>
    <div style="font-size:30px;font-weight:700;color:var(--navy);"><?= e(peso($p['amount'])) ?></div>
    <div class="muted small" style="margin-top:6px;"><?= e($p['payment_method']) ?><?= $p['reference_no'] ? ' · Ref. ' . e($p['reference_no']) : '' ?> &middot; <?= e(term_label($p)) ?></div>
    <div class="mini-figures" style="margin:20px 0 6px;text-align:left;">
      <div class="mini-figure"><span>Total paid (term)</span><strong><?= e(peso($after['paid'])) ?></strong></div>
      <div class="mini-figure <?= $bal > 0 ? 'is-due' : 'is-ok' ?>"><span><?= $bal < 0 ? 'Credit' : 'Remaining balance' ?></span><strong><?= e(peso(abs($bal))) ?></strong></div>
    </div>
    <?php if ($bal <= 0 && $after['assessed'] > 0): ?>
      <div class="alert alert-success" style="text-align:left;">The account is now fully paid. You can verify and <a href="<?= e(url('treasury/clearance?term=' . $p['term_id'])) ?>" style="font-weight:700;">issue the clearance</a>.</div>
    <?php endif; ?>
    <div class="form-actions" style="justify-content:center;margin-top:18px;">
      <a class="btn btn-primary" href="<?= e(url('treasury/transactions/' . $p['payment_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View / Print Receipt (PDF)</a>
      <a class="btn btn-outline" href="<?= e(url('treasury/transactions/' . $p['payment_id'] . '/pdf?download=1')) ?>">Download</a>
      <a class="btn btn-success" href="<?= e(url('treasury/payments/new')) ?>">Next student</a>
    </div>
  </div>
</div>
