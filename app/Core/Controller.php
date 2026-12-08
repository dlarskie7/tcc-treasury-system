<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\ActivityLog;
use App\Models\Notification;

/**
 * Base class for all controllers. A controller reads the Request, asks Models/Services for data or to make a change,
 * and returns a Response (a rendered View, a PDF or a redirect). It contains no SQL and no HTML.
 */
abstract class Controller
{
    /** Which sidebar to show: 'admin', 'treasury' or 'student' (the signed-in user's role). */
    protected string $panel;

    public function __construct(protected Request $request, protected Auth $auth)
    {
        $this->panel = $auth->role()?->value ?? 'admin';
    }

    /** Renders $template inside the page layout. $nav = the sidebar item to highlight. */
    protected function view(string $template, array $data = [], string $title = '', string $nav = ''): Response
    {
        $data['panel'] = $this->panel;
        $content = View::render($template, $data);
        $html = View::render('layouts/app', [
            'content' => $content,
            'pageTitle' => $title,
            'activeNav' => $nav,
            'panel' => $this->panel,
            'user' => $this->auth->user(),
            'flash' => Session::takeFlash(),
            'unreadNotifications' => (new Notification())->unreadCount($this->auth->id()),
            'currentTerm' => (new \App\Models\Term())->current(),
        ]);
        return Response::html($html);
    }

    protected function redirect(string $path = ''): Response
    {
        return Response::redirect(url($path));
    }

    /** Redirect with a message shown once on the next page. */
    protected function redirectWith(string $path, string $message, string $type = 'success'): Response
    {
        Session::flash($message, $type);
        return $this->redirect($path);
    }

    /** Redirect back to a form with an error, keeping what the user typed (never passwords). */
    protected function redirectWithInput(string $path, string $message, array $input = []): Response
    {
        $input = $input ?: $this->request->allPost();
        foreach (array_keys($input) as $key) {
            if (is_string($key) && (stripos($key, 'password') !== false || $key === 'csrf_token')) {
                unset($input[$key]);
            }
        }
        Session::flashInput($input);
        return $this->redirectWith($path, $message, 'error');
    }

    /** Records an audit-trail entry for the current user. */
    protected function log(string $action, ?string $details = null): void
    {
        (new ActivityLog())->record($this->auth->id(), $action, $details, $this->request->ip());
    }

    protected function notFound(string $message = 'Page not found'): Response
    {
        $html = View::render('layouts/plain', [
            'pageTitle' => '404',
            'content' => View::render('errors/error', ['status' => 404, 'message' => $message]),
        ]);
        return Response::html($html, 404);
    }

    /** The PDF builder, with the office details and the signed-in person's name printed on every page. */
    protected function documents(): \App\Services\Pdf\Documents
    {
        return new \App\Services\Pdf\Documents(
            (new \App\Models\Setting())->allValues(),
            (string) ($this->auth->user()['full_name'] ?? 'System')
        );
    }

    /** The term chosen with ?term=ID, else the current term (null only when no term exists yet). */
    protected function selectedTerm(string $key = 'term'): ?array
    {
        $terms = new \App\Models\Term();
        $id = $this->request->int($key);
        return ($id > 0 ? $terms->find($id) : null) ?? $terms->current();
    }

    /** @return array{0:int,1:int,2:int} page, per-page, offset */
    protected function paging(int $perPage = 20): array
    {
        $page = max(1, $this->request->int('page', 1));
        return [$page, $perPage, ($page - 1) * $perPage];
    }

    /** Is the signed-in person treasury personnel? (money-changing actions) */
    protected function isTreasury(): bool
    {
        return $this->auth->role() === \App\Domain\Role::Treasury;
    }

    /** A money input ("1,500.50") rounded to centavos, or null when it is not a valid amount. */
    protected function money(string $key): ?float
    {
        $raw = str_replace([',', ' '], '', $this->request->string($key));
        if ($raw === '' || !preg_match('/^\d{1,9}(\.\d{1,2})?$/', $raw)) {
            return null;
        }
        return round((float) $raw, 2);
    }

    /** A Y-m-d date from the request, or $default. */
    protected function date(string $key, ?string $default = null): ?string
    {
        $v = $this->request->string($key);
        $d = \DateTime::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : $default;
    }
}
