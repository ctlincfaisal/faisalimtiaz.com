<?php

namespace Tests\Feature;

use App\Services\SitemapKnowledgeImporter;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SitemapKnowledgeImporterTest extends TestCase
{
    public function test_it_reads_same_host_sitemap_content_without_calling_gemini(): void
    {
        Http::fake([
            'http://127.0.0.1/sitemap.xml' => Http::response(
                '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>http://127.0.0.1/about</loc></url></urlset>',
                200,
                ['Content-Type' => 'application/xml'],
            ),
            'http://127.0.0.1/about' => Http::response(
                '<!doctype html><html><head><title>About our company</title><script>alert(1)</script></head><body><nav>Menu only</nav><main><h1>About us</h1><p>We help growing businesses launch reliable digital products.</p><h2>Our approach</h2><p>We work in clear, practical steps with regular communication.</p></main><footer>Footer only</footer></body></html>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            ),
        ]);

        $result = app(SitemapKnowledgeImporter::class)->preview('http://127.0.0.1/sitemap.xml', '127.0.0.1');

        $this->assertSame(1, $result['pages_found']);
        $this->assertCount(2, $result['entries']);
        $this->assertSame('About Us', $result['entries'][0]['category']);
        $this->assertSame('About us', $result['entries'][0]['title']);
        $this->assertStringContainsString('growing businesses', $result['entries'][0]['content']);
        $this->assertStringNotContainsString('Menu only', json_encode($result));
        $this->assertStringNotContainsString('Footer only', json_encode($result));
        $this->assertStringNotContainsString('alert(1)', json_encode($result));

        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_it_rejects_a_sitemap_from_another_hostname(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(SitemapKnowledgeImporter::class)->preview('https://other.example/sitemap.xml', 'example.com');
    }

    public function test_it_splits_a_single_long_paragraph_into_safe_entries(): void
    {
        $longParagraph = str_repeat('This is useful public website information. ', 400);
        Http::fake([
            'http://127.0.0.1/sitemap.xml' => Http::response(
                '<urlset><url><loc>http://127.0.0.1/about</loc></url></urlset>',
                200,
                ['Content-Type' => 'application/xml'],
            ),
            'http://127.0.0.1/about' => Http::response(
                '<html><body><main><h1>About</h1><p>'.$longParagraph.'</p></main></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $entries = app(SitemapKnowledgeImporter::class)->preview('http://127.0.0.1/sitemap.xml', '127.0.0.1')['entries'];

        $this->assertGreaterThan(1, count($entries));
        foreach ($entries as $entry) {
            $this->assertLessThanOrEqual(SitemapKnowledgeImporter::MAX_ENTRY_CHARACTERS, mb_strlen($entry['content']));
        }
    }
}
