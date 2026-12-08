<?php /** Variables: $panel, $p, $after, $canVoid. */
$base = $panel . '/transactions';
$bal = (float) $after['balance'];
?>
<div class="two-col">
  <div class="panel">
    <div class="panel-header">
      <h2>Official Receipt <?= e($p['or_number']) ?> <?= $p['status'] === 'void' ? '<span class="badge badge-void">Void</span>' : '<span class="badge badge-posted">Posted</span>' ?></h2>
      <div class="header-actions">
        <a class="btn btn-pdf btn-sm" href="<?= e(url($base . '/' . $p['payment_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View / Print</a>
        <a class="btn btn-outline btn-sm" href="<?= e(url($base . '/' . $p['payment_id'] . '/pdf?download=1')) ?>">Download</a>
      </div>
    </div>
    <dl class="kv">
      <dt>Amount</dt><dd><strong style="font-size:18px;"><?= e(peso($p['amount'])) ?></strong></dd>
      <dt>Date &amp; time</dt><dd><?= e(ph_datetime($p['paid_at'])) ?></dd>
      <dt>Student</dt><dd><a href="<?= e(url($panel . '/balances/' . $p['student_id'])) ?>"><?= e(student_name($p)) ?></a> &middot; <?= e($p['student_no']) ?> &middot; <?= e($p['course_code']) ?> <?= (int) $p['year_level'] ?></dd>
      <dt>Term</dt><dd><?= e(term_label($p)) ?></dd>
      <dt>Payment for</dt><dd><?= e($p['fee_name'] ?: 'Account balance (general payment)') ?></dd>
      <dt>Mode</dt><dd><?= e($p['payment_method']) ?><?= $p['reference_no'] ? ' &middot; Ref. ' . e($p['reference_no']) : '' ?></dd>
      <dt>Received by</dt><dd><?= e($p['cashier_name']) ?></dd>
      <?php if ($p['remarks']): ?><dt>Remarks</dt><dd><?= e($p['remarks']) ?></dd><?php endif; ?>
      <?php if ($p['status'] === 'void'): ?>
        <dt>Voided</dt><dd><?= e(ph_datetime($p['voided_at'])) ?> by <?= e($p['voided_by_name']) ?></dd>
        <dt>Void reason</dt><dd><?= e($p['void_reason']) ?></dd>
      <?php endif; ?>
    </dl>
  </div>

  <div>
    <div class="panel">
      <div class="panel-header"><h2>Student's account now</h2></div>
      <div class="mini-figures">
        <div class="mini-figure"><span>Assessed</span><strong><?= e(peso($after['assessed'])) ?></strong></div>
        <div class="mini-figure"><span>Discounts</span><strong><?= e(peso($after['discount'])) ?></strong></div>
        <div class="mini-figure is-ok"><span>Paid</span><strong><?= e(peso($after['paid'])) ?></strong></div>
        <div class="mini-figure <?= $bal > 0 ? 'is-due' : 'is-ok' ?>"><span>Balance</span><strong><?= e(peso($bal)) ?></strong></div>
      </div>
      <a class="btn btn-outline btn-sm" href="<?= e(url($panel . '/balances/' . $p['student_id'] . '?term=' . $p['term_id'])) ?>">Open student ledger</a>
    </div>

    <?php if ($canVoid): ?>
    <div class="panel">
      <div class="panel-header"><h2>Void this receipt</h2></div>
      <p class="page-hint">Use only for a mistake (wrong amount or student). The receipt stays in the records marked VOID, and the student's balance is restored. This cannot be undone.</p>
      <button type="button" class="btn btn-danger" data-open-modal="void-modal">Void receipt…</button>
    </div>
    <div class="modal-backdrop" id="void-modal" hidden>
      <form class="modal-card" method="POST" action="<?= e(url('treasury/transactions/' . $p['payment_id'] . '/void')) ?>">
        <?= csrf_field() ?>
        <h3>Void <?= e($p['or_number']) ?></h3>
        <p class="modal-sub"><?= e(peso($p['amount'])) ?> &middot; <?= e(student_name($p)) ?></p>
        <div class="field"><label for="void_reason">Reason</label><textarea id="void_reason" name="reason" rows="3" required minlength="5" maxlength="250" placeholder="e.g. Wrong amount encoded"></textarea></div>
        <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-modal>Cancel</button><button type="submit" class="btn btn-danger">Void receipt</button></div>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
