<?php /** Variables: $panel, $term, $terms, $courses, $filters, $sort, $rows, $totals, $page, $pages, $total. */
$base = $panel . '/balances';
$f = $filters;
$qs = http_build_query($f + ['term' => $term['term_id'], 'sort' => $sort]);
$standings = ['' => 'All students', 'with_balance' => 'With balance', 'paid' => 'Fully paid', 'eligible' => 'Ready to clear', 'cleared' => 'Cleared', 'not_assessed' => 'Not assessed'];
?>
<div class="stat-grid">
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('students') ?></span><div class="stat-value"><?= number_format($totals['students'] ?? 0) ?></div><div class="stat-label">Students listed</div></div>
  <div class="stat-card"><span class="stat-icon"><?= nav_icon('assessment') ?></span><div class="stat-value is-money"><?= e(peso($totals['assessed'] ?? 0)) ?></div><div class="stat-label">Assessed (<?= e(term_label($term)) ?>)</div></div>
  <div class="stat-card tone-green"><span class="stat-icon"><?= nav_icon('wallet') ?></span><div class="stat-value is-money"><?= e(peso($totals['paid'] ?? 0)) ?></div><div class="stat-label">Collected</div></div>
  <div class="stat-card tone-red"><span class="stat-icon"><?= nav_icon('alert') ?></span><div class="stat-value is-money"><?= e(peso($totals['receivable'] ?? 0)) ?></div><div class="stat-label">Receivables</div><div class="stat-sub"><?= (int) ($totals['with_balance'] ?? 0) ?> with a balance</div></div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Student Balances</h2>
    <div class="header-actions">
      <a class="btn btn-pdf btn-sm" href="<?= e(url($base . '/pdf?' . $qs)) ?>" target="_blank" rel="noopener"><?= nav_icon('pdf') ?>View PDF</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url($base . '/pdf?' . $qs . '&download=1')) ?>">Download</a>
    </div>
  </div>
  <form method="GET" class="toolbar">
    <div class="field"><label for="term">School term</label><select id="term" name="term" onchange="this.form.submit()"><?php foreach ($terms as $t): ?><option value="<?= (int) $t['term_id'] ?>"<?= (int) $t['term_id'] === (int) $term['term_id'] ? ' selected' : '' ?>><?= e(term_label($t)) ?><?= $t['is_current'] ? ' (current)' : '' ?></option><?php endforeach; ?></select></div>
    <div class="field grow"><label for="q">Search</label><input type="search" id="q" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Student No. or name"></div>
    <div class="field"><label for="course_id">Course</label><select id="course_id" name="course_id"><option value="">All</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) ($f['course_id'] ?? 0) === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['course_code']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="year_level">Year</label><select id="year_level" name="year_level"><option value="">All</option><?php for ($y = 1; $y <= 4; $y++): ?><option value="<?= $y ?>"<?= (int) ($f['year_level'] ?? 0) === $y ? ' selected' : '' ?>><?= $y ?></option><?php endfor; ?></select></div>
    <div class="field"><label for="standing">Standing</label><select id="standing" name="standing"><?php foreach ($standings as $k => $l): ?><option value="<?= e($k) ?>"<?= ($f['standing'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Name</option><option value="balance"<?= $sort === 'balance' ? ' selected' : '' ?>>Highest balance</option></select></div>
    <div class="toolbar-actions"><button class="btn btn-primary" type="submit" style="height:40px;">Filter</button><a class="btn btn-outline" style="height:40px;" href="<?= e(url($base . '?term=' . $term['term_id'])) ?>">Reset</a></div>
  </form>

  <?php if (!$rows): ?>
    <div class="empty-state">No students match these filters.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Student No.</th><th>Name</th><th>Course</th><th class="num">Previous</th><th class="num">Assessed</th><th class="num">Discount</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $bal = (float) $r['balance']; ?>
          <tr>
            <td><?= e($r['student_no']) ?></td>
            <td><a href="<?= e(url($base . '/' . $r['student_id'] . '?term=' . $term['term_id'])) ?>" style="font-weight:600;color:var(--navy);text-decoration:none;"><?= e(student_name($r)) ?></a></td>
            <td><?= e($r['course_code']) ?> <?= (int) $r['year_level'] ?></td>
            <td class="num amt-muted"><?= e(money_plain($r['previous'])) ?></td>
            <td class="num"><?= e(money_plain($r['assessed'])) ?></td>
            <td class="num"><?= e(money_plain($r['discount'])) ?></td>
            <td class="num amt-ok"><?= e(money_plain($r['paid'])) ?></td>
            <td class="num <?= $bal > 0 ? 'amt-due' : '' ?>"><strong><?= e(money_plain($bal)) ?></strong></td>
            <td>
              <?php if ($r['clearance_status'] === 'cleared'): ?><span class="badge badge-cleared">Cleared</span>
              <?php elseif ($bal > 0): ?><span class="badge badge-due">With balance</span>
              <?php elseif ($r['assessed'] > 0): ?><span class="badge badge-paid">Fully paid</span>
              <?php else: ?><span class="badge badge-none">Not assessed</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p class="note"><?= number_format($total) ?> student(s). Balance includes any unpaid amount from earlier terms.</p>
    <?= pager($page, $pages, $f + ['term' => $term['term_id'], 'sort' => $sort], $base) ?>
  <?php endif; ?>
</div>
