<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('chatbot_id')->constrained('ai_chatbots')->cascadeOnDelete();
            $table->string('visitor_session_id', 80);
            $table->string('website_origin', 255)->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('last_activity_at')->useCurrent()->index();
            $table->timestamps();

            $table->unique(['chatbot_id', 'visitor_session_id'], 'ai_conversation_chatbot_visitor_unique');
            $table->index(['user_id', 'chatbot_id', 'last_activity_at'], 'ai_conversation_tenant_activity_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversation_sessions');
    }
};
