<?php /** Variables: $filters, $rows, $actions, $page, $pages, $total. */
$f = $filters;
?>
<div class="panel">
  <div class="panel-header"><h2>Activity Logs (<?= number_format($total) ?>)</h2></div>
  <form method="GET" class="toolbar">
    <div class="field grow"><label for="q">Search</label><input type="search" id="q" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Name, username or details"></div>
    <div class="field"><label for="role">Role</label><select id="role" name="role"><option value="">All</option><?php foreach (['admin', 'treasury', 'student'] as $r): ?><option value="<?= $r ?>"<?= ($f['role'] ?? '') === $r ? ' selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="action">Action</label><select id="action" name="action"><option value="">All</option><?php foreach ($actions as $a): ?><option value="<?= e($a) ?>"<?= ($f['action'] ?? '') === $a ? ' selected' : '' ?>><?= e(action_label($a)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <div class="toolbar-actions"><button class="btn btn-primary" type="submit" style="height:40px;">Filter</button><a class="btn btn-outline" style="height:40px;" href="<?= e(url('admin/activity-logs')) ?>">Reset</a></div>
  </form>
  <?php if (!$rows): ?>
    <div class="empty-state">No activity matches.</div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>When</th><th>User</th><th>Role</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e(ph_datetime($r['created_at'])) ?></td>
            <td><?= e($r['full_name']) ?><div class="cell-sub"><?= e($r['username']) ?></div></td>
            <td><?= e(ucfirst($r['role'])) ?></td>
            <td><span class="badge badge-pending"><?= e(action_label($r['action'])) ?></span></td>
            <td><?= e($r['details'] ?? '') ?></td>
            <td class="muted small"><?= e($r['ip_address'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= pager($page, $pages, $f, 'admin/activity-logs') ?>
  <?php endif; ?>
</div>
