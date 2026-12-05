<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureChatbotOriginAllowed;
use App\Http\Middleware\EnsureChatbotRateLimits;
use App\Http\Controllers\PublicAiChatbotController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::post('getallcontacts', 'App\Http\Controllers\MainController@getcontacts');

Route::options('chatbot/{publicId}/{endpoint?}', fn () => response()->noContent())
    ->middleware(EnsureChatbotOriginAllowed::class)
    ->where('publicId', '[A-Za-z0-9]{32,40}')
    ->where('endpoint', 'config|message');

Route::get('chatbot/{publicId}/config', [PublicAiChatbotController::class, 'configuration'])
    ->middleware([EnsureChatbotOriginAllowed::class, EnsureChatbotRateLimits::class, 'throttle:chatbot'])
    ->where('publicId', '[A-Za-z0-9]{32,40}')
    ->name('api.chatbot.config');

Route::post('chatbot/{publicId}/message', [PublicAiChatbotController::class, 'message'])
    ->middleware([EnsureChatbotOriginAllowed::class, EnsureChatbotRateLimits::class, 'throttle:chatbot'])
    ->where('publicId', '[A-Za-z0-9]{32,40}')
    ->name('api.chatbot.message');
