<?php

namespace Tests\Unit;

use App\Services\ArticleMetadataService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ArticleMetadataServiceTest extends TestCase
{
    public function test_og_title_and_relative_image_are_extracted(): void
    {
        Http::fake([
            'https://example.com/news/article' => Http::response(
                '<html><head><meta name="og:title" content="Judul &amp; Berita"><meta property="og:image" content="/images/thumb.jpg"></head></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/article');

        $this->assertTrue($metadata['success']);
        $this->assertSame('Judul & Berita', $metadata['title']);
        $this->assertSame('https://example.com/images/thumb.jpg', $metadata['thumbnail_url']);
    }

    public function test_html_title_is_used_and_missing_image_uses_default(): void
    {
        Http::fake([
            'https://example.com/news/no-image' => Http::response(
                '<html><head><meta property="og:site_name" content="Situs Contoh"><title>Judul dari Elemen Title | Situs Contoh</title></head></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/no-image');

        $this->assertTrue($metadata['success']);
        $this->assertSame('Judul dari Elemen Title', $metadata['title']);
        $this->assertSame(ArticleMetadataService::DEFAULT_THUMBNAIL, $metadata['thumbnail_url']);
    }

    public function test_redirect_is_followed_safely(): void
    {
        Http::fake([
            'https://example.com/news/old' => Http::response('', 302, ['Location' => '/news/new']),
            'https://example.com/news/new' => Http::response(
                '<html><head><meta property="og:title" content="Judul Artikel Baru"></head></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/old');

        $this->assertTrue($metadata['success']);
        $this->assertSame('Judul Artikel Baru', $metadata['title']);
        $this->assertSame('https://example.com/news/new', $metadata['source_url']);
    }

    public function test_twitter_and_json_ld_metadata_are_used_when_og_is_missing(): void
    {
        Http::fake([
            'https://example.com/news/json-ld' => Http::response(
                '<html><head><meta name="twitter:title" content="Judul Twitter"></head><body>
                    <script type="application/ld+json">{"@type":"NewsArticle","headline":"Judul JSON-LD","image":{"url":"//cdn.example.com/news.jpg"}}</script>
                </body></html>',
                200
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/json-ld');

        $this->assertSame('Judul JSON-LD', $metadata['title']);
        $this->assertSame('https://cdn.example.com/news.jpg', $metadata['thumbnail_url']);
    }

    public function test_json_ld_title_and_h1_are_fallbacks(): void
    {
        Http::fake([
            'https://example.com/news/fallbacks' => Http::response(
                '<html><head><script type="application/ld+json">{"@type":"NewsArticle","headline":"Judul JSON-LD"}</script></head><body><h1>Judul H1</h1></body></html>',
                200
            ),
            'https://example.com/news/h1' => Http::response(
                '<html><body><h1>Judul H1</h1></body></html>',
                200
            ),
        ]);

        $this->assertSame('Judul JSON-LD', app(ArticleMetadataService::class)->fetch('https://example.com/news/fallbacks')['title']);
        $this->assertSame('Judul H1', app(ArticleMetadataService::class)->fetch('https://example.com/news/h1')['title']);
    }

    public function test_unsafe_redirect_is_rejected(): void
    {
        Http::fake([
            'https://example.com/news/redirect' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
        ]);

        $this->expectException(RuntimeException::class);
        app(ArticleMetadataService::class)->fetch('https://example.com/news/redirect');
    }

    public function test_inews_article_metadata_is_extracted_without_domain_specific_rules(): void
    {
        Http::fake([
            'https://www.inews.id/news/nasional/article' => Http::response(
                '<html><head>
                    <meta property="og:title" content="Kebijakan Naik Kelas Otomatis Dihapus Mulai Tahun Ajaran 2027/2028">
                    <meta property="og:image" content="https://img.inews.id/media/600/files/inews_new/2026/10/20/mendikdasmen_abdul_muti.jpg">
                </head></html>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8']
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://www.inews.id/news/nasional/article');

        $this->assertSame('Kebijakan Naik Kelas Otomatis Dihapus Mulai Tahun Ajaran 2027/2028', $metadata['title']);
        $this->assertSame(
            'https://img.inews.id/media/600/files/inews_new/2026/10/20/mendikdasmen_abdul_muti.jpg',
            $metadata['thumbnail_url']
        );
    }

    public function test_secure_open_graph_image_is_supported(): void
    {
        Http::fake([
            'https://example.com/news/secure-image' => Http::response(
                '<html><head><meta property="og:title" content="Judul Aman"><meta property="og:image:secure_url" content="//cdn.example.com/secure.jpg"></head></html>',
                200
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/secure-image');

        $this->assertSame('https://cdn.example.com/secure.jpg', $metadata['thumbnail_url']);
    }

    public function test_bot_challenge_returns_a_clear_failure(): void
    {
        Http::fake([
            'https://blocked.example.com/article' => Http::response(
                '<html><head><meta name="robots" content="noindex, noarchive"></head><body>
                    <script>document.cookie = "challenge=1"; window.location.href = "/";</script>
                </body></html>',
                200
            ),
        ]);

        $this->expectExceptionMessage('memerlukan JavaScript atau memblokir akses otomatis');
        app(ArticleMetadataService::class)->fetch('https://blocked.example.com/article');
    }

    public function test_article_image_is_used_when_standard_image_metadata_is_missing(): void
    {
        Http::fake([
            'https://example.com/news/article-image' => Http::response(
                '<html><body><article><img class="article-photo" src="/media/article.webp" alt="Foto artikel"></article></body></html>',
                200
            ),
        ]);

        $metadata = app(ArticleMetadataService::class)->fetch('https://example.com/news/article-image');

        $this->assertSame('https://example.com/media/article.webp', $metadata['thumbnail_url']);
    }
}
