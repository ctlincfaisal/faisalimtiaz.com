<?php

namespace Tests\Unit;

use App\Models\MarketingAccount;
use App\Models\User;
use Tests\TestCase;

class AiChatbotPlanAccessTest extends TestCase
{
    public function test_ai_chatbot_is_available_only_when_the_account_plan_is_paid(): void
    {
        $free = new User;
        $free->setRelation('account', new MarketingAccount(['plan' => 'free']));

        $growth = new User;
        $growth->setRelation('account', new MarketingAccount(['plan' => 'growth']));

        $scale = new User;
        $scale->setRelation('account', new MarketingAccount(['plan' => 'scale']));

        $this->assertFalse($free->hasPaidMarketingPlan());
        $this->assertTrue($growth->hasPaidMarketingPlan());
        $this->assertTrue($scale->hasPaidMarketingPlan());
    }
}
