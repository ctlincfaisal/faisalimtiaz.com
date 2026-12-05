<?php

namespace Tests\Feature;

use App\Http\Controllers\AiChatbotController;
use App\Http\Controllers\PublicAiChatbotController;
use App\Models\AiChatbot;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiChatbotSuggestionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // All schema changes and tenant fixtures are confined to a fresh in-memory database.
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('role');
            $table->timestamps();
        });
        foreach ([
            '2026_12_05_000002_create_ai_chatbots_table.php',
            '2026_12_05_000004_add_conversation_logging_to_ai_chatbots_table.php',
            '2026_12_05_000007_add_daily_limits_and_usage_table.php',
            '2026_12_05_000009_add_suggested_questions_to_ai_chatbots_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::create('ai_knowledge', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('chatbot_id')->nullable();
            $table->timestamps();
        });
    }

    private function owner(string $email): User
    {
        return User::create(['name' => 'Owner', 'email' => $email, 'password' => 'test-password', 'role' => 'admin']);
    }

    private function settings(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Example business',
            'chatbot_name' => 'Example assistant',
            'website_domain' => 'example.com',
            'gemini_api_key' => 'fake-test-key',
            'gemini_model' => 'gemini-flash-latest',
            'welcome_message' => 'Welcome!',
            'primary_color' => '#10b981',
            'contact_url' => '',
            'is_active' => true,
            'conversation_logging_enabled' => false,
            'daily_request_limit' => 100,
        ], $overrides);
    }

    private function saveAs(User $user, array $settings): void
    {
        Auth::setUser($user);
        $request = Request::create('/marketing/ai-chatbot', 'POST', $settings);
        $request->setLaravelSession(app('session.store'));
        $response = app(AiChatbotController::class)->update($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_owner_can_save_questions_without_modifying_another_tenant(): void
    {
        $first = $this->owner('first@example.test');
        $second = $this->owner('second@example.test');
        $this->saveAs($second, $this->settings(['suggested_questions' => 'Second owner question?']));
        $otherBot = AiChatbot::where('user_id', $second->id)->firstOrFail();

        $this->saveAs($first, $this->settings([
            'user_id' => $second->id,
            'chatbot_id' => $otherBot->id,
            'suggested_questions' => "  Show me past projects.  \r\n\r\nHow much does it cost?\nShow me past projects.",
        ]));

        $bot = AiChatbot::where('user_id', $first->id)->firstOrFail();
        $this->assertSame(['Show me past projects.', 'How much does it cost?'], $bot->suggestedQuestions());
        $this->assertSame(['Second owner question?'], $otherBot->fresh()->suggestedQuestions());
    }

    public function test_empty_questions_hide_suggestions_and_omitting_field_preserves_defaults(): void
    {
        $owner = $this->owner('owner@example.test');
        $this->saveAs($owner, $this->settings());
        $bot = AiChatbot::where('user_id', $owner->id)->firstOrFail();
        $this->assertSame(AiChatbot::DEFAULT_SUGGESTED_QUESTIONS, $bot->suggestedQuestions());
        $this->saveAs($owner, $this->settings(['suggested_questions' => null]));
        $this->assertSame([], $bot->fresh()->suggestedQuestions());
        $this->saveAs($owner, $this->settings());
        $this->assertSame([], $bot->fresh()->suggestedQuestions());
    }

    public function test_too_many_or_overlong_questions_do_not_change_saved_settings(): void
    {
        $owner = $this->owner('owner@example.test');
        $this->saveAs($owner, $this->settings(['suggested_questions' => 'Original question?']));
        $bot = AiChatbot::where('user_id', $owner->id)->firstOrFail();

        foreach ([implode("\n", range(1, 7)), str_repeat('x', 121)] as $invalid) {
            $this->saveAs($owner, $this->settings(['suggested_questions' => $invalid]));
            $this->assertTrue(session('errors')->has('suggested_questions'));
            $this->assertSame(['Original question?'], $bot->fresh()->suggestedQuestions());
        }
    }

    public function test_public_config_returns_only_that_chatbots_questions_and_no_private_settings(): void
    {
        $first = $this->owner('first@example.test');
        $second = $this->owner('second@example.test');
        $this->saveAs($first, $this->settings(['suggested_questions' => '<img src=x onerror=alert(1)>']));
        $this->saveAs($second, $this->settings(['suggested_questions' => 'Other tenant question?']));
        $bot = AiChatbot::where('user_id', $first->id)->firstOrFail();
        $response = app(PublicAiChatbotController::class)->configuration($bot->public_id);
        $data = $response->getData(true);

        $this->assertSame(['<img src=x onerror=alert(1)>'], $data['suggested_questions']);
        $this->assertArrayNotHasKey('user_id', $data);
        $this->assertArrayNotHasKey('gemini_api_key', $data);
        $this->assertStringNotContainsString('Other tenant question?', $response->getContent());
        $this->assertStringNotContainsString('fake-test-key', $response->getContent());
    }
}
