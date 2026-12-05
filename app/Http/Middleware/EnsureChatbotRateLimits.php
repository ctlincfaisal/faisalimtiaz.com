<?php

namespace App\Http\Middleware;

use App\Models\AiChatbot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureChatbotRateLimits
{
    public function handle(Request $request, Closure $next): Response
    {
        $chatbot = AiChatbot::query()->where('public_id', (string) $request->route('publicId'))->first();

        if (! $chatbot || ! $chatbot->is_active) {
            return $next($request);
        }

        $visitorSessionId = (string) $request->input('visitor_session_id', 'config');
        $ip = (string) ($request->ip() ?: 'unknown');
        $publicId = (string) $chatbot->public_id;
        $keys = [
            'ai-chatbot:global:'.$ip => (int) config('services.gemini.limits.global_per_minute', 60),
            'ai-chatbot:chatbot:'.$chatbot->id => (int) config('services.gemini.limits.chatbot_per_minute', 30),
            'ai-chatbot:owner:'.$chatbot->user_id => (int) config('services.gemini.limits.owner_per_minute', 120),
        ];

        if ($request->isMethod('POST')) {
            $keys['ai-chatbot:visitor:'.hash('sha256', $publicId.'|'.$visitorSessionId.'|'.$ip)] = (int) config('services.gemini.limits.visitor_per_minute', 10);
        }

        foreach ($keys as $key => $limit) {
            if ($limit > 0 && RateLimiter::tooManyAttempts($key, $limit)) {
                return response()->json([
                    'message' => 'The chatbot is receiving too many requests. Please try again shortly.',
                ], 429)->header('Retry-After', (string) RateLimiter::availableIn($key));
            }
        }

        foreach ($keys as $key => $limit) {
            if ($limit > 0) {
                RateLimiter::hit($key, 60);
            }
        }

        return $next($request);
    }
}
