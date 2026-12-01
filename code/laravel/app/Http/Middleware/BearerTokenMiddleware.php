<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BearerTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = trim($request->header('Authorization', ''));

        if ($authorization === '') {
            return response()->json(['error' => 'Missing bearer token'], 401);
        }

        if (! preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $authorization, $matches)) {
            return response()->json(['error' => 'Invalid or expired bearer token'], 403);
        }

        $token = ApiToken::where('token_hash', hash('sha256', $matches[1]))
            ->where('expires_at', '>', now())
            ->first();

        if (! $token) {
            return response()->json(['error' => 'Invalid or expired bearer token'], 403);
        }

        $request->attributes->set('api_token', $token);
        $request->attributes->set('api_user_id', (int) $token->user_id);

        return $next($request);
    }
}
