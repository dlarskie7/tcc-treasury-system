<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Notification;

/** The bell: a person's own notifications. Always works on the logged-in user only. */
final class NotificationController extends Controller
{
    public function index(): Response
    {
        $model = new Notification();
        return $this->view('notifications/index', ['items' => $model->listFor($this->auth->id())], 'Notifications', 'notifications');
    }

    /** POST notifications/{id}/open — marks it read, then goes to its page. */
    public function open(int $id): Response
    {
        $model = new Notification();
        $n = $model->findFor($id, $this->auth->id());
        if (!$n) {
            return $this->redirect('notifications');
        }
        $model->markRead($id, $this->auth->id());
        $link = (string) ($n['link'] ?? '');
        // a link is always a path inside this app, never an address elsewhere
        if ($link !== '' && !preg_match('#^[a-z0-9/_-]+$#i', $link)) {
            $link = '';
        }
        return $this->redirect($link !== '' ? $link : 'notifications');
    }

    public function readAll(): Response
    {
        (new Notification())->markAllRead($this->auth->id());
        return $this->redirectWith('notifications', 'All notifications marked as read.');
    }
}
