<?php /** Variables: $editRow, $courses. */
$editing = $editRow !== null;
$v = static fn(string $k) => old($k, $editing ? ($editRow[$k] ?? '') : '');
?>
<div class="panel">
  <div class="panel-header"><h2><?= $editing ? 'Edit Course' : 'Add a Course' ?></h2><?php if ($editing): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/courses')) ?>">Cancel</a><?php endif; ?></div>
  <form method="POST" action="<?= e(url($editing ? 'admin/courses/' . $editRow['course_id'] : 'admin/courses')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="course_code">Code</label><input type="text" id="course_code" name="course_code" required maxlength="20" value="<?= e($v('course_code')) ?>" placeholder="BSIT"></div>
      <div class="field"><label for="course_name">Program name</label><input type="text" id="course_name" name="course_name" required maxlength="150" value="<?= e($v('course_name')) ?>" placeholder="Bachelor of Science in Information Technology"></div>
    </div>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add course' ?></button>
  </form>
</div>
<?php if (!$editing): ?>
<div class="panel">
  <div class="panel-header"><h2>Courses (<?= count($courses) ?>)</h2></div>
  <?php if (!$courses): ?><div class="empty-state">No courses yet.</div><?php else: ?>
  <table class="data-table">
    <thead><tr><th>Code</th><th>Program</th><th>Students</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($courses as $c): ?>
        <tr>
          <td><strong><?= e($c['course_code']) ?></strong></td><td><?= e($c['course_name']) ?></td><td><?= (int) $c['student_count'] ?></td>
          <td class="actions-cell">
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/courses/' . $c['course_id'] . '/edit')) ?>">Edit</a>
            <form method="POST" action="<?= e(url('admin/courses/' . $c['course_id'] . '/delete')) ?>" style="display:inline;" data-confirm-submit="Delete <?= e($c['course_code']) ?>?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>
