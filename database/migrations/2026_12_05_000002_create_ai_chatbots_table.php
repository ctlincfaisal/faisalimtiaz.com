<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chatbots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('public_id', 40)->unique();
            $table->string('name', 120);
            $table->string('chatbot_name', 120);
            $table->string('website_domain', 255);
            $table->text('gemini_api_key')->nullable();
            $table->string('gemini_model', 100)->default('gemini-3.5-flash-lite');
            $table->text('welcome_message');
            $table->string('primary_color', 7)->default('#10b981');
            $table->text('contact_url')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            // One chatbot per user for now. Drop this constraint when the UI
            // grows into a multi-chatbot selector.
            $table->unique('user_id', 'ai_chatbots_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chatbots');
    }
};
