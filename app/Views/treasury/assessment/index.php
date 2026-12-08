<?php /** Variables: $term, $terms, $fees, $courses, $q, $results. */ ?>
<div class="two-col">
  <div class="panel">
    <div class="panel-header"><h2>Assess fees to a whole class</h2></div>
    <p class="page-hint">Charge the same fees to every active student of a course and year level in one step. A fee a student already has for the term is skipped, so nobody is charged twice.</p>
    <form method="POST" action="<?= e(url('treasury/assessment/bulk')) ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field">
          <label for="b_term">School term</label>
          <select id="b_term" name="term_id" required>
            <?php foreach ($terms as $t): ?><option value="<?= (int) $t['term_id'] ?>"<?= (int) $t['term_id'] === (int) ($term['term_id'] ?? 0) ? ' selected' : '' ?>><?= e(term_label($t)) ?><?= $t['is_current'] ? ' (current)' : '' ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="b_course">Course</label>
          <select id="b_course" name="course_id"><option value="">All courses</option>
            <?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"><?= e($c['course_code']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="b_year">Year level</label>
          <select id="b_year" name="year_level"><option value="">All year levels</option>
            <?php for ($y = 1; $y <= 4; $y++): ?><option value="<?= $y ?>"><?= e(year_label($y)) ?></option><?php endfor; ?>
          </select>
        </div>
      </div>
      <table class="data-table no-stack">
        <thead><tr><th style="width:34px;"></th><th>Fee</th><th>Category</th><th class="num" style="width:140px;">Amount (₱)</th></tr></thead>
        <tbody>
          <?php foreach ($fees as $f): ?>
            <tr>
              <td><input type="checkbox" class="bulk-check" name="fee[<?= (int) $f['fee_id'] ?>]" value="1" id="fee<?= (int) $f['fee_id'] ?>"></td>
              <td><label for="fee<?= (int) $f['fee_id'] ?>" style="cursor:pointer;"><strong><?= e($f['fee_name']) ?></strong></label></td>
              <td><?= e($f['category']) ?></td>
              <td><input class="grade-input" style="width:120px;text-align:right;" type="text" inputmode="decimal" name="amount[<?= (int) $f['fee_id'] ?>]" value="<?= e(number_format((float) $f['default_amount'], 2, '.', '')) ?>"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-confirm-submit-msg>Assess Fees</button>
        <span class="note" style="margin:0;">Students are notified automatically.</span>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Charge or discount one student</h2></div>
    <p class="page-hint">Find the student, then use “Add charge / discount” on their ledger (for example a scholarship, a lost-ID fee or a correction).</p>
    <form method="GET" action="<?= e(url('treasury/assessment')) ?>" class="toolbar" style="margin-bottom:0;">
      <div class="field grow"><label for="q">Student No. or name</label><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search…" autocomplete="off"></div>
      <button class="btn btn-primary" type="submit" style="height:40px;"><?= nav_icon('search') ?>Search</button>
    </form>
    <?php if ($q !== '' && !$results): ?>
      <div class="empty-state" style="padding:22px 10px;">No student found for “<?= e($q) ?>”.</div>
    <?php elseif ($results): ?>
      <ul class="search-results">
        <?php foreach ($results as $r): ?>
          <li><a href="<?= e(url('treasury/balances/' . $r['student_id'] . '?term=' . ($term['term_id'] ?? ''))) ?>">
            <span><span class="sr-name"><?= e(student_name($r)) ?></span><br><span class="sr-sub"><?= e($r['student_no']) ?> &middot; <?= e($r['course_code']) ?> &middot; <?= e(year_label($r['year_level'])) ?></span></span>
            <span class="btn btn-outline btn-sm">Open ledger</span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
