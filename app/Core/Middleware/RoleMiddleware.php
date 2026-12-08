<?php
declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\MiddlewareInterface;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Domain\Role;

/**
 * Only a logged-in, active user with the required role (or one of the allowed roles) may continue.
 * Anyone else is logged out and sent to the login page.
 */
final class RoleMiddleware implements MiddlewareInterface
{
    /** @param Role[] $roles */
    public function __construct(private array $roles, private Auth $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (!in_array($this->auth->role(), $this->roles, true)) {
            Session::destroy();
            return Response::redirect(url(''));
        }
        return $next($request);
    }
}
