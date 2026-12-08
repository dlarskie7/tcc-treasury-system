<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\ActivityLog;

/** Admin › Activity Logs: who did what (every payment, void, assessment, account change …). Read-only. */
final class ActivityLogController extends Controller
{
    public function index(): Response
    {
        $model = new ActivityLog();
        $f = array_filter([
            'q' => $this->request->string('q'),
            'role' => $this->request->string('role'),
            'action' => $this->request->string('action'),
            'from' => $this->date('from') ?? '',
            'to' => $this->date('to') ?? '',
        ], static fn($v) => $v !== '');
        [$page, $per, $offset] = $this->paging(25);
        $total = $model->countFiltered($f);
        return $this->view('admin/activity-logs/index', [
            'filters' => $f, 'rows' => $model->page($f, $per, $offset), 'actions' => $model->distinctActions(),
            'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
        ], 'Activity Logs', 'activity_logs');
    }
}
