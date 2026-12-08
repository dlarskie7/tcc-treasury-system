<?php
declare(strict_types=1);

/**
 * Front controller — the ONLY PHP file the web server runs directly.
 * .htaccess sends every request that is not a real file (CSS, JS, images) here,
 * and the router decides which controller handles it.
 */

require __DIR__ . '/app/bootstrap.php';

(new App\Core\App())->run();
