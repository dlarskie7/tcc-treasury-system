<?php
declare(strict_types=1);

use App\Controllers\Admin\ActivityLogController;
use App\Controllers\Admin\CourseController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FeeTypeController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\StaffController;
use App\Controllers\Admin\StudentController;
use App\Controllers\Admin\TermController;
use App\Core\Router;

/** Administrator-only routes. */
return function (Router $router): void {
    $router->group(['prefix' => 'admin', 'middleware' => ['role:admin']], function (Router $r): void {
        $r->get('dashboard', [DashboardController::class, 'index']);

        $r->get('students', [StudentController::class, 'index']);
        $r->get('students/{id}/edit', [StudentController::class, 'edit']);
        $r->post('students', [StudentController::class, 'store']);
        $r->post('students/{id}', [StudentController::class, 'update']);
        $r->post('students/{id}/toggle', [StudentController::class, 'toggle']);
        $r->post('students/{id}/password', [StudentController::class, 'resetPassword']);
        $r->post('students/{id}/delete', [StudentController::class, 'destroy']);

        $r->get('staff', [StaffController::class, 'index']);
        $r->get('staff/{id}/edit', [StaffController::class, 'edit']);
        $r->post('staff', [StaffController::class, 'store']);
        $r->post('staff/{id}', [StaffController::class, 'update']);
        $r->post('staff/{id}/toggle', [StaffController::class, 'toggle']);
        $r->post('staff/{id}/password', [StaffController::class, 'resetPassword']);
        $r->post('staff/{id}/delete', [StaffController::class, 'destroy']);

        $r->get('courses', [CourseController::class, 'index']);
        $r->get('courses/{id}/edit', [CourseController::class, 'edit']);
        $r->post('courses', [CourseController::class, 'store']);
        $r->post('courses/{id}', [CourseController::class, 'update']);
        $r->post('courses/{id}/delete', [CourseController::class, 'destroy']);

        $r->get('terms', [TermController::class, 'index']);
        $r->post('terms', [TermController::class, 'store']);
        $r->post('terms/{id}/current', [TermController::class, 'setCurrent']);
        $r->post('terms/{id}/delete', [TermController::class, 'destroy']);

        $r->get('fee-types', [FeeTypeController::class, 'index']);
        $r->get('fee-types/{id}/edit', [FeeTypeController::class, 'edit']);
        $r->post('fee-types', [FeeTypeController::class, 'store']);
        $r->post('fee-types/{id}', [FeeTypeController::class, 'update']);
        $r->post('fee-types/{id}/toggle', [FeeTypeController::class, 'toggle']);
        $r->post('fee-types/{id}/delete', [FeeTypeController::class, 'destroy']);

        $r->get('activity-logs', [ActivityLogController::class, 'index']);
        $r->get('settings', [SettingsController::class, 'index']);
        $r->post('settings', [SettingsController::class, 'update']);
    });
};
