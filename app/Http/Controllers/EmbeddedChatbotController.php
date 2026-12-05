<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EmbeddedChatbotController extends Controller
{
    public function script(): Response
    {
        return response()
            ->view('widgets.chatbot-script')
            ->header('Content-Type', 'application/javascript; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function frame(Request $request): Response
    {
        $previewChatbotId = preg_match('/^[A-Za-z0-9]{32,40}$/', (string) $request->query('chatbot_id'))
            ? (string) $request->query('chatbot_id')
            : null;

        return response()
            ->view('widgets.chatbot-frame', compact('previewChatbotId'))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store')
            ->header('Content-Security-Policy', "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; frame-ancestors *")
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
