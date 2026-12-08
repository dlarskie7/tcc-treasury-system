<?php /** Variables: $student, $term, $terms, $summary, $lines, $charges (active only). */
$bal = (float) $summary['balance'];
?>
<div class="panel">
  <div class="panel-header">
    <h2>Statement of Account</h2>
    <div class="header-actions">
      <a class="btn btn-pdf btn-sm" href="<?= e(url('student/statement/pdf?term=' . $term['term_id'])) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View PDF</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url('student/statement/pdf?download=1&term=' . $term['term_id'])) ?>">Download</a>
    </div>
  </div>
  <?php $keep = []; require APP_PATH . '/Views/partials/term_picker.php'; ?>
  <div class="mini-figures" style="margin-top:16px;">
    <div class="mini-figure"><span>Previous balance</span><strong><?= e(peso($summary['previous'])) ?></strong></div>
    <div class="mini-figure"><span>Assessed</span><strong><?= e(peso($summary['assessed'])) ?></strong></div>
    <div class="mini-figure"><span>Discounts</span><strong><?= e(peso($summary['discount'])) ?></strong></div>
    <div class="mini-figure is-ok"><span>Payments</span><strong><?= e(peso($summary['paid'])) ?></strong></div>
    <div class="mini-figure <?= $bal > 0 ? 'is-due' : 'is-ok' ?>"><span><?= $bal < 0 ? 'Credit' : 'Balance' ?></span><strong><?= e(peso(abs($bal))) ?></strong></div>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Fees Assessed — <?= e(term_label($term)) ?></h2></div>
  <?php if (!$charges): ?>
    <div class="empty-state">No fees have been assessed for this term yet.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Particulars</th><th>Category</th><th class="num">Amount</th></tr></thead>
      <tbody>
        <?php foreach ($charges as $c): ?>
          <tr>
            <td><?= $c['entry_type'] === 'discount' ? 'Less: ' : '' ?><?= e($c['description']) ?></td>
            <td><?= e($c['entry_type'] === 'discount' ? 'Discount' : ($c['category'] ?? 'Other')) ?></td>
            <td class="num <?= $c['entry_type'] === 'discount' ? 'amt-ok' : '' ?>"><?= $c['entry_type'] === 'discount' ? '(' . e(money_plain($c['amount'])) . ')' : e(money_plain($c['amount'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="row-total"><td colspan="2">Net assessed for the term</td><td class="num"><?= e(money_plain($summary['assessed'] - $summary['discount'])) ?></td></tr>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-header"><h2>Transaction History</h2></div>
  <table class="data-table">
    <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th class="num">Charges</th><th class="num">Credits</th><th class="num">Balance</th></tr></thead>
    <tbody>
      <?php foreach ($lines as $l): ?>
        <tr<?= $l['kind'] === 'forward' ? ' class="row-void"' : '' ?>>
          <td><?= e($l['date'] ? ph_date($l['date']) : '') ?></td>
          <td><?= e($l['ref']) ?></td>
          <td><?= e($l['description']) ?></td>
          <td class="num"><?= $l['debit'] > 0 ? e(money_plain($l['debit'])) : '' ?></td>
          <td class="num amt-ok"><?= $l['credit'] > 0 ? e(money_plain($l['credit'])) : '' ?></td>
          <td class="num"><strong><?= e(money_plain($l['balance'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="note">Voided receipts are not counted. If a payment you made is missing, present your Official Receipt at the Treasury Office.</p>
</div>
