<?php

namespace Tests\Unit;

use App\Services\YouTubeMetadataService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class YouTubeMetadataServiceTest extends TestCase
{
    public function test_supported_urls_are_normalized_and_metadata_is_extracted(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'Judul Video Asli',
            ]),
        ]);

        $metadata = app(YouTubeMetadataService::class)->fetch('https://youtu.be/dQw4w9WgXcQ');

        $this->assertSame('dQw4w9WgXcQ', $metadata['youtube_video_id']);
        $this->assertSame('Judul Video Asli', $metadata['youtube_title']);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $metadata['youtube_url']);
        $this->assertStringContainsString('/dQw4w9WgXcQ/maxresdefault.jpg', $metadata['thumbnail_url']);
    }

    public function test_non_youtube_urls_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        app(YouTubeMetadataService::class)->normalizeUrl('https://example.com/video');
    }

    public function test_page_title_is_used_when_oembed_fails(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([], 500),
            'https://www.youtube.com/watch*' => Http::response(
                '<html><head><meta property="og:title" content="Judul dari halaman YouTube"></head><body></body></html>'
            ),
        ]);

        $metadata = app(YouTubeMetadataService::class)->fetch('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertSame('Judul dari halaman YouTube', $metadata['youtube_title']);
    }

    public function test_json_ld_title_is_used_before_html_title(): void
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([], 500),
            'https://www.youtube.com/watch*' => Http::response(
                '<html><head><title>Judul HTML</title><script type="application/ld+json">{"@type":"VideoObject","name":"Judul JSON-LD &amp; Asli"}</script></head></html>'
            ),
        ]);

        $metadata = app(YouTubeMetadataService::class)->fetch('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertSame('Judul JSON-LD & Asli', $metadata['youtube_title']);
    }

    public function test_all_supported_url_shapes_resolve_to_the_same_video_id(): void
    {
        $service = app(YouTubeMetadataService::class);
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/live/dQw4w9WgXcQ',
        ] as $url) {
            $this->assertSame('dQw4w9WgXcQ', $service->videoId($service->normalizeUrl($url)));
        }
    }
}
