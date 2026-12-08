<?php /** Variables: $s (setting_key => value). */
$val = static fn(string $k) => old($k, $s[$k] ?? '');
?>
<div class="panel">
  <div class="panel-header"><h2>Office Settings</h2></div>
  <p class="muted">These details are printed on every receipt, statement, clearance and report.</p>
  <form method="POST" action="<?= e(url('admin/settings')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="school_name">School name</label><input type="text" id="school_name" name="school_name" required maxlength="190" value="<?= e($val('school_name')) ?>"></div>
      <div class="field"><label for="school_address">Address</label><input type="text" id="school_address" name="school_address" maxlength="190" value="<?= e($val('school_address')) ?>"></div>
      <div class="field"><label for="office_name">Office</label><input type="text" id="office_name" name="office_name" required maxlength="190" value="<?= e($val('office_name')) ?>"></div>
      <div class="field"><label for="treasurer_name">Treasurer</label><input type="text" id="treasurer_name" name="treasurer_name" required maxlength="190" value="<?= e($val('treasurer_name')) ?>"></div>
      <div class="field"><label for="treasurer_title">Treasurer title</label><input type="text" id="treasurer_title" name="treasurer_title" maxlength="190" value="<?= e($val('treasurer_title')) ?>"></div>
      <div class="field"><label for="or_prefix">Official Receipt prefix</label><input type="text" id="or_prefix" name="or_prefix" required maxlength="10" value="<?= e($val('or_prefix')) ?>"></div>
    </div>
    <p class="muted small">The next OR number is assigned automatically, so numbers are never duplicated.</p>
    <button class="btn btn-primary" type="submit">Save settings</button>
  </form>
</div>
