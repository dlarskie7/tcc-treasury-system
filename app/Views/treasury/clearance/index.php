<?php /** Variables: $term, $terms, $courses, $filters, $rows, $page, $pages, $total, $eligibleCount, $clearedCount. */
$standing = $filters['standing'] ?? 'eligible';
$tabs = ['eligible' => 'Ready to clear', 'cleared' => 'Cleared', 'with_balance' => 'With balance', 'not_assessed' => 'Not assessed', 'not_cleared' => 'Not yet cleared'];
$query = $filters + ['term' => $term['term_id']];
?>
<div class="stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">
  <div class="stat-card tone-amber"><span class="stat-icon"><?= nav_icon('clearance') ?></span><div class="stat-value"><?= (int) $eligibleCount ?></div><div class="stat-label">Ready to clear</div></div>
  <div class="stat-card tone-green"><span class="stat-icon"><?= nav_icon('check') ?></span><div class="stat-value"><?= (int) $clearedCount ?></div><div class="stat-label">Cleared — <?= e(term_label($term)) ?></div></div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Clearance Verification</h2>
    <?php if ($standing === 'eligible' && $total > 0): ?>
      <form method="POST" action="<?= e(url('treasury/clearance/issue-eligible')) ?>" data-confirm-submit="Issue clearance to all <?= (int) $total ?> student(s) listed?">
        <?= csrf_field() ?>
        <input type="hidden" name="term_id" value="<?= (int) $term['term_id'] ?>">
        <input type="hidden" name="course_id" value="<?= (int) ($filters['course_id'] ?? 0) ?>">
        <input type="hidden" name="year_level" value="<?= (int) ($filters['year_level'] ?? 0) ?>">
        <input type="hidden" name="q" value="<?= e($filters['q'] ?? '') ?>">
        <button class="btn btn-success btn-sm" type="submit"><?= nav_icon('check') ?>Clear all <?= (int) $total ?> listed</button>
      </form>
    <?php endif; ?>
  </div>
  <p class="page-hint">A student is <strong>ready to clear</strong> when the term is assessed and nothing is owed (including balances from earlier terms). If a balance re-appears, the clearance is revoked automatically.</p>

  <div class="tabs" style="margin-bottom:14px;flex-wrap:wrap;">
    <?php foreach ($tabs as $key => $label): $qs = http_build_query(array_merge($query, ['standing' => $key, 'page' => null])); ?>
      <a class="tab<?= $standing === $key ? ' active' : '' ?>" href="<?= e(url('treasury/clearance') . '?' . $qs) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="GET" class="toolbar">
    <input type="hidden" name="standing" value="<?= e($standing) ?>">
    <div class="field"><label for="term">School term</label>
      <select id="term" name="term" onchange="this.form.submit()"><?php foreach ($terms as $t): ?><option value="<?= (int) $t['term_id'] ?>"<?= (int) $t['term_id'] === (int) $term['term_id'] ? ' selected' : '' ?>><?= e(term_label($t)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="course_id">Course</label>
      <select id="course_id" name="course_id"><option value="">All</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) ($filters['course_id'] ?? 0) === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['course_code']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="year_level">Year</label>
      <select id="year_level" name="year_level"><option value="">All</option><?php for ($y = 1; $y <= 4; $y++): ?><option value="<?= $y ?>"<?= (int) ($filters['year_level'] ?? 0) === $y ? ' selected' : '' ?>><?= $y ?></option><?php endfor; ?></select></div>
    <div class="field grow"><label for="q">Search</label><input type="search" id="q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Student No. or name"></div>
    <div class="toolbar-actions"><button class="btn btn-primary" type="submit" style="height:40px;">Filter</button></div>
  </form>

  <?php if (!$rows): ?>
    <div class="empty-state">No students in this list.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Student No.</th><th>Name</th><th>Course</th><th class="num">Assessed</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $bal = (float) $r['balance']; ?>
          <tr>
            <td><?= e($r['student_no']) ?></td>
            <td><a href="<?= e(url('treasury/balances/' . $r['student_id'] . '?term=' . $term['term_id'])) ?>" style="text-decoration:none;font-weight:600;color:var(--navy);"><?= e(student_name($r)) ?></a></td>
            <td><?= e($r['course_code']) ?> <?= (int) $r['year_level'] ?></td>
            <td class="num"><?= e(money_plain($r['assessed'])) ?></td>
            <td class="num <?= $bal > 0 ? 'amt-due' : 'amt-ok' ?>"><?= e(money_plain($bal)) ?></td>
            <td>
              <?php if ($r['clearance_status'] === 'cleared'): ?><span class="badge badge-cleared">Cleared</span><div class="cell-sub"><?= e($r['control_no']) ?></div>
              <?php elseif ($r['clearance_status'] === 'revoked'): ?><span class="badge badge-revoked">Revoked</span>
              <?php elseif ($bal > 0): ?><span class="badge badge-due">With balance</span>
              <?php elseif ($r['assessed'] > 0): ?><span class="badge badge-pending">Eligible</span>
              <?php else: ?><span class="badge badge-none">Not assessed</span><?php endif; ?>
            </td>
            <td class="actions-cell">
              <?php if ($r['clearance_status'] === 'cleared'): ?>
                <a class="btn btn-pdf btn-sm" href="<?= e(url('treasury/clearance/' . $r['clearance_id'] . '/pdf')) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>PDF</a>
                <button type="button" class="btn btn-danger btn-sm" data-open-modal="revoke-modal" data-id="<?= (int) $r['clearance_id'] ?>" data-name="<?= e(student_name($r)) ?>">Revoke</button>
              <?php elseif ($bal <= 0 && $r['assessed'] > 0): ?>
                <form method="POST" action="<?= e(url('treasury/clearance/issue')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="student_id" value="<?= (int) $r['student_id'] ?>"><input type="hidden" name="term_id" value="<?= (int) $term['term_id'] ?>">
                  <button class="btn btn-success btn-sm" type="submit">Issue clearance</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= pager($page, $pages, $query, 'treasury/clearance') ?>
  <?php endif; ?>
</div>

<div class="modal-backdrop" id="revoke-modal" hidden>
  <form class="modal-card" method="POST" id="revoke-form" action="">
    <?= csrf_field() ?>
    <h3>Revoke clearance</h3>
    <p class="modal-sub" id="revoke-name"></p>
    <div class="field"><label for="revoke_reason">Reason</label><textarea id="revoke_reason" name="reason" rows="3" required minlength="5" maxlength="250" placeholder="Why is this clearance being revoked?"></textarea></div>
    <div class="modal-actions">
      <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
      <button type="submit" class="btn btn-danger">Revoke clearance</button>
    </div>
  </form>
</div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-open-modal="revoke-modal"]');
  if (!b) return;
  document.getElementById('revoke-form').action = <?= json_encode(url('treasury/clearance/')) ?> + b.getAttribute('data-id') + '/revoke';
  document.getElementById('revoke-name').textContent = b.getAttribute('data-name');
});
</script>
