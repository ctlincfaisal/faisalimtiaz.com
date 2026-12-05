<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiApiService
{
    /**
     * Verify that a key can call the configured Gemini generateContent model.
     * The key is sent only in the request header and is never logged or returned.
     */
    public function testApiKey(string $apiKey, ?string $model = null): array
    {
        $model = $model ?: config('services.gemini.model', 'gemini-2.5-flash');
        $result = $this->request($apiKey, $model, [
                    'contents' => [[
                        'parts' => [[
                            'text' => 'Reply with the single word OK.',
                        ]],
                    ]],
                ]);

        if ($result['ok']) {
            return [
                'ok' => true,
                'message' => 'Gemini API key verified successfully.',
            ];
        }

        return [
            'ok' => false,
            'message' => $this->adminErrorMessage($result['status']),
        ];
    }

    /**
     * Generate one response using the caller's already-decrypted tenant key.
     * Credentials are sent only in the x-goog-api-key header and are never
     * included in a return value, exception message, or log entry.
     */
    public function generateResponse(string $apiKey, string $model, array $payload): array
    {
        $result = $this->request($apiKey, $model, $payload);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'status' => $this->visitorStatus($result['status']),
                'message' => $this->visitorErrorMessage($result['status']),
            ];
        }

        $text = collect(data_get($result['data'], 'candidates.0.content.parts', []))
            ->pluck('text')
            ->filter(fn ($part) => is_string($part) && trim($part) !== '')
            ->map(fn (string $part) => trim($part))
            ->implode("\n");

        if ($text === '') {
            return [
                'ok' => false,
                'status' => 502,
                'message' => 'The chatbot could not produce a response right now.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'text' => $text,
        ];
    }

    private function request(string $apiKey, string $model, array $payload): array
    {
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
            .rawurlencode($model)
            .':generateContent';

        try {
            $response = Http::connectTimeout(5)
                ->timeout(20)
                ->acceptJson()
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => trim($apiKey),
                ])
                ->post($endpoint, $payload);
        } catch (\Throwable) {
            return [
                'ok' => false,
                'status' => 599,
                'data' => [],
            ];
        }

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'data' => $response->json() ?: [],
        ];
    }

    private function adminErrorMessage(int $status): string
    {
        return match (true) {
            $status === 599 => 'Gemini could not be reached. Please try again in a moment.',
            in_array($status, [401, 403], true) => 'Gemini rejected this API key. Check that it is active and has Gemini API access.',
            $status === 404 => 'The configured Gemini model is unavailable for this key.',
            $status === 429 => 'Gemini quota was reached. Please try again later or check the key limits.',
            default => 'Gemini could not verify this API key. Please check the key and try again.',
        };
    }

    private function visitorStatus(int $status): int
    {
        return match (true) {
            $status === 429 => 429,
            $status === 599 => 504,
            default => 502,
        };
    }

    private function visitorErrorMessage(int $status): string
    {
        return match (true) {
            $status === 429 => 'The chatbot is busy right now. Please try again shortly.',
            $status === 599 => 'The chatbot is taking too long to respond. Please try again.',
            default => 'The chatbot is temporarily unavailable. Please try again later.',
        };
    }
}
