<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogAuthenticatedRequest
{

    public function handle(Request $request, Closure $next, ): Response
    {
        $logger = Log::stack([config('logging.default'), 'auth']);

        $logger->info('Auth API request start', [
            'user_id' => $request->user()?->getAuthIdentifier(),
            'method' => $request->method(),
            'route' => $request->route()->uri(),
        ]);

        $response = $next($request);

        $logger->info('Auth API request end', [
            'user_id' => $request->user()?->getAuthIdentifier(),
            'method' => $request->method(),
            'route' => $request->route()->uri(),
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}
