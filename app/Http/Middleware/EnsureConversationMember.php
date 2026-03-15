<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Conversation;

class EnsureConversationMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $conversation = $request->route('conversation');
        if ($conversation instanceof Conversation) {
            if (!$conversation->participants()->where('user_id', $request->user()->id)->exists()) {
                abort(403);
            }
        }
        return $next($request);
    }
}
