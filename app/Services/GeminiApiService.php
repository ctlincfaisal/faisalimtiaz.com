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
        $model = $model ?: config('services.gemini.model', 'gemini-3.5-flash-lite');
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
                'message' => $this->adminErrorMessage($result['status'], $model),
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

    private function adminErrorMessage(int $status, string $model): string
    {
        return match (true) {
            $status === 599 => 'Gemini could not be reached. Please try again in a moment.',
            $status === 400 => 'Gemini rejected the request (HTTP 400). Confirm the key was created in Google AI Studio, its project has Gemini API access, and model '.$model.' is available.',
            $status === 401 => 'Gemini rejected this API key (HTTP 401). Create a new key in Google AI Studio and ensure it belongs to a project with Gemini API access.',
            $status === 403 => 'Gemini denied this API key (HTTP 403). Check API restrictions and make sure server-side requests from this application are allowed.',
            $status === 404 => 'The Gemini model '.$model.' is unavailable for this key or project. Choose a supported model and try again.',
            $status === 429 => 'Gemini quota or rate limits were reached. Check the key’s AI Studio limits and try again later.',
            $status >= 500 => 'Gemini is temporarily unavailable. Please try again later.',
            default => 'Gemini could not verify this API key (HTTP '.$status.'). Please check the key and project configuration.',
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
