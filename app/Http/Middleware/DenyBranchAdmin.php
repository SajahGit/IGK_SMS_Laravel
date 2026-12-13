<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DenyBranchAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isBranchAdmin(), 403, 'Institution-level action.');

        return $next($request);
    }
}
