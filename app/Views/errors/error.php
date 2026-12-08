<?php /** Variables: $status (404, 405, 500…), $message. */ ?>
<div class="panel" style="text-align:center; padding:40px 24px;">
  <div style="font-size:56px; font-weight:700; color:var(--navy);"><?= e($status) ?></div>
  <p style="margin:8px 0 22px; color:var(--muted);"><?= e($message) ?></p>
  <a href="<?= e(url('')) ?>" class="btn btn-primary">Back to the system</a>
</div>
