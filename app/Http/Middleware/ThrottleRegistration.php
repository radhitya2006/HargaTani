<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

final class ThrottleRegistration
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->isMethod('POST') && $request->routeIs('register.store')
            ? app(ThrottleRequests::class)->handle($request, $next, 5, 1, 'registration:')
            : $next($request);
    }
}
