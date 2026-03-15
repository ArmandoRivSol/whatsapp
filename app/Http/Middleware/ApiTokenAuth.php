<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $auth = $request->header('Authorization', '');
        if (!preg_match('/^Bearer\s+(.*)$/i', $auth, $m)) {
            return response()->json(['ok' => false, 'error' => 'Missing Bearer token'], 401);
        }

        $plain = trim($m[1]);
        if ($plain === '') {
            return response()->json(['ok' => false, 'error' => 'Empty token'], 401);
        }

        $hash = hash('sha256', $plain);
        $token = ApiToken::where('token_hash', $hash)->with('user')->first();
        if (!$token || !$token->user) {
            return response()->json(['ok' => false, 'error' => 'Invalid token'], 401);
        }

        // Mark last used
        $token->forceFill(['last_used_at' => now()])->save();

        Auth::login($token->user);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
