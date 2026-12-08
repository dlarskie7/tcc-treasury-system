<?php
/**
 * Page layout for every logged-in page: masthead (brand + account), tabbed top navigation, page heading, flash, content.
 * Variables: $content, $pageTitle, $activeNav, $panel (admin|treasury|student), $user, $flash,
 *            $unreadNotifications, $currentTerm.
 */
$navigation = require APP_PATH . '/Views/partials/nav_' . $panel . '.php';
$panelNames = ['admin' => 'Administration', 'treasury' => 'Treasury Office', 'student' => 'Student Portal'];
$roleNames = ['admin' => 'Administrator', 'treasury' => 'Treasury Personnel', 'student' => 'Student'];
$initials = strtoupper(implode('', array_map(static fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) ($user['full_name'] ?? 'U'))) ?: ['U'], 0, 2))));

// Section headings become drop-down groups; links before the first heading stay on the bar.
$bar = [];
$current = null;
foreach ($navigation as $item) {
    if (isset($item['section'])) {
        $bar[] = ['group' => $item['section'], 'items' => []];
        $current = array_key_last($bar);
    } elseif ($current === null) {
        $bar[] = ['link' => $item];
    } else {
        $bar[$current]['items'][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> - TCC Treasury System</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/treasury.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
<link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>">
</head>
<body class="panel-<?= e($panel) ?>">
<div class="layout">

  <header class="masthead">
    <div class="masthead-inner">
      <a class="brand" href="<?= e(url($panel . '/dashboard')) ?>">
        <img src="<?= e(asset('img/logo.jpg')) ?>" alt="TCC Logo">
        <span class="brand-text"><strong>Treasury Ledger</strong><small>Talisay City College &middot; <?= e($panelNames[$panel] ?? '') ?></small></span>
      </a>
      <div class="masthead-right">
        <?php if ($currentTerm): ?>
          <span class="term-pill" title="Current school term"><?= nav_icon('terms') ?><?= e(term_label($currentTerm)) ?></span>
        <?php endif; ?>
        <a href="<?= e(url('notifications')) ?>" class="bell" aria-label="Notifications">
          <?= nav_icon('bell') ?>
          <span class="bell-badge"<?= $unreadNotifications > 0 ? '' : ' hidden' ?>><?= (int) $unreadNotifications > 99 ? '99+' : (int) $unreadNotifications ?></span>
        </a>
        <div class="account-menu">
          <button type="button" class="user-chip" aria-haspopup="true">
            <span class="avatar avatar-sm"><?= e($initials) ?></span>
            <span class="user-chip-text"><strong><?= e($user['full_name'] ?? $user['username'] ?? '') ?></strong><small><?= e($roleNames[$panel] ?? '') ?></small></span>
          </button>
          <div class="menu">
            <a href="<?= e(url('account')) ?>"><?= nav_icon('account') ?>My Account</a>
            <a href="<?= e(url('logout')) ?>" data-confirm="Log out of the system?"><?= nav_icon('logout') ?>Log Out</a>
          </div>
        </div>
        <button type="button" class="nav-toggle" aria-label="Toggle navigation">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>
    </div>
    <nav class="topnav" aria-label="Main">
      <div class="topnav-inner">
        <?php foreach ($bar as $entry): ?>
          <?php if (isset($entry['link'])): $it = $entry['link']; ?>
            <a href="<?= e(url($it['route'])) ?>" class="nav-link<?= $it['key'] === $activeNav ? ' active' : '' ?>"><?= nav_icon($it['icon']) ?><?= e($it['label']) ?></a>
          <?php else:
            $isActive = false;
            foreach ($entry['items'] as $it) { if ($it['key'] === $activeNav) { $isActive = true; } }
          ?>
            <div class="nav-group<?= $isActive ? ' has-active' : '' ?>">
              <button type="button" class="nav-link nav-group-btn" aria-haspopup="true"><?= e($entry['group']) ?><svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></button>
              <div class="nav-menu">
                <?php foreach ($entry['items'] as $it): ?>
                  <a href="<?= e(url($it['route'])) ?>" class="<?= $it['key'] === $activeNav ? 'active' : '' ?>"><?= nav_icon($it['icon']) ?><?= e($it['label']) ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </nav>
  </header>

  <main class="content">
    <div class="page-head">
      <div>
        <div class="eyebrow"><?= e($panelNames[$panel] ?? '') ?></div>
        <h1><?= e($pageTitle) ?></h1>
      </div>
      <div class="page-date"><?= e(date('l, F j, Y')) ?></div>
    </div>
    <?php if (!empty($user['must_change_password']) && $activeNav !== 'account'): ?>
      <div class="alert alert-warning">For your security, please change the temporary password given to you. <a href="<?= e(url('account')) ?>">Change it now</a></div>
    <?php endif; ?>
    <?php if (!empty($flash)): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?= $content ?>
  </main>

  <footer class="site-foot">Talisay City College &middot; Treasury Office &middot; Records are kept for audit &mdash; receipts are voided, never deleted.</footer>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/modal.js')) ?>" defer></script>
<script>
(function () {
  var toggles = document.querySelectorAll('.nav-group-btn, .user-chip');
  function closeAll(except) {
    document.querySelectorAll('.nav-group.open, .account-menu.open').forEach(function (el) { if (el !== except) el.classList.remove('open'); });
  }
  toggles.forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var host = btn.parentElement;
      closeAll(host);
      host.classList.toggle('open');
    });
  });
  document.addEventListener('click', function () { closeAll(null); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(null); });
})();
</script>
</body>
</html>
