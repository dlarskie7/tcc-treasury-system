<?php /** Variables: $panel, $filters, $rows, $summary, $page, $pages, $terms, $cashiers, $methods. */
$base = $panel . '/transactions';
$f = $filters;
$qs = http_build_query($f);
?>
<div class="stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
  <div class="stat-card tone-green"><span class="stat-icon"><?= nav_icon('wallet') ?></span><div class="stat-value is-money"><?= e(peso($summary['total'])) ?></div><div class="stat-label">Total collected (posted)</div><div class="stat-sub">for the filters below</div></div>
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('receipt') ?></span><div class="stat-value"><?= number_format($summary['count']) ?></div><div class="stat-label">Official receipts</div></div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Transactions</h2>
    <div class="header-actions">
      <?php if ($panel === 'treasury'): ?><a class="btn btn-primary btn-sm" href="<?= e(url('treasury/payments/new')) ?>"><?= nav_icon('payment') ?>Accept Payment</a><?php endif; ?>
      <a class="btn btn-pdf btn-sm" href="<?= e(url($base . '/pdf' . ($qs ? '?' . $qs : ''))) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View PDF</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url($base . '/pdf?' . $qs . ($qs ? '&' : '') . 'download=1')) ?>">Download</a>
    </div>
  </div>
  <form method="GET" class="toolbar">
    <div class="field grow"><label for="q">Search</label><input type="search" id="q" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="OR no., reference, student no. or name"></div>
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <div class="field"><label for="method">Mode</label><select id="method" name="method"><option value="">All</option><?php foreach ($methods as $m): ?><option<?= ($f['method'] ?? '') === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><option value="posted"<?= ($f['status'] ?? '') === 'posted' ? ' selected' : '' ?>>Posted</option><option value="void"<?= ($f['status'] ?? '') === 'void' ? ' selected' : '' ?>>Voided</option></select></div>
    <div class="field"><label for="term_id">Term</label><select id="term_id" name="term_id"><option value="">All</option><?php foreach ($terms as $t): ?><option value="<?= (int) $t['term_id'] ?>"<?= (int) ($f['term_id'] ?? 0) === (int) $t['term_id'] ? ' selected' : '' ?>><?= e(term_label($t)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="cashier">Received by</label><select id="cashier" name="cashier"><option value="">All</option><?php foreach ($cashiers as $c): ?><option value="<?= (int) $c['user_id'] ?>"<?= (int) ($f['cashier'] ?? 0) === (int) $c['user_id'] ? ' selected' : '' ?>><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="toolbar-actions"><button class="btn btn-primary" type="submit" style="height:40px;">Filter</button><a class="btn btn-outline" style="height:40px;" href="<?= e(url($base)) ?>">Reset</a></div>
  </form>

  <?php if (!$rows): ?>
    <div class="empty-state">No transactions match these filters.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Date</th><th>OR No.</th><th>Student</th><th>Payment For</th><th>Mode</th><th>Received By</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $p): ?>
          <tr class="<?= $p['status'] === 'void' ? 'row-void' : '' ?>">
            <td><?= e(ph_datetime($p['paid_at'])) ?></td>
            <td><a href="<?= e(url($base . '/' . $p['payment_id'])) ?>" style="font-weight:700;color:var(--navy);text-decoration:none;"><?= e($p['or_number']) ?></a></td>
            <td><?= e(student_name($p)) ?><div class="cell-sub"><?= e($p['student_no']) ?> &middot; <?= e($p['course_code']) ?></div></td>
            <td><?= e($p['fee_name'] ?: 'Account payment') ?><div class="cell-sub"><?= e(term_label($p)) ?></div></td>
            <td><?= e($p['payment_method']) ?><?= $p['reference_no'] ? '<div class="cell-sub">Ref. ' . e($p['reference_no']) . '</div>' : '' ?></td>
            <td><?= e($p['cashier_name']) ?></td>
            <td><?= $p['status'] === 'void' ? '<span class="badge badge-void">Void</span>' : '<span class="badge badge-posted">Posted</span>' ?></td>
            <td class="num amt"><strong><?= e(money_plain($p['amount'])) ?></strong></td>
            <td class="actions-cell"><a class="btn btn-pdf btn-sm" href="<?= e(url($base . '/' . $p['payment_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>OR</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= pager($page, $pages, $f, $base) ?>
  <?php endif; ?>
</div>
