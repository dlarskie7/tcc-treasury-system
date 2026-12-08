<?php
declare(strict_types=1);

use App\Controllers\Student\ClearanceController;
use App\Controllers\Student\DashboardController;
use App\Controllers\Student\PaymentController;
use App\Controllers\Student\StatementController;
use App\Core\Router;

/** Student-only routes: read-only views of the student's own balance, payments and clearance. */
return function (Router $router): void {
    $router->group(['prefix' => 'student', 'middleware' => ['role:student']], function (Router $r): void {
        $r->get('dashboard', [DashboardController::class, 'index']);
        $r->get('statement', [StatementController::class, 'index']);
        $r->get('statement/pdf', [StatementController::class, 'pdf']);
        $r->get('payments', [PaymentController::class, 'index']);
        $r->get('payments/pdf', [PaymentController::class, 'historyPdf']);
        $r->get('payments/{id}/pdf', [PaymentController::class, 'receiptPdf']);
        $r->get('clearance', [ClearanceController::class, 'index']);
        $r->get('clearance/{id}/pdf', [ClearanceController::class, 'pdf']);
    });
};
