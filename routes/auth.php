<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\NotificationController;
use App\Core\Router;

/** Login / logout (no login needed) and the pages every signed-in role has (notifications, my account). */
return function (Router $router): void {
    $router->get('', [AuthController::class, 'showLogin']);
    $router->get('login', [AuthController::class, 'showLogin']);
    $router->post('login', [AuthController::class, 'login']);
    $router->get('logout', [AuthController::class, 'logout']);

    $router->group(['middleware' => ['role:admin,treasury,student']], function (Router $r): void {
        $r->get('notifications', [NotificationController::class, 'index']);
        $r->post('notifications/read-all', [NotificationController::class, 'readAll']);
        $r->post('notifications/{id}/open', [NotificationController::class, 'open']);
        $r->get('account', [AccountController::class, 'index']);
        $r->post('account/password', [AccountController::class, 'changePassword']);
    });
};
