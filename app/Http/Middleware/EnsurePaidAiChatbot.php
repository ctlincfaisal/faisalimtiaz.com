<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePaidAiChatbot
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user?->hasPaidMarketingPlan()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'AI Chatbot is available on paid plans. Subscribe to unlock it.',
            ], 403);
        }

        return redirect()
            ->route('marketing', ['tab' => 'settings', 'settings_tab' => 'billing'])
            ->with('marketing_error', 'AI Chatbot is available on paid plans. Subscribe to unlock it.');
    }
}
