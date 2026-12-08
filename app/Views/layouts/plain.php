<?php /** Bare page (no sidebar) for error pages. Variables: $pageTitle, $content. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> - TCC Treasury System</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/treasury.css')) ?>">
<link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>">
</head>
<body>
<div class="content" style="max-width:560px; margin:80px auto;">
  <?= $content ?>
</div>
</body>
</html>
