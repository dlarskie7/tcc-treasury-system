<?php /** Variables: $editRow, $courses, $filters, $rows, $page, $pages, $total. */
$editing = $editRow !== null;
$v = static fn(string $k, $default = '') => old($k, $editing ? ($editRow[$k] ?? $default) : $default);
$f = $filters;
?>
<div class="panel">
  <div class="panel-header"><h2><?= $editing ? 'Edit Student — ' . e($editRow['student_no']) : 'Add a Student' ?></h2><?php if ($editing): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/students')) ?>">Cancel</a><?php endif; ?></div>
  <form method="POST" action="<?= e(url($editing ? 'admin/students/' . $editRow['student_id'] : 'admin/students')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="student_no">Student No.</label><input type="text" id="student_no" name="student_no" required maxlength="30" value="<?= e($v('student_no')) ?>" placeholder="2026-00001"></div>
      <div class="field"><label for="last_name">Last name</label><input type="text" id="last_name" name="last_name" required value="<?= e($v('last_name')) ?>"></div>
      <div class="field"><label for="first_name">First name</label><input type="text" id="first_name" name="first_name" required value="<?= e($v('first_name')) ?>"></div>
      <div class="field"><label for="middle_name">Middle name</label><input type="text" id="middle_name" name="middle_name" value="<?= e($v('middle_name')) ?>"></div>
      <div class="field"><label for="course_id">Course</label>
        <select id="course_id" name="course_id" required><option value="">Choose…</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) $v('course_id', 0) === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['course_code'] . ' — ' . $c['course_name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="year_level">Year level</label>
        <select id="year_level" name="year_level" required><option value="">Choose…</option><?php for ($y = 1; $y <= 6; $y++): ?><option value="<?= $y ?>"<?= (int) $v('year_level', 0) === $y ? ' selected' : '' ?>><?= e(year_label($y)) ?></option><?php endfor; ?></select></div>
      <div class="field"><label for="contact_no">Contact no.</label><input type="text" id="contact_no" name="contact_no" maxlength="30" value="<?= e($v('contact_no')) ?>"></div>
      <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" maxlength="120" value="<?= e($v('email')) ?>"></div>
      <?php if (!$editing): ?>
        <div class="field"><label for="password">Temporary password</label><input type="text" id="password" name="password" required minlength="8" autocomplete="off" placeholder="At least 8 characters"></div>
      <?php endif; ?>
    </div>
    <?php if (!$editing): ?><p class="muted small">The student signs in with their Student No. and this password, and is asked to change it.</p><?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button>
  </form>
</div>

<?php if (!$editing): ?>
<div class="panel">
  <div class="panel-header"><h2>Students (<?= number_format($total) ?>)</h2></div>
  <form method="GET" class="toolbar">
    <div class="field grow"><label for="q">Search</label><input type="search" id="q" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Student no. or name"></div>
    <div class="field"><label for="fc">Course</label><select id="fc" name="course_id"><option value="">All</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) ($f['course_id'] ?? 0) === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['course_code']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="fy">Year</label><select id="fy" name="year_level"><option value="">All</option><?php for ($y = 1; $y <= 6; $y++): ?><option value="<?= $y ?>"<?= (int) ($f['year_level'] ?? 0) === $y ? ' selected' : '' ?>><?= e(year_label($y)) ?></option><?php endfor; ?></select></div>
    <div class="field"><label for="fs">Status</label><select id="fs" name="status"><option value="">All</option><option value="active"<?= ($f['status'] ?? '') === 'active' ? ' selected' : '' ?>>Active</option><option value="inactive"<?= ($f['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Inactive</option></select></div>
    <div class="toolbar-actions"><button class="btn btn-primary" type="submit" style="height:40px;">Filter</button><a class="btn btn-outline" style="height:40px;" href="<?= e(url('admin/students')) ?>">Reset</a></div>
  </form>
  <?php if (!$rows): ?>
    <div class="empty-state">No students found.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Student No.</th><th>Name</th><th>Course</th><th>Year</th><th>Status</th><th>Last login</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $s): $active = $s['account_status'] === 'active'; ?>
          <tr>
            <td><strong><?= e($s['student_no']) ?></strong></td>
            <td><?= e(student_name($s)) ?></td>
            <td><?= e($s['course_code']) ?></td>
            <td><?= e(year_label($s['year_level'])) ?></td>
            <td><span class="badge <?= $active ? 'badge-paid' : 'badge-inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
            <td><?= $s['last_login_at'] ? e(ph_datetime($s['last_login_at'])) : '<span class="muted">Never</span>' ?></td>
            <td class="actions-cell">
              <a class="btn btn-outline btn-sm" href="<?= e(url('admin/balances/' . $s['student_id'])) ?>">Ledger</a>
              <a class="btn btn-outline btn-sm" href="<?= e(url('admin/students/' . $s['student_id'] . '/edit')) ?>">Edit</a>
              <button type="button" class="btn btn-outline btn-sm" data-open-modal="pw-modal" data-id="<?= (int) $s['student_id'] ?>" data-name="<?= e($s['student_no']) ?>">Password</button>
              <form method="POST" action="<?= e(url('admin/students/' . $s['student_id'] . '/toggle')) ?>" style="display:inline;"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button></form>
              <form method="POST" action="<?= e(url('admin/students/' . $s['student_id'] . '/delete')) ?>" style="display:inline;" data-confirm-submit="Delete <?= e($s['student_no']) ?>? Only possible when there are no financial records."><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= pager($page, $pages, $f, 'admin/students') ?>
  <?php endif; ?>
</div>

<div class="modal-backdrop" id="pw-modal" hidden>
  <form class="modal-card" method="POST" id="pw-form" action="">
    <?= csrf_field() ?>
    <h3>Reset password</h3>
    <p class="modal-sub" id="pw-name"></p>
    <div class="field"><label for="pw">New temporary password</label><input type="text" id="pw" name="password" required minlength="8" autocomplete="off"></div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-modal>Cancel</button><button type="submit" class="btn btn-primary">Reset</button></div>
  </form>
</div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-open-modal="pw-modal"]');
  if (!b) return;
  document.getElementById('pw-form').action = <?= json_encode(url('admin/students/')) ?> + b.getAttribute('data-id') + '/password';
  document.getElementById('pw-name').textContent = b.getAttribute('data-name');
});
</script>
<?php endif; ?>
