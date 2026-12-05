<?php

namespace Tests\Feature;

use App\Models\AiChatbot;
use App\Services\AiChatbotService;
use App\Services\AiChatbotUsageService;
use App\Services\AiKnowledgeService;
use App\Services\GeminiApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class GeminiChatbotRequestTest extends TestCase
{
    public function test_connection_test_sends_the_full_chat_payload_and_owner_key(): void
    {
        $chatbot = new AiChatbot(['user_id' => 7, 'name' => 'Example business', 'chatbot_name' => 'Example assistant']);
        $chatbot->id = 12;
        $knowledge = Mockery::mock(AiKnowledgeService::class);
        $knowledge->shouldReceive('contextForGemini')->once()->with(7, $chatbot)->andReturn('Contact us at hello@example.test.');
        $gemini = new GeminiApiService;
        $service = new AiChatbotService($knowledge, $gemini, Mockery::mock(AiChatbotUsageService::class));
        $payload = $service->buildPayload($chatbot, 'How can I contact you?');

        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Contact hello@example.test.']]]]],
        ])]);

        $result = $gemini->testApiKey('owner-test-key', 'gemini-flash-latest', $payload);

        $this->assertTrue($result['ok']);
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('x-goog-api-key', 'owner-test-key')
                && str_contains($request->url(), '/models/gemini-flash-latest:generateContent')
                && str_contains($request['systemInstruction']['parts'][0]['text'], 'hello@example.test')
                && $request['contents'][0]['parts'][0]['text'] === 'How can I contact you?'
                && $request['generationConfig'] === ['maxOutputTokens' => 300];
        });
    }

    public function test_http_success_without_an_answer_does_not_pass_the_connection_test(): void
    {
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => []])]);

        $result = (new GeminiApiService)->testApiKey('owner-test-key', 'gemini-flash-latest');

        $this->assertFalse($result['ok']);
        $this->assertSame('The chatbot could not produce a response right now.', $result['message']);
    }

    public function test_portal_test_reports_upstream_status_without_provider_body_or_credentials(): void
    {
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'private-provider-body owner-test-key'],
        ], 400)]);
        Log::shouldReceive('warning')->once()->with('Chatbot Gemini request failed.', ['upstream_status' => 400]);

        $result = (new GeminiApiService)->testApiKey('owner-test-key', 'gemini-flash-latest');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('HTTP 400', $result['message']);
        $this->assertStringNotContainsString('owner-test-key', json_encode($result));
        $this->assertStringNotContainsString('private-provider-body', json_encode($result));
    }

    public function test_quota_failure_keeps_visitor_response_safe(): void
    {
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'private quota details']], 429)]);
        Log::shouldReceive('warning')->once()->with('Chatbot Gemini request failed.', ['upstream_status' => 429]);

        $result = (new GeminiApiService)->generateResponse('owner-test-key', 'gemini-flash-latest', ['contents' => []]);

        $this->assertSame(429, $result['status']);
        $this->assertSame('The chatbot is busy right now. Please try again shortly.', $result['message']);
        $this->assertStringNotContainsString('private quota details', json_encode($result));
    }

    public function test_depleted_billing_credit_is_reported_to_the_owner_without_retrying(): void
    {
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'private billing details'],
        ], 402)]);
        Log::shouldReceive('warning')->once()->with('Chatbot Gemini request failed.', ['upstream_status' => 402]);

        $result = (new GeminiApiService)->testApiKey('owner-test-key', 'gemini-flash-latest');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('HTTP 402', $result['message']);
        $this->assertStringContainsString('prepaid credit balance is depleted', $result['message']);
        $this->assertStringNotContainsString('private billing details', json_encode($result));
        Http::assertSentCount(1);
    }
}
