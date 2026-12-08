<?php /** Variables: $terms, $semesters. */ ?>
<div class="panel">
  <div class="panel-header"><h2>Add a School Term</h2></div>
  <form method="POST" action="<?= e(url('admin/terms')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="school_year">School year</label><input type="text" id="school_year" name="school_year" required pattern="\d{4}-\d{4}" placeholder="2026-2027" value="<?= e(old('school_year')) ?>"></div>
      <div class="field"><label for="semester">Semester</label><select id="semester" name="semester" required><option value="">Choose…</option><?php foreach ($semesters as $s): ?><option<?= old('semester') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="make_current" value="1"> Make this the current term</label></div>
    </div>
    <button class="btn btn-primary" type="submit">Add term</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h2>School Terms (<?= count($terms) ?>)</h2></div>
  <table class="data-table">
    <thead><tr><th>School year</th><th>Semester</th><th>Status</th><th>Records</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($terms as $t): ?>
        <tr>
          <td><strong><?= e($t['school_year']) ?></strong></td><td><?= e($t['semester']) ?></td>
          <td><?= $t['is_current'] ? '<span class="badge badge-paid">Current</span>' : '<span class="muted">—</span>' ?></td>
          <td><?= (int) $t['usage_count'] ?></td>
          <td class="actions-cell">
            <?php if (!$t['is_current']): ?>
              <form method="POST" action="<?= e(url('admin/terms/' . $t['term_id'] . '/current')) ?>" style="display:inline;"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Set as current</button></form>
              <form method="POST" action="<?= e(url('admin/terms/' . $t['term_id'] . '/delete')) ?>" style="display:inline;" data-confirm-submit="Delete this term?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
