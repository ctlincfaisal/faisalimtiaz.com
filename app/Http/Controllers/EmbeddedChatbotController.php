<?php

namespace App\Http\Controllers;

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

    public function frame(): Response
    {
        return response()
            ->view('widgets.chatbot-frame')
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store')
            ->header('Content-Security-Policy', "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; frame-ancestors *")
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
