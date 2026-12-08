<?php
/**
 * "School term" dropdown that reloads the page with ?term=ID, keeping the other query values.
 * Variables: $terms (rows), $term (selected row), $keep (array of other query params to keep, optional).
 */
$keep = $keep ?? [];
?>
<form method="GET" class="toolbar" style="margin-bottom:0;">
  <?php foreach ($keep as $k => $v): if ($v === '' || $v === null) continue; ?>
    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
  <?php endforeach; ?>
  <div class="field">
    <label for="term-picker">School term</label>
    <select id="term-picker" name="term" onchange="this.form.submit()">
      <?php foreach ($terms as $t): ?>
        <option value="<?= (int) $t['term_id'] ?>"<?= (int) $t['term_id'] === (int) $term['term_id'] ? ' selected' : '' ?>><?= e(term_label($t)) ?><?= $t['is_current'] ? ' (current)' : '' ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <noscript><button class="btn btn-outline" type="submit">Go</button></noscript>
</form>
