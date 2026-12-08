<?php
declare(strict_types=1);

use App\Controllers\Staff\TransactionController;
use App\Controllers\Treasury\AssessmentController;
use App\Controllers\Treasury\ClearanceController;
use App\Controllers\Treasury\DashboardController;
use App\Controllers\Treasury\PaymentController;
use App\Core\Router;

/** Treasury personnel only: the routes that change a student's balance. */
return function (Router $router): void {
    $router->group(['prefix' => 'treasury', 'middleware' => ['role:treasury']], function (Router $r): void {
        $r->get('dashboard', [DashboardController::class, 'index']);

        $r->get('payments/new', [PaymentController::class, 'create']);
        $r->post('payments', [PaymentController::class, 'store']);
        $r->get('payments/{id}/done', [PaymentController::class, 'done']);
        $r->post('transactions/{id}/void', [TransactionController::class, 'void']);

        $r->get('assessment', [AssessmentController::class, 'index']);
        $r->post('assessment/bulk', [AssessmentController::class, 'bulk']);
        $r->post('assessment/charge', [AssessmentController::class, 'charge']);
        $r->post('assessment/charge/{id}/cancel', [AssessmentController::class, 'cancel']);

        $r->get('clearance', [ClearanceController::class, 'index']);
        $r->post('clearance/issue', [ClearanceController::class, 'issue']);
        $r->post('clearance/issue-eligible', [ClearanceController::class, 'issueEligible']);
        $r->post('clearance/{id}/revoke', [ClearanceController::class, 'revoke']);
        $r->get('clearance/{id}/pdf', [ClearanceController::class, 'pdf']);
    });
};
