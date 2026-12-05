<?php

namespace App\Http\Controllers;

use App\Models\AiChatbot;
use App\Models\AiConversationSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AiConversationController extends Controller
{
    public function destroy(int $conversation): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = AiChatbot::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        AiConversationSession::query()
            ->forTenant($user->id, $chatbot)
            ->whereKey($conversation)
            ->firstOrFail()
            ->delete();

        return redirect()
            ->route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'conversations'])
            ->with('marketing_success', 'Conversation deleted.');
    }
}
