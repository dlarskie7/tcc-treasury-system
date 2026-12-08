<?php
/** Variables: $q, $results, $student (null until chosen), and when chosen: $term, $terms, $summary, $fees, $methods, $recent. */
$sid = $student['student_id'] ?? 0;
?>
<div class="counter">
  <div>
    <div class="panel">
      <div class="panel-header"><h2>1. Find the student</h2></div>
      <form method="GET" action="<?= e(url('treasury/payments/new')) ?>" class="toolbar" style="margin-bottom:0;">
        <div class="field grow">
          <label for="q">Student No. or name</label>
          <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. 2023-00105 or Dela Cruz" autofocus autocomplete="off">
        </div>
        <button class="btn btn-primary" type="submit" style="height:40px;"><?= nav_icon('search') ?>Search</button>
      </form>
      <?php if ($q !== '' && !$results): ?>
        <div class="empty-state" style="padding:22px 10px;">No student found for “<?= e($q) ?>”.</div>
      <?php elseif ($results): ?>
        <ul class="search-results">
          <?php foreach ($results as $r): ?>
            <li><a href="<?= e(url('treasury/payments/new?student=' . $r['student_id'])) ?>">
              <span><span class="sr-name"><?= e(student_name($r)) ?></span><br><span class="sr-sub"><?= e($r['student_no']) ?> &middot; <?= e($r['course_code']) ?> &middot; <?= e(year_label($r['year_level'])) ?></span></span>
              <span class="btn btn-outline btn-sm">Select</span>
            </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <?php if ($student): ?>
    <div class="panel">
      <div class="panel-header"><h2>Account — <?= e(term_label($term)) ?></h2>
        <a class="btn btn-outline btn-sm" href="<?= e(url('treasury/balances/' . $sid . '?term=' . $term['term_id'])) ?>">Full ledger</a></div>
      <div class="student-card">
        <span class="avatar"><?= e(strtoupper(mb_substr($student['first_name'], 0, 1) . mb_substr($student['last_name'], 0, 1))) ?></span>
        <div><div class="sc-name"><?= e(student_name($student)) ?></div>
        <div class="sc-sub"><?= e($student['student_no']) ?> &middot; <?= e($student['course_code']) ?> &middot; <?= e(year_label($student['year_level'])) ?></div></div>
      </div>
      <?php $bal = (float) $summary['balance']; ?>
      <div class="mini-figures">
        <div class="mini-figure"><span>Previous</span><strong><?= e(peso($summary['previous'])) ?></strong></div>
        <div class="mini-figure"><span>Assessed</span><strong><?= e(peso($summary['assessed'])) ?></strong></div>
        <div class="mini-figure"><span>Discounts</span><strong><?= e(peso($summary['discount'])) ?></strong></div>
        <div class="mini-figure is-ok"><span>Paid</span><strong><?= e(peso($summary['paid'])) ?></strong></div>
        <div class="mini-figure <?= $bal > 0 ? 'is-due' : 'is-ok' ?>"><span>Balance</span><strong><?= e(peso($bal)) ?></strong></div>
      </div>
      <?php if ($student['account_status'] !== 'active'): ?><div class="alert alert-error">This student account is <strong>inactive</strong>. Payments cannot be accepted until the administrator re-activates it.</div><?php endif; ?>
      <?php if ($summary['assessed'] == 0 && $summary['previous'] <= 0): ?><div class="alert alert-warning">No fees are assessed for this term yet. <a href="<?= e(url('treasury/assessment')) ?>">Assess fees first</a> or accept an advance payment.</div><?php endif; ?>
      <?php if ($recent): ?>
        <h3 style="font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin:6px 0 4px;">Latest receipts this term</h3>
        <ul class="feed">
          <?php foreach ($recent as $p): ?>
            <li><div class="feed-main"><div class="feed-title"><?= e($p['or_number']) ?><?= $p['status'] === 'void' ? ' <span class="badge badge-void">Void</span>' : '' ?></div>
              <div class="feed-sub"><?= e(ph_datetime($p['paid_at'])) ?> &middot; <?= e($p['payment_method']) ?></div></div>
              <div class="feed-amt <?= $p['status'] === 'void' ? 'amt-muted' : '' ?>"><?= e(peso($p['amount'])) ?></div></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <div>
    <div class="panel">
      <div class="panel-header"><h2>2. Record the payment</h2></div>
      <?php if (!$student): ?>
        <div class="empty-state">Search and select a student to continue.</div>
      <?php else: ?>
      <form method="POST" action="<?= e(url('treasury/payments')) ?>" id="payment-form" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="student_id" value="<?= (int) $sid ?>">
        <div class="field">
          <label for="term_id">For term</label>
          <select id="term_id" name="term_id" onchange="location.href='<?= e(url('treasury/payments/new')) ?>?student=<?= (int) $sid ?>&term='+this.value">
            <?php foreach ($terms as $t): ?><option value="<?= (int) $t['term_id'] ?>"<?= (int) $t['term_id'] === (int) $term['term_id'] ? ' selected' : '' ?>><?= e(term_label($t)) ?><?= $t['is_current'] ? ' (current)' : '' ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="amount">Amount received (₱)</label>
          <input class="amount-input" type="text" inputmode="decimal" id="amount" name="amount" required placeholder="0.00" value="<?= e(old('amount')) ?>">
          <div class="quick-amounts">
            <?php if ($bal > 0): ?><button type="button" class="chip" data-amount="<?= e(number_format($bal, 2, '.', '')) ?>">Full balance <?= e(peso($bal)) ?></button><?php endif; ?>
            <?php if ($bal > 0): ?><button type="button" class="chip" data-amount="<?= e(number_format(round($bal / 2, 2), 2, '.', '')) ?>">Half</button><?php endif; ?>
            <?php foreach ([500, 1000, 2000] as $q): ?><button type="button" class="chip" data-amount="<?= $q ?>.00">₱<?= number_format($q) ?></button><?php endforeach; ?>
          </div>
        </div>
        <div class="field">
          <label for="fee_id">Payment for</label>
          <select id="fee_id" name="fee_id">
            <option value="">Account balance (general payment)</option>
            <?php foreach ($fees as $f): ?><option value="<?= (int) $f['fee_id'] ?>"<?= (int) old('fee_id') === (int) $f['fee_id'] ? ' selected' : '' ?>><?= e($f['fee_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Mode of payment</label>
          <div class="method-grid">
            <?php foreach ($methods as $i => $m): ?>
              <label><input type="radio" name="payment_method" value="<?= e($m) ?>"<?= (old('payment_method', 'Cash') === $m) ? ' checked' : '' ?>><span><?= e($m) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="field" id="ref-field" hidden>
          <label for="reference_no">Reference / transaction no.</label>
          <input type="text" id="reference_no" name="reference_no" maxlength="60" value="<?= e(old('reference_no')) ?>" placeholder="GCash ref., bank slip or check no.">
        </div>
        <div class="field">
          <label for="remarks">Remarks <span class="muted">(optional)</span></label>
          <input type="text" id="remarks" name="remarks" maxlength="250" value="<?= e(old('remarks')) ?>">
        </div>
        <div class="field" id="over-field" hidden>
          <label class="check-item"><input type="checkbox" name="confirm_over" value="1"> Accept the overpayment (amount is more than the balance)</label>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;" <?= $student['account_status'] !== 'active' ? 'disabled' : '' ?>><?= nav_icon('receipt') ?>Record Payment &amp; Issue Receipt</button>
        <p class="note">An Official Receipt number is generated automatically. A mistake is corrected by voiding the receipt (with a reason) — it can never be deleted.</p>
      </form>
      <script>
      (function () {
        var bal = <?= json_encode(max(0, $bal)) ?>;
        var amount = document.getElementById('amount'), over = document.getElementById('over-field');
        var refField = document.getElementById('ref-field'), ref = document.getElementById('reference_no');
        function check() {
          var v = parseFloat(String(amount.value).replace(/,/g, ''));
          over.hidden = !(v > bal + 0.001);
        }
        function method() {
          var m = document.querySelector('input[name=payment_method]:checked');
          var cash = !m || m.value === 'Cash';
          refField.hidden = cash; ref.required = !cash;
        }
        amount.addEventListener('input', check);
        document.querySelectorAll('[data-amount]').forEach(function (b) { b.addEventListener('click', function () { amount.value = b.getAttribute('data-amount'); check(); amount.focus(); }); });
        document.querySelectorAll('input[name=payment_method]').forEach(function (r) { r.addEventListener('change', method); });
        check(); method();
      })();
      </script>
      <?php endif; ?>
    </div>
  </div>
</div>
