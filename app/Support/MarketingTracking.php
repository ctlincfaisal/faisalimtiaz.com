<?php

namespace App\Support;

use Illuminate\Support\Str;

final class MarketingTracking
{
    public static function url(string $routeName, array $parameters): string
    {
        $trackingBaseUrl = trim((string) config('marketing.tracking_base_url'));

        if ($trackingBaseUrl === '') {
            return route($routeName, $parameters, true);
        }

        return rtrim($trackingBaseUrl, '/').'/'.ltrim(route($routeName, $parameters, false), '/');
    }

    /**
     * Add campaign attribution to links in an HTML email without changing
     * non-web links or removing unrelated query parameters.
     */
    public static function decorateEmailLinks(string $html, string $campaignName, string $trackingId): string
    {
        $campaign = Str::slug($campaignName) ?: 'direct-email';
        $linkNumber = 0;

        return preg_replace_callback(
            '/(<a\b[^>]*\bhref\s*=\s*)(["\'])(.*?)\2/is',
            static function (array $match) use (&$linkNumber, $campaign, $trackingId): string {
                $href = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if (! preg_match('/^https?:\/\//i', $href)) {
                    return $match[0];
                }

                $linkNumber++;
                $trackedHref = self::withQueryParameters($href, [
                    'utm_source' => 'email',
                    'utm_medium' => 'email',
                    'utm_campaign' => $campaign,
                    'utm_content' => 'link-'.$linkNumber,
                    'utm_id' => $trackingId,
                ]);

                return $match[1].$match[2].htmlspecialchars(
                    $trackedHref,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ).$match[2];
            },
            $html
        ) ?? $html;
    }

    public static function decoratePlainTextLinks(string $text, string $campaignName, string $trackingId): string
    {
        $campaign = Str::slug($campaignName) ?: 'direct-email';
        $linkNumber = 0;

        return preg_replace_callback(
            '~https?://[^\s<>"\']+~i',
            static function (array $match) use (&$linkNumber, $campaign, $trackingId): string {
                $linkNumber++;
                $trailing = '';
                $url = rtrim($match[0], '.,!?;:)');
                $trailing = substr($match[0], strlen($url));

                return self::withQueryParameters($url, [
                    'utm_source' => 'email',
                    'utm_medium' => 'email',
                    'utm_campaign' => $campaign,
                    'utm_content' => 'link-'.$linkNumber,
                    'utm_id' => $trackingId,
                ]).$trailing;
            },
            $text
        ) ?? $text;
    }

    private static function withQueryParameters(string $url, array $parameters): string
    {
        $fragment = '';
        $fragmentPosition = strpos($url, '#');

        if ($fragmentPosition !== false) {
            $fragment = substr($url, $fragmentPosition);
            $url = substr($url, 0, $fragmentPosition);
        }

        $queryPosition = strpos($url, '?');
        $baseUrl = $queryPosition === false ? $url : substr($url, 0, $queryPosition);
        $existingQuery = $queryPosition === false ? '' : substr($url, $queryPosition + 1);
        $queryParameters = [];

        if ($existingQuery !== '') {
            parse_str($existingQuery, $queryParameters);
        }

        $query = http_build_query(array_merge($queryParameters, $parameters), '', '&', PHP_QUERY_RFC3986);

        return $baseUrl.'?'.$query.$fragment;
    }
}
