<?php
declare(strict_types=1);

use App\Controllers\Staff\AnnouncementController;
use App\Controllers\Staff\BalanceController;
use App\Controllers\Staff\ReportController;
use App\Controllers\Staff\TransactionController;
use App\Core\Router;

/**
 * Pages shared by the Administrator and Treasury panels, registered once under each prefix:
 *   admin/transactions, treasury/transactions, admin/balances, treasury/balances, …
 * The Administrator's view of money is read-only; changing money happens only under treasury/ (routes/treasury.php).
 */
return function (Router $router): void {
    foreach (['admin', 'treasury'] as $panel) {
        $router->group(['prefix' => $panel, 'middleware' => ["role:$panel"]], function (Router $r): void {
            $r->get('transactions', [TransactionController::class, 'index']);
            $r->get('transactions/pdf', [TransactionController::class, 'listPdf']);
            $r->get('transactions/{id}', [TransactionController::class, 'show']);
            $r->get('transactions/{id}/pdf', [TransactionController::class, 'receiptPdf']);

            $r->get('balances', [BalanceController::class, 'index']);
            $r->get('balances/pdf', [BalanceController::class, 'listPdf']);
            $r->get('balances/{id}', [BalanceController::class, 'show']);
            $r->get('balances/{id}/statement', [BalanceController::class, 'statementPdf']);

            $r->get('reports', [ReportController::class, 'index']);
            $r->get('reports/pdf', [ReportController::class, 'pdf']);

            $r->get('announcements', [AnnouncementController::class, 'index']);
            $r->post('announcements', [AnnouncementController::class, 'store']);
            $r->post('announcements/{id}/delete', [AnnouncementController::class, 'destroy']);
        });
    }
};
