<?php

namespace App\Http\Controllers;

use App\Models\AiChatbot;
use App\Services\AiChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicAiChatbotController extends Controller
{
    public function configuration(string $publicId): JsonResponse
    {
        $chatbot = AiChatbot::query()
            ->where('public_id', $publicId)
            ->where('is_active', true)
            ->first();

        if (! $chatbot || ($chatbot->user?->account && ! $chatbot->user->hasPaidMarketingPlan())) {
            return response()->json(['message' => 'This chatbot is not available.'], 404)
                ->header('Cache-Control', 'no-store');
        }

        $primaryColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $chatbot->primary_color)
            ? strtolower($chatbot->primary_color)
            : '#10b981';
        $contactUrl = is_string($chatbot->contact_url) && preg_match('#^https?://#i', $chatbot->contact_url)
            ? $chatbot->contact_url
            : null;

        return response()->json([
            'chatbot_name' => $chatbot->chatbot_name,
            'primary_color' => $primaryColor,
            'welcome_message' => $chatbot->welcome_message,
            'suggested_questions' => $chatbot->suggestedQuestions(),
            'contact_url' => $contactUrl,
            'privacy_notice' => $chatbot->conversation_logging_enabled
                ? 'Messages may be stored for up to 30 days and processed by an AI provider.'
                : 'Messages are processed by an AI provider and are not permanently stored by this chatbot.',
            'message_url' => route('api.chatbot.message', ['publicId' => $chatbot->public_id]),
        ])->header('Cache-Control', 'no-store');
    }

    public function message(Request $request, string $publicId, AiChatbotService $chatbot): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'max:'.AiChatbotService::MAX_MESSAGE_CHARACTERS],
            'history' => ['nullable', 'array', 'max:'.AiChatbotService::MAX_HISTORY_TURNS],
            'history.*.role' => ['required', 'string', 'in:user,model'],
            'history.*.content' => ['required', 'string', 'max:'.AiChatbotService::MAX_HISTORY_MESSAGE_CHARACTERS],
            'visitor_session_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,80}$/'],
            'website_origin' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please send a valid message.',
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'no-store');
        }

        $result = $chatbot->respond(
            $publicId,
            $validator->validated()['message'],
            $validator->validated()['history'] ?? [],
            $validator->validated()['visitor_session_id'],
            $validator->validated()['website_origin'] ?? $request->headers->get('Origin'),
        );

        return response()->json([
            'message' => $result['message'],
        ], $result['status'])->header('Cache-Control', 'no-store');
    }
}
