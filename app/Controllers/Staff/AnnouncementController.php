<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Response;
use App\Domain\Role;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;

/** Announcements — {panel}/announcements. Treasury posts to students / everyone; the admin can post to anyone and remove any post. */
final class AnnouncementController extends Controller
{
    private Announcement $announcements;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->announcements = new Announcement();
    }

    public function index(): Response
    {
        $audiences = Announcement::AUDIENCES;
        if ($this->isTreasury()) {
            unset($audiences['treasury']);
        }
        return $this->view('staff/announcements/index', [
            'rows' => $this->announcements->allWithAuthor(),
            'audiences' => $audiences,
            'isAdmin' => $this->auth->role() === Role::Admin,
            'me' => $this->auth->id(),
        ], 'Announcements', 'announcements');
    }

    public function store(): Response
    {
        $title = mb_substr($this->request->string('title'), 0, 150);
        $body = mb_substr(trim((string) $this->request->post('body', '')), 0, 4000);
        $audience = $this->request->string('audience');
        $base = $this->panel . '/announcements';
        if ($title === '' || $body === '') {
            return $this->redirectWithInput($base, 'Title and message are required.');
        }
        if (!isset(Announcement::AUDIENCES[$audience]) || ($this->isTreasury() && $audience === 'treasury')) {
            return $this->redirectWithInput($base, 'Choose who should see this announcement.');
        }
        $this->announcements->create(['title' => $title, 'body' => $body, 'audience' => $audience, 'posted_by' => $this->auth->id()]);

        $roles = match ($audience) { 'students' => ['student'], 'treasury' => ['treasury'], default => ['student', 'treasury'] };
        $ids = array_diff((new User())->activeIdsByRoles($roles), [$this->auth->id()]);
        (new Notification())->sendMany($ids, 'Announcement: ' . $title, mb_substr($body, 0, 200), $this->panelHome($roles));
        $this->log('post_announcement', "Posted: $title (" . Announcement::AUDIENCES[$audience] . ')');
        return $this->redirectWith($base, 'Announcement posted and everyone concerned was notified.');
    }

    /** Where the notification takes people (all recipients of one post share the dashboard of their role; a mixed post uses the login redirect). */
    private function panelHome(array $roles): string
    {
        return count($roles) === 1 ? $roles[0] . '/dashboard' : '';
    }

    public function destroy(int $id): Response
    {
        $a = $this->announcements->find($id);
        $base = $this->panel . '/announcements';
        if (!$a) {
            return $this->notFound('Announcement not found');
        }
        if ($this->auth->role() !== Role::Admin && (int) $a['posted_by'] !== $this->auth->id()) {
            return $this->redirectWith($base, 'You can only remove your own announcements.', 'error');
        }
        $this->announcements->delete($id);
        $this->log('delete_announcement', 'Removed: ' . $a['title']);
        return $this->redirectWith($base, 'Announcement removed.');
    }
}
