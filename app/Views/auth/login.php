<?php /** Variables: $timedOut (bool), $flash (error message shown once, or null). */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Talisay City College Treasury System</title>
<link rel="stylesheet" href="<?= e(asset('css/login.css')) ?>">
<link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>">
</head>
<body>

<div class="login-wrapper">

  <div class="login-visual">
    <div class="kicker">Treasury Office &middot; Financial Records</div>
    <h2>Every peso,<br><em>on the record.</em></h2>
    <p>Talisay City College's institutional financial transaction system &mdash; payments, balances and clearances in one trusted ledger.</p>
    <ul class="roles">
      <li><strong>Treasury</strong> Accept payments, assess fees, verify clearances.</li>
      <li><strong>Students</strong> See your balance, statement and receipts anytime.</li>
      <li><strong>Admin</strong> Oversee collections and manage the system.</li>
    </ul>
  </div>

  <div class="login-form-panel">
    <div class="login-card">
    <div class="login-logo">
      <img src="<?= e(asset('img/logo.jpg')) ?>" alt="Talisay City College Logo">
      <div>
        <div class="school-name">Talisay City College</div>
        <div class="school-sub">Treasury Office &middot; Financial Transactions</div>
      </div>
    </div>

    <h1>Welcome back</h1>
    <p class="subtitle">Sign in with your account to continue.</p>

    <?php if ($timedOut): ?>
      <div class="alert info">You were logged out due to inactivity. Please sign in again.</div>
    <?php endif; ?>

    <?php if (!empty($flash)): ?>
      <div class="alert<?= ($flash['type'] ?? '') === 'success' ? ' success' : '' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('login')) ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Username <span style="font-weight:400;color:#6b7280;">(students: your Student No.)</span></label>
        <input type="text" id="username" name="username" autocomplete="username" required autofocus value="<?= e(old('username')) ?>">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" autocomplete="current-password" required>
          <button type="button" class="pw-toggle" aria-label="Show password" aria-pressed="false">
            <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-6.5 0-10-7-10-7a17.6 17.6 0 0 1 4.1-5.1M9.9 5.2A9.7 9.7 0 0 1 12 5c6.5 0 10 7 10 7a17.7 17.7 0 0 1-2.2 3.2M1 1l22 22"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="login-btn">Sign In</button>
      <p class="login-help">Forgot your password? Please see the Treasury Office or the system administrator.</p>
    </form>

    </div>
    <div class="login-footer">&copy; <?= date('Y') ?> Talisay City College. All rights reserved.</div>
  </div>

</div>

<script>
(function () {
  var btn = document.querySelector('.pw-toggle'), input = document.getElementById('password');
  btn.addEventListener('click', function () {
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show);
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.querySelector('.eye-on').hidden = show;
    btn.querySelector('.eye-off').hidden = !show;
    input.focus();
  });
})();
</script>
</body>
</html>
