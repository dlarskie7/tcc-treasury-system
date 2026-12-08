<?php /** Variables: $panel, $student, $term, $terms, $summary, $outstanding, $lines, $charges, $payments, $clearance, $isTreasury. */
$bal = (float) $summary['balance'];
$sid = (int) $student['student_id'];
$tid = (int) $term['term_id'];
$eligible = $bal <= 0 && $summary['assessed'] > 0;
?>
<div class="panel">
  <div class="panel-header">
    <h2>Student Ledger</h2>
    <div class="header-actions">
      <a class="btn btn-outline btn-sm" href="<?= e(url($panel . '/balances?term=' . $tid)) ?>">&lsaquo; All balances</a>
      <a class="btn btn-pdf btn-sm" href="<?= e(url($panel . '/balances/' . $sid . '/statement?term=' . $tid)) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Statement of Account</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url($panel . '/balances/' . $sid . '/statement?download=1&term=' . $tid)) ?>">Download</a>
    </div>
  </div>
  <div class="student-card">
    <span class="avatar"><?= e(strtoupper(mb_substr($student['first_name'], 0, 1) . mb_substr($student['last_name'], 0, 1))) ?></span>
    <div style="flex:1;"><div class="sc-name"><?= e(student_name($student)) ?> <?= $student['account_status'] === 'active' ? '' : '<span class="badge badge-inactive">Inactive</span>' ?></div>
    <div class="sc-sub"><?= e($student['student_no']) ?> &middot; <?= e($student['course_code'] . ' — ' . $student['course_name']) ?> &middot; <?= e(year_label($student['year_level'])) ?></div></div>
    <?php if ($isTreasury): ?><a class="btn btn-primary btn-sm" href="<?= e(url('treasury/payments/new?student=' . $sid . '&term=' . $tid)) ?>"><?= nav_icon('payment') ?>Accept payment</a><?php endif; ?>
  </div>
  <?php $keep = []; require APP_PATH . '/Views/partials/term_picker.php'; ?>
  <div class="mini-figures" style="margin-top:16px;">
    <div class="mini-figure"><span>Previous balance</span><strong><?= e(peso($summary['previous'])) ?></strong></div>
    <div class="mini-figure"><span>Assessed</span><strong><?= e(peso($summary['assessed'])) ?></strong></div>
    <div class="mini-figure"><span>Discounts</span><strong><?= e(peso($summary['discount'])) ?></strong></div>
    <div class="mini-figure is-ok"><span>Payments</span><strong><?= e(peso($summary['paid'])) ?></strong></div>
    <div class="mini-figure <?= $bal > 0 ? 'is-due' : 'is-ok' ?>"><span><?= $bal < 0 ? 'Credit' : 'Balance' ?></span><strong><?= e(peso(abs($bal))) ?></strong></div>
  </div>
  <div class="clearance-status">
    <?php if ($clearance && $clearance['status'] === 'cleared'): ?>
      <span class="cs-icon ok"><?= nav_icon('clearance') ?></span><div><strong>Cleared</strong> <span class="muted small">— <?= e($clearance['control_no']) ?>, <?= e(ph_date($clearance['cleared_at'])) ?> by <?= e($clearance['cleared_by_name']) ?></span></div>
      <?php if ($isTreasury): ?><a class="btn btn-pdf btn-sm" href="<?= e(url('treasury/clearance/' . $clearance['clearance_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Certificate</a><?php endif; ?>
    <?php elseif ($clearance): ?>
      <span class="cs-icon bad"><?= nav_icon('alert') ?></span><div><strong>Clearance revoked</strong> <span class="muted small">— <?= e($clearance['revoke_reason']) ?></span></div>
    <?php else: ?>
      <span class="cs-icon no"><?= nav_icon('clearance') ?></span><div><strong><?= $eligible ? 'Eligible for clearance' : 'Not cleared' ?></strong> <span class="muted small">— <?= $eligible ? 'nothing is owed' : ($bal > 0 ? 'balance of ' . e(peso($bal)) . ' to settle' : 'term not assessed yet') ?></span></div>
    <?php endif; ?>
    <?php if ($isTreasury && $eligible && (!$clearance || $clearance['status'] !== 'cleared')): ?>
      <form method="POST" action="<?= e(url('treasury/clearance/issue')) ?>" style="margin-left:auto;">
        <?= csrf_field() ?><input type="hidden" name="student_id" value="<?= $sid ?>"><input type="hidden" name="term_id" value="<?= $tid ?>"><input type="hidden" name="back" value="ledger">
        <button class="btn btn-success btn-sm" type="submit">Issue clearance</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Charges &amp; Discounts — <?= e(term_label($term)) ?></h2>
    <?php if ($isTreasury): ?><button type="button" class="btn btn-primary btn-sm" data-open-modal="charge-modal">+ Add charge / discount</button><?php endif; ?>
  </div>
  <?php if (!$charges): ?>
    <div class="empty-state">Nothing has been assessed for this term.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Date</th><th>Particulars</th><th>Type</th><th>Added by</th><th class="num">Amount</th><?php if ($isTreasury): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($charges as $c): $off = $c['status'] !== 'active'; ?>
          <tr class="<?= $off ? 'row-void' : '' ?>">
            <td><?= e(ph_date($c['created_at'])) ?></td>
            <td><?= e($c['description']) ?><?php if ($off): ?><div class="cell-sub">Cancelled by <?= e($c['cancelled_by_name']) ?>: <?= e($c['cancel_reason']) ?></div><?php endif; ?></td>
            <td><?= $c['entry_type'] === 'discount' ? '<span class="badge badge-paid">Discount</span>' : '<span class="badge badge-pending">' . e($c['category'] ?? 'Charge') . '</span>' ?><?= $off ? ' <span class="badge badge-void">Cancelled</span>' : '' ?></td>
            <td><?= e($c['created_by_name']) ?></td>
            <td class="num amt"><?= $c['entry_type'] === 'discount' ? '(' . e(money_plain($c['amount'])) . ')' : e(money_plain($c['amount'])) ?></td>
            <?php if ($isTreasury): ?><td class="actions-cell"><?php if (!$off): ?><button type="button" class="btn btn-danger btn-sm" data-open-modal="cancel-modal" data-id="<?= (int) $c['charge_id'] ?>" data-name="<?= e($c['description']) ?>">Cancel</button><?php endif; ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header"><h2>Payments — <?= e(term_label($term)) ?></h2></div>
  <?php if (!$payments): ?>
    <div class="empty-state">No payments for this term.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Date</th><th>OR No.</th><th>Payment For</th><th>Mode</th><th>Received By</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr class="<?= $p['status'] === 'void' ? 'row-void' : '' ?>">
            <td><?= e(ph_datetime($p['paid_at'])) ?></td>
            <td><a href="<?= e(url($panel . '/transactions/' . $p['payment_id'])) ?>" style="font-weight:700;color:var(--navy);text-decoration:none;"><?= e($p['or_number']) ?></a><?= $p['status'] === 'void' ? ' <span class="badge badge-void">Void</span>' : '' ?></td>
            <td><?= e($p['fee_name'] ?: 'Account payment') ?></td>
            <td><?= e($p['payment_method']) ?><?= $p['reference_no'] ? '<div class="cell-sub">Ref. ' . e($p['reference_no']) . '</div>' : '' ?></td>
            <td><?= e($p['cashier_name']) ?></td>
            <td class="num amt"><?= e(money_plain($p['amount'])) ?></td>
            <td class="actions-cell"><a class="btn btn-pdf btn-sm" href="<?= e(url($panel . '/transactions/' . $p['payment_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>OR</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header"><h2>Running Statement</h2></div>
  <table class="data-table">
    <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th class="num">Charges</th><th class="num">Credits</th><th class="num">Balance</th></tr></thead>
    <tbody>
      <?php foreach ($lines as $l): ?>
        <tr<?= $l['kind'] === 'forward' ? ' class="row-void"' : '' ?>>
          <td><?= e($l['date'] ? ph_date($l['date']) : '') ?></td><td><?= e($l['ref']) ?></td><td><?= e($l['description']) ?></td>
          <td class="num"><?= $l['debit'] > 0 ? e(money_plain($l['debit'])) : '' ?></td>
          <td class="num amt-ok"><?= $l['credit'] > 0 ? e(money_plain($l['credit'])) : '' ?></td>
          <td class="num"><strong><?= e(money_plain($l['balance'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($isTreasury): ?>
<div class="modal-backdrop" id="charge-modal" hidden>
  <form class="modal-card" method="POST" action="<?= e(url('treasury/assessment/charge')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="student_id" value="<?= $sid ?>"><input type="hidden" name="term_id" value="<?= $tid ?>">
    <h3>Add charge / discount</h3>
    <p class="modal-sub"><?= e(student_name($student)) ?> &middot; <?= e(term_label($term)) ?></p>
    <div class="field"><label for="entry_type">Type</label>
      <select id="entry_type" name="entry_type"><option value="assessment">Charge (adds to the balance)</option><option value="discount">Discount / scholarship (reduces the balance)</option></select></div>
    <div class="field" id="fee-pick"><label for="fee_id">Fee type <span class="muted">(optional)</span></label>
      <select id="fee_id" name="fee_id"><option value="">— Other / custom —</option>
        <?php foreach ((new \App\Models\FeeType())->active() as $f): ?><option value="<?= (int) $f['fee_id'] ?>" data-amount="<?= e(number_format((float) $f['default_amount'], 2, '.', '')) ?>"><?= e($f['fee_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="c_description">Description</label><input type="text" id="c_description" name="description" maxlength="180" placeholder="e.g. Academic Scholarship, Lost ID replacement"></div>
    <div class="field"><label for="c_amount">Amount (₱)</label><input type="text" inputmode="decimal" id="c_amount" name="amount" required placeholder="0.00"></div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-modal>Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
  </form>
</div>
<div class="modal-backdrop" id="cancel-modal" hidden>
  <form class="modal-card" method="POST" id="cancel-form" action="">
    <?= csrf_field() ?>
    <h3>Cancel entry</h3>
    <p class="modal-sub" id="cancel-name"></p>
    <div class="field"><label for="cancel_reason">Reason</label><textarea id="cancel_reason" name="reason" rows="3" required minlength="5" maxlength="250"></textarea></div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-modal>Back</button><button type="submit" class="btn btn-danger">Cancel entry</button></div>
  </form>
</div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-open-modal="cancel-modal"]');
  if (!b) return;
  document.getElementById('cancel-form').action = <?= json_encode(url('treasury/assessment/charge/')) ?> + b.getAttribute('data-id') + '/cancel';
  document.getElementById('cancel-name').textContent = b.getAttribute('data-name');
});
(function () {
  var type = document.getElementById('entry_type'), fee = document.getElementById('fee_id'), amt = document.getElementById('c_amount'), desc = document.getElementById('c_description');
  if (!type) return;
  type.addEventListener('change', function () { document.getElementById('fee-pick').hidden = type.value === 'discount'; if (type.value === 'discount') fee.value = ''; });
  fee.addEventListener('change', function () { var o = fee.options[fee.selectedIndex]; if (o.dataset.amount && !amt.value) amt.value = o.dataset.amount; if (o.value && !desc.value) desc.value = o.text; });
})();
</script>
<?php endif; ?>
