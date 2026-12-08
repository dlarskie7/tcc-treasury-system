<?php /** Variables: $editRow, $staff, $me. */
$editing = $editRow !== null;
$v = static fn(string $k, $default = '') => old($k, $editing ? ($editRow[$k] ?? $default) : $default);
?>
<div class="panel">
  <div class="panel-header"><h2><?= $editing ? 'Edit Account — ' . e($editRow['username']) : 'Add Treasury / Admin Account' ?></h2><?php if ($editing): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/staff')) ?>">Cancel</a><?php endif; ?></div>
  <form method="POST" action="<?= e(url($editing ? 'admin/staff/' . $editRow['user_id'] : 'admin/staff')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" required maxlength="40" value="<?= e($v('username')) ?>"></div>
      <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" required value="<?= e($v('full_name')) ?>"></div>
      <div class="field"><label for="position">Position</label><input type="text" id="position" name="position" maxlength="100" value="<?= e($v('position')) ?>" placeholder="e.g. Cashier"></div>
      <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" maxlength="120" value="<?= e($v('email')) ?>"></div>
      <div class="field"><label for="role">Role</label>
        <select id="role" name="role"<?= $editing && (int) $editRow['user_id'] === $me ? ' disabled' : '' ?>>
          <option value="treasury"<?= $v('role', 'treasury') === 'treasury' ? ' selected' : '' ?>>Treasury (manages balances)</option>
          <option value="admin"<?= $v('role') === 'admin' ? ' selected' : '' ?>>Administrator</option>
        </select>
        <?php if ($editing && (int) $editRow['user_id'] === $me): ?><input type="hidden" name="role" value="<?= e($editRow['role']) ?>"><?php endif; ?></div>
      <?php if (!$editing): ?>
        <div class="field"><label for="password">Temporary password</label><input type="text" id="password" name="password" required minlength="8" autocomplete="off" placeholder="At least 8 characters"></div>
      <?php endif; ?>
    </div>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create account' ?></button>
  </form>
</div>

<?php if (!$editing): ?>
<div class="panel">
  <div class="panel-header"><h2>Staff Accounts (<?= count($staff) ?>)</h2></div>
  <table class="data-table">
    <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Receipts</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($staff as $u): $active = $u['status'] === 'active'; $self = (int) $u['user_id'] === $me; ?>
        <tr>
          <td><strong><?= e($u['username']) ?></strong><?= $self ? ' <span class="badge badge-pending">You</span>' : '' ?></td>
          <td><?= e($u['full_name']) ?><?php if (!empty($u['position'])): ?><div class="cell-sub"><?= e($u['position']) ?></div><?php endif; ?></td>
          <td><?= $u['role'] === 'admin' ? 'Administrator' : 'Treasury' ?></td>
          <td><?= (int) $u['receipts'] ?></td>
          <td><span class="badge <?= $active ? 'badge-paid' : 'badge-inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
          <td><?= $u['last_login_at'] ? e(ph_datetime($u['last_login_at'])) : '<span class="muted">Never</span>' ?></td>
          <td class="actions-cell">
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/staff/' . $u['user_id'] . '/edit')) ?>">Edit</a>
            <button type="button" class="btn btn-outline btn-sm" data-open-modal="pw-modal" data-id="<?= (int) $u['user_id'] ?>" data-name="<?= e($u['username']) ?>">Password</button>
            <?php if (!$self): ?>
              <form method="POST" action="<?= e(url('admin/staff/' . $u['user_id'] . '/toggle')) ?>" style="display:inline;"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button></form>
              <form method="POST" action="<?= e(url('admin/staff/' . $u['user_id'] . '/delete')) ?>" style="display:inline;" data-confirm-submit="Delete <?= e($u['username']) ?>?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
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
  document.getElementById('pw-form').action = <?= json_encode(url('admin/staff/')) ?> + b.getAttribute('data-id') + '/password';
  document.getElementById('pw-name').textContent = b.getAttribute('data-name');
});
</script>
<?php endif; ?>
