<?php

namespace Siteinel\GuardUi\Tests;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Stands in for the role middleware of the host. */
final class AdminOnly
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        abort_unless($request->user()?->getAttribute('role') === $role, 403);

        return $next($request);
    }
}
