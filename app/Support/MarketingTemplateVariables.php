<?php

namespace App\Support;

use App\Models\MarketingLead;

final class MarketingTemplateVariables
{
    public static function replace(
        string $value,
        ?int $marketingAccountId,
        string $recipient,
        bool $escapeHtml = false,
    ): string {
        $leadQuery = MarketingLead::query()->where('email', strtolower(trim($recipient)));

        if ($marketingAccountId !== null) {
            $leadQuery->where('marketing_account_id', $marketingAccountId);
        } else {
            $leadQuery->whereNull('marketing_account_id');
        }

        $lead = $leadQuery->first();
        $format = static function (?string $value) use ($escapeHtml): string {
            $value = $value ?: '';

            return $escapeHtml
                ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                : $value;
        };

        return strtr($value, [
            '{{first_name}}' => $format($lead?->first_name),
            '{{last_name}}' => $format($lead?->last_name),
            '{{company}}' => $format($lead?->company),
            '{{email}}' => $format(strtolower(trim($recipient))),
        ]);
    }
}
