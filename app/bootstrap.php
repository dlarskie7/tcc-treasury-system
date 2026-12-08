<?php
declare(strict_types=1);

/**
 * Bootstrap: constants, class autoloading, configuration and view helpers.
 * Required once by index.php (and by the test runner).
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', APP_ROOT . '/app');

date_default_timezone_set('Asia/Manila');

require APP_PATH . '/Core/Autoloader.php';
App\Core\Autoloader::register('App\\', APP_PATH);

// Database credentials + SESSION_TIMEOUT (config/env.php is not committed; see env.example.php)
require APP_ROOT . '/config/env.php';

require APP_PATH . '/helpers.php';
