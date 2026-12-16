<?php

namespace App\Http\Middleware;

use App\Support\AdminNavigation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberAdminListUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        AdminNavigation::rememberIfListRequest($request);

        return $next($request);
    }
}
