<?php /** Variables: $rows (each: term, summary, clearance). */ ?>
<div class="panel">
  <div class="panel-header"><h2>Treasury Clearance</h2></div>
  <p class="page-hint">You are cleared by the Treasury Office for a term once your balance is fully paid and the office verifies it. Your clearance is also printed as a certificate.</p>
  <?php if (!$rows): ?>
    <div class="empty-state">No terms to show yet.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Term</th><th class="num">Balance</th><th>Status</th><th>Control No.</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $c = $r['clearance']; $bal = (float) $r['summary']['balance']; ?>
          <tr>
            <td><strong><?= e(term_label($r['term'])) ?></strong><?= $r['term']['is_current'] ? ' <span class="badge badge-pending">Current</span>' : '' ?></td>
            <td class="num <?= $bal > 0 ? 'amt-due' : 'amt-ok' ?>"><?= e(peso(max(0, $bal))) ?></td>
            <td>
              <?php if ($c && $c['status'] === 'cleared'): ?><span class="badge badge-cleared">Cleared</span>
              <?php elseif ($c): ?><span class="badge badge-revoked">Revoked</span><div class="cell-sub"><?= e($c['revoke_reason']) ?></div>
              <?php elseif ($bal > 0): ?><span class="badge badge-due">Balance to settle</span>
              <?php elseif ($r['summary']['assessed'] > 0): ?><span class="badge badge-pending">Eligible — awaiting verification</span>
              <?php else: ?><span class="badge badge-none">Not assessed</span><?php endif; ?>
            </td>
            <td><?= e($c['control_no'] ?? '—') ?></td>
            <td><?= e($c ? ph_date($c['cleared_at']) : '—') ?></td>
            <td class="actions-cell">
              <?php if ($c && $c['status'] === 'cleared'): ?>
                <a class="btn btn-pdf btn-sm" href="<?= e(url('student/clearance/' . $c['clearance_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>Certificate</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
