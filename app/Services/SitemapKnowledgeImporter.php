<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SitemapKnowledgeImporter
{
    public const MAX_SITEMAPS = 5;
    public const MAX_PAGES = 20;
    public const MAX_ENTRY_CHARACTERS = 12000;
    public const MAX_PREVIEW_CHARACTERS = 50000;

    /**
     * Read a same-host sitemap and turn readable page sections into editable
     * knowledge drafts. This deliberately does not call an AI provider.
     */
    public function preview(string $sitemapUrl, string $configuredDomain): array
    {
        $sitemapUrl = $this->validateUrl($sitemapUrl, $configuredDomain);
        $pageUrls = $this->collectPageUrls($sitemapUrl, $configuredDomain);
        $entries = [];
        $skipped = [];
        $totalCharacters = 0;

        foreach ($pageUrls as $pageUrl) {
            if (count($entries) >= self::MAX_PAGES || $totalCharacters >= self::MAX_PREVIEW_CHARACTERS) {
                break;
            }

            try {
                $html = $this->fetch($pageUrl, $configuredDomain, ['text/html', 'application/xhtml+xml']);
                foreach ($this->extractEntries($html, $pageUrl) as $entry) {
                    $remaining = self::MAX_PREVIEW_CHARACTERS - $totalCharacters;
                    if ($remaining <= 0 || count($entries) >= self::MAX_PAGES) {
                        break 2;
                    }

                    $content = mb_substr($entry['content'], 0, min(self::MAX_ENTRY_CHARACTERS, $remaining));
                    if (mb_strlen($content) < 40) {
                        continue;
                    }

                    $entry['content'] = trim($content);
                    $entries[] = $entry;
                    $totalCharacters += mb_strlen($content);
                }
            } catch (\Throwable $exception) {
                $skipped[] = [
                    'url' => $pageUrl,
                    'reason' => 'The page could not be read.',
                ];
            }
        }

        return [
            'sitemap_url' => $sitemapUrl,
            'pages_found' => count($pageUrls),
            'entries' => $entries,
            'skipped' => $skipped,
        ];
    }

    private function collectPageUrls(string $sitemapUrl, string $configuredDomain): array
    {
        $sitemaps = [$sitemapUrl];
        $pageUrls = [];
        $visitedSitemaps = [];

        while ($sitemaps !== [] && count($visitedSitemaps) < self::MAX_SITEMAPS && count($pageUrls) < self::MAX_PAGES) {
            $current = array_shift($sitemaps);
            if (isset($visitedSitemaps[$current])) {
                continue;
            }

            $visitedSitemaps[$current] = true;
            $xml = $this->fetch($current, $configuredDomain, ['application/xml', 'text/xml', 'application/rss+xml']);
            $document = @simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if (! $document) {
                throw new \RuntimeException('Invalid sitemap XML.');
            }

            $root = strtolower($document->getName());
            if ($root === 'sitemapindex') {
                foreach ($document->sitemap as $sitemap) {
                    $location = trim((string) ($sitemap->loc ?? ''));
                    if ($location !== '' && ! isset($visitedSitemaps[$location]) && count($sitemaps) + count($visitedSitemaps) < self::MAX_SITEMAPS) {
                        $sitemaps[] = $this->validateUrl($location, $configuredDomain);
                    }
                }
                continue;
            }

            foreach ($document->url as $url) {
                $location = trim((string) ($url->loc ?? ''));
                if ($location === '') {
                    continue;
                }

                $location = $this->validateUrl($location, $configuredDomain);
                if (! in_array($location, $pageUrls, true)) {
                    $pageUrls[] = $location;
                }
                if (count($pageUrls) >= self::MAX_PAGES) {
                    break;
                }
            }
        }

        return $pageUrls;
    }

    private function extractEntries(string $html, string $pageUrl): array
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//script|//style|//noscript|//svg|//nav|//footer|//header|//aside|//form|//template') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        $titleNode = $xpath->query('//title')->item(0);
        $pageTitle = $this->cleanText($titleNode?->textContent ?: '');
        $root = $xpath->query('//main|//article|//*[@role="main"]')->item(0) ?: $dom->getElementsByTagName('body')->item(0);
        if (! $root) {
            return [];
        }

        $sections = [];
        $currentHeading = $pageTitle ?: $this->pathTitle($pageUrl);
        $currentLines = [];
        $nodes = $xpath->query('.//h1|.//h2|.//h3|.//h4|.//p|.//li', $root) ?: [];

        foreach ($nodes as $node) {
            $text = $this->cleanText($node->textContent);
            if ($text === '' || mb_strlen($text) < 3) {
                continue;
            }

            $tag = strtolower($node->nodeName);
            if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                if ($currentLines !== []) {
                    $sections[] = [$currentHeading, implode("\n\n", $currentLines)];
                    $currentLines = [];
                }
                $currentHeading = $text;
                continue;
            }

            if ($currentLines === [] || end($currentLines) !== $text) {
                $currentLines[] = $text;
            }
        }

        if ($currentLines !== []) {
            $sections[] = [$currentHeading, implode("\n\n", $currentLines)];
        }

        $category = $this->guessCategory($pageUrl, $pageTitle);
        $entries = [];
        foreach ($sections as [$heading, $content]) {
            $parts = $this->splitContent($content);
            foreach ($parts as $partIndex => $part) {
                $suffix = count($parts) > 1 ? ' — Part '.($partIndex + 1) : '';
                $entries[] = [
                    'category' => $category,
                    'title' => mb_substr(($heading ?: $pageTitle ?: $this->pathTitle($pageUrl)).$suffix, 0, 255),
                    'content' => $part,
                    'source_url' => $pageUrl,
                ];
            }
        }

        return $entries;
    }

    private function splitContent(string $content): array
    {
        $paragraphs = preg_split('/\n{2,}/', trim($content)) ?: [];
        $parts = [];
        $current = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') continue;

            if (mb_strlen($paragraph) > self::MAX_ENTRY_CHARACTERS) {
                if ($current !== '') {
                    $parts[] = $current;
                    $current = '';
                }

                for ($offset = 0, $length = mb_strlen($paragraph); $offset < $length; $offset += self::MAX_ENTRY_CHARACTERS) {
                    $parts[] = trim(mb_substr($paragraph, $offset, self::MAX_ENTRY_CHARACTERS));
                }

                continue;
            }

            $candidate = $current === '' ? $paragraph : $current."\n\n".$paragraph;
            if ($current !== '' && mb_strlen($candidate) > self::MAX_ENTRY_CHARACTERS) {
                $parts[] = $current;
                $current = $paragraph;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') $parts[] = $current;
        return $parts;
    }

    private function fetch(string $url, string $configuredDomain, array $contentTypes): string
    {
        $response = Http::connectTimeout(3)
            ->timeout(8)
            ->withoutRedirecting()
            ->withHeaders(['Accept' => implode(', ', $contentTypes)])
            ->get($url);

        if ($response->redirect() && $response->header('Location')) {
            $redirect = $this->validateUrl((string) $response->header('Location'), $configuredDomain);
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->withoutRedirecting()
                ->withHeaders(['Accept' => implode(', ', $contentTypes)])
                ->get($redirect);
        }

        if (! $response->successful()) {
            throw new \RuntimeException('Remote page failed.');
        }

        $contentType = strtolower((string) $response->header('Content-Type'));
        if ($contentType !== '' && ! collect($contentTypes)->contains(fn (string $type) => str_contains($contentType, $type))) {
            throw new \RuntimeException('Unexpected content type.');
        }

        $body = $response->body();
        if (strlen($body) > 2_000_000) {
            throw new \RuntimeException('Remote page is too large.');
        }

        return $body;
    }

    private function validateUrl(string $url, string $configuredDomain): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host'])) {
            throw new \InvalidArgumentException('Enter a valid HTTP or HTTPS sitemap URL.');
        }

        $configured = parse_url(preg_match('#^https?://#i', $configuredDomain) ? $configuredDomain : 'https://'.$configuredDomain);
        if (! is_array($configured) || empty($configured['host']) || strtolower($parts['host']) !== strtolower($configured['host'])) {
            throw new \InvalidArgumentException('The sitemap must use the exact hostname configured for this chatbot.');
        }

        $configuredPort = isset($configured['port']) ? (int) $configured['port'] : null;
        if ($configuredPort !== null && (int) ($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80)) !== $configuredPort) {
            throw new \InvalidArgumentException('The sitemap must use the same port configured for this chatbot.');
        }

        $host = strtolower((string) $parts['host']);
        if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $addresses = gethostbynamel($host) ?: [];
            if (function_exists('dns_get_record')) {
                foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
                    $addresses[] = $record['ip'] ?? $record['ipv6'] ?? null;
                }
            }

            $addresses = array_values(array_filter(array_unique($addresses)));
            if ($addresses === []) {
                throw new \InvalidArgumentException('The sitemap host could not be resolved.');
            }

            foreach ($addresses as $address) {
                if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    throw new \InvalidArgumentException('The sitemap host resolves to a private or reserved network.');
                }
            }
        }

        return $url;
    }

    private function cleanText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function pathTitle(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        return $path === '' ? 'Website information' : ucwords(str_replace(['-', '_', '/'], ' ', basename($path)));
    }

    private function guessCategory(string $url, string $title): string
    {
        $value = strtolower($url.' '.$title);
        return match (true) {
            str_contains($value, 'faq') || str_contains($value, 'frequently') => 'Frequently Asked Questions',
            str_contains($value, 'contact') => 'Contact Information',
            str_contains($value, 'about') || str_contains($value, 'company') => 'About Us',
            str_contains($value, 'service') => 'Services',
            str_contains($value, 'portfolio') || str_contains($value, 'project') || str_contains($value, 'work') => 'Portfolio',
            str_contains($value, 'pricing') || str_contains($value, 'price') => 'Pricing',
            str_contains($value, 'product') => 'Products',
            str_contains($value, 'hours') || str_contains($value, 'opening') => 'Business Hours',
            default => 'Other',
        };
    }
}
