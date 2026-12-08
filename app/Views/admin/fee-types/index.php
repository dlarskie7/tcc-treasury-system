<?php /** Variables: $editRow, $fees, $categories. */
$editing = $editRow !== null;
$v = static fn(string $k) => old($k, $editing ? ($editRow[$k] ?? '') : '');
?>
<div class="panel">
  <div class="panel-header"><h2><?= $editing ? 'Edit Fee Type' : 'Add a Fee Type' ?></h2><?php if ($editing): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/fee-types')) ?>">Cancel</a><?php endif; ?></div>
  <form method="POST" action="<?= e(url($editing ? 'admin/fee-types/' . $editRow['fee_id'] : 'admin/fee-types')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="fee_code">Code</label><input type="text" id="fee_code" name="fee_code" required maxlength="20" value="<?= e($v('fee_code')) ?>" placeholder="TUI"></div>
      <div class="field"><label for="fee_name">Fee name</label><input type="text" id="fee_name" name="fee_name" required maxlength="120" value="<?= e($v('fee_name')) ?>"></div>
      <div class="field"><label for="category">Category</label><select id="category" name="category" required><?php foreach ($categories as $c): ?><option<?= $v('category') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="default_amount">Default amount (₱)</label><input type="text" inputmode="decimal" id="default_amount" name="default_amount" required value="<?= e($editing && !old('default_amount') ? number_format((float) $editRow['default_amount'], 2, '.', '') : old('default_amount')) ?>" placeholder="0.00"></div>
    </div>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add fee type' ?></button>
  </form>
</div>
<?php if (!$editing): ?>
<div class="panel">
  <div class="panel-header"><h2>Fee Types (<?= count($fees) ?>)</h2></div>
  <table class="data-table">
    <thead><tr><th>Code</th><th>Fee</th><th>Category</th><th class="num">Default</th><th>Status</th><th>Used</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($fees as $f): $on = (bool) $f['is_active']; ?>
        <tr class="<?= $on ? '' : 'row-void' ?>">
          <td><strong><?= e($f['fee_code']) ?></strong></td><td><?= e($f['fee_name']) ?></td><td><?= e($f['category']) ?></td>
          <td class="num"><?= e(money_plain($f['default_amount'])) ?></td>
          <td><span class="badge <?= $on ? 'badge-paid' : 'badge-inactive' ?>"><?= $on ? 'Active' : 'Disabled' ?></span></td>
          <td><?= (int) $f['usage_count'] ?></td>
          <td class="actions-cell">
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/fee-types/' . $f['fee_id'] . '/edit')) ?>">Edit</a>
            <form method="POST" action="<?= e(url('admin/fee-types/' . $f['fee_id'] . '/toggle')) ?>" style="display:inline;"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit"><?= $on ? 'Disable' : 'Enable' ?></button></form>
            <form method="POST" action="<?= e(url('admin/fee-types/' . $f['fee_id'] . '/delete')) ?>" style="display:inline;" data-confirm-submit="Delete <?= e($f['fee_name']) ?>?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
