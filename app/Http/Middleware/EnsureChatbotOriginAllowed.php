<?php

namespace App\Http\Middleware;

use App\Models\AiChatbot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureChatbotOriginAllowed
{
    public function handle(Request $request, Closure $next): Response
    {
        $publicId = (string) $request->route('publicId');
        $chatbot = AiChatbot::query()->where('public_id', $publicId)->first();

        if (! $chatbot) {
            return response()->json(['message' => 'This chatbot is not available.'], 404);
        }

        $origin = $request->headers->get('Origin');

        $isPortalOrigin = $origin !== null && $this->isApplicationOrigin($origin);

        if ($origin !== null && ! $isPortalOrigin && ! $this->isAllowedOrigin($origin, (string) $chatbot->website_domain)) {
            return response()->json(['message' => 'This website is not allowed to use this chatbot.'], 403);
        }

        if ($request->isMethod('OPTIONS')) {
            $response = response()->noContent();
        } else {
            $response = $next($request);
        }

        if ($origin !== null) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept');
            $response->headers->set('Access-Control-Max-Age', '600');
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }

    private function isApplicationOrigin(string $origin): bool
    {
        $applicationOrigin = rtrim((string) config('app.url'), '/');

        return $applicationOrigin !== '' && rtrim($origin, '/') === $applicationOrigin;
    }

    private function isAllowedOrigin(string $origin, string $configuredDomain): bool
    {
        if ($origin === 'null' || ! filter_var($origin, FILTER_VALIDATE_URL)) {
            return false;
        }

        $originParts = parse_url($origin);
        if (! is_array($originParts) || ! isset($originParts['scheme'], $originParts['host'])) {
            return false;
        }

        $configuredDomain = trim(strtolower($configuredDomain));
        $hasConfiguredScheme = (bool) preg_match('#^https?://#i', $configuredDomain);
        $configuredParts = parse_url($hasConfiguredScheme ? $configuredDomain : 'https://'.$configuredDomain);

        if (! is_array($configuredParts) || empty($configuredParts['host'])) {
            return false;
        }

        $configuredHost = strtolower($configuredParts['host']);

        if (strtolower($originParts['host']) !== $configuredHost) {
            return false;
        }

        if ($hasConfiguredScheme && strtolower($originParts['scheme']) !== strtolower($configuredParts['scheme'])) {
            return false;
        }

        if ($hasConfiguredScheme && isset($configuredParts['port'])
            && (int) ($originParts['port'] ?? 0) !== (int) $configuredParts['port']) {
            return false;
        }

        if (isset($configuredParts['port']) && ! isset($originParts['port'])) {
            return false;
        }

        // A domain without an explicit scheme defaults to HTTPS. Plain HTTP is
        // allowed only for local development hosts.
        if (! $hasConfiguredScheme
            && strtolower($originParts['scheme']) !== 'https'
            && ! in_array(strtolower($originParts['host']), ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        return true;
    }
}
