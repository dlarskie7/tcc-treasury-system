<?php /** Variables: $account (users row), $student (profile or null). */ ?>
<div class="two-col">
  <div class="panel">
    <div class="panel-header"><h2>My Profile</h2></div>
    <dl class="kv">
      <dt>Name</dt><dd><?= e($account['full_name']) ?></dd>
      <dt>Username</dt><dd><?= e($account['username']) ?></dd>
      <dt>Role</dt><dd><span class="badge badge-role-<?= e($account['role']) ?>"><?= e(\App\Domain\Role::from($account['role'])->label()) ?></span></dd>
      <?php if (!empty($account['position'])): ?><dt>Position</dt><dd><?= e($account['position']) ?></dd><?php endif; ?>
      <?php if ($student): ?>
        <dt>Student No.</dt><dd><?= e($student['student_no']) ?></dd>
        <dt>Course</dt><dd><?= e($student['course_code'] . ' — ' . $student['course_name']) ?></dd>
        <dt>Year Level</dt><dd><?= e(year_label($student['year_level'])) ?></dd>
        <dt>Contact No.</dt><dd><?= e($student['contact_no'] ?: '—') ?></dd>
      <?php endif; ?>
      <dt>E-mail</dt><dd><?= e($account['email'] ?: '—') ?></dd>
      <dt>Last sign-in</dt><dd><?= e(ph_datetime($account['last_login_at']) ?: '—') ?></dd>
    </dl>
    <?php if ($student): ?><p class="note">To correct your name, course or year level, please see the Registrar's Office.</p><?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Change Password</h2></div>
    <form method="POST" action="<?= e(url('account/password')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
      <div class="field"><label for="new_password">New password <span class="muted">(at least 8 characters)</span></label><input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password"></div>
      <div class="field"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
      <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
  </div>
</div>
