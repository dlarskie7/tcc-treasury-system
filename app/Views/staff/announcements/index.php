<?php /** Variables: $panel, $rows, $audiences, $isAdmin, $me. */
$base = $panel . '/announcements';
?>
<div class="panel" data-collapsible>
  <div class="panel-header"><h2>Post an Announcement</h2></div>
  <form method="POST" action="<?= e(url($base)) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="title">Title</label><input type="text" id="title" name="title" required maxlength="150" value="<?= e(old('title')) ?>" placeholder="e.g. Payment deadline"></div>
      <div class="field"><label for="audience">Who should see it</label>
        <select id="audience" name="audience"><?php foreach ($audiences as $k => $l): ?><option value="<?= e($k) ?>"<?= old('audience', 'students') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="body">Message</label><textarea id="body" name="body" rows="4" required maxlength="4000"><?= e(old('body')) ?></textarea></div>
    <button class="btn btn-primary" type="submit">Post &amp; Notify</button>
  </form>
</div>

<div class="panel">
  <div class="panel-header"><h2>All Announcements (<?= count($rows) ?>)</h2></div>
  <?php if (!$rows): ?>
    <div class="empty-state">No announcements yet.</div>
  <?php else: foreach ($rows as $a): ?>
    <div class="announcement-item">
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;">
        <div>
          <div class="announcement-title"><?= e($a['title']) ?> <span class="badge badge-pending"><?= e(\App\Models\Announcement::AUDIENCES[$a['audience']]) ?></span></div>
          <div class="announcement-meta"><?= e($a['author']) ?> &middot; <?= e(ph_datetime($a['created_at'])) ?></div>
        </div>
        <?php if ($isAdmin || (int) $a['posted_by'] === $me): ?>
          <form method="POST" action="<?= e(url($base . '/' . $a['announcement_id'] . '/delete')) ?>" data-confirm-submit="Remove this announcement?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Remove</button></form>
        <?php endif; ?>
      </div>
      <div class="announcement-body"><?= nl2br(e($a['body'])) ?></div>
    </div>
  <?php endforeach; endif; ?>
</div>
