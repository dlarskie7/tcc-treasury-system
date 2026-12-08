<?php /** Variables: $items. */ ?>
<div class="panel">
  <div class="panel-header">
    <h2>Notifications</h2>
    <?php if ($items): ?>
      <form method="POST" action="<?= e(url('notifications/read-all')) ?>"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Mark all as read</button></form>
    <?php endif; ?>
  </div>
  <?php if (!$items): ?>
    <div class="empty-state">You have no notifications yet.</div>
  <?php else: ?>
    <ul class="notif-list">
      <?php foreach ($items as $n): ?>
        <li class="notif-item<?= $n['is_read'] ? '' : ' is-unread' ?>">
          <form method="POST" action="<?= e(url('notifications/' . $n['notification_id'] . '/open')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="notif-link">
              <span class="notif-icon"><?= nav_icon('bell') ?></span>
              <span class="notif-main">
                <span class="notif-title"><?= e($n['title']) ?></span>
                <span class="notif-body"><?= e($n['body']) ?></span>
                <span class="notif-time"><?= e(ph_datetime($n['created_at'])) ?></span>
              </span>
              <?php if (!$n['is_read']): ?><span class="notif-dot"></span><?php endif; ?>
            </button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
