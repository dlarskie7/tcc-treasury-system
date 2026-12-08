<?php
declare(strict_types=1);

namespace App\Core;

/**
 * A middleware runs before the controller. It either lets the request continue
 * (return $next($request)) or stops it by returning its own Response.
 */
interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response;
}
