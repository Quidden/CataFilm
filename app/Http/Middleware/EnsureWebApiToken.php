<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = $request->user();
            $token = $request->session()->get('api_token');
            $tokenId = $request->session()->get('api_token_id');

            $needsToken = !is_string($token)
                || $token === ''
                || !$tokenId
                || $user->tokens()->whereKey($tokenId)->doesntExist();

            if ($needsToken) {
                $newToken = $user->createToken('web-session');
                $request->session()->put('api_token', $newToken->plainTextToken);
                $request->session()->put('api_token_id', $newToken->accessToken->id);
            }
        }

        return $next($request);
    }
}
