<?php
declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Csrf;
use App\Core\MiddlewareInterface;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Every POST must carry the session's CSRF token (csrf_field() in each form).
 * Applied by the router to ALL POST routes, so no form can forget it.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost() && !Csrf::verify($request)) {
            Session::flash('Your session expired. Please reload the page and try again.', 'error');
            return Response::redirect($this->backUrl($request));
        }
        return $next($request);
    }

    /** Back to the page the form came from (only if it is on this site), else the login page. */
    private function backUrl(Request $request): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($referer !== '' && $host !== '' && parse_url($referer, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
            return $referer;
        }
        return url('');
    }
}
