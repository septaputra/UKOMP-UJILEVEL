<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicContentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_api_only_returns_published_items_with_pagination(): void
    {
        DB::table('news')->insert([
            [
                'title' => 'Berita lama',
                'article_title' => 'Berita lama',
                'summary' => 'Ringkasan lama',
                'category' => 'Pendidikan',
                'thumbnail_url' => 'https://example.test/old.jpg',
                'source_name' => 'Sumber',
                'source_url' => 'https://example.test/old',
                'source_url_hash' => str_repeat('a', 64),
                'status' => 'published',
            ],
            [
                'title' => 'Berita terbaru',
                'article_title' => 'Berita terbaru',
                'summary' => 'Ringkasan terbaru',
                'category' => 'Kurikulum',
                'thumbnail_url' => 'https://example.test/new.jpg',
                'source_name' => 'Sumber',
                'source_url' => 'https://example.test/new',
                'source_url_hash' => str_repeat('b', 64),
                'status' => 'published',
            ],
            [
                'title' => 'Berita draft',
                'article_title' => 'Berita draft',
                'summary' => 'Ringkasan draft',
                'category' => 'Pendidikan',
                'thumbnail_url' => 'https://example.test/draft.jpg',
                'source_name' => 'Sumber',
                'source_url' => 'https://example.test/draft',
                'source_url_hash' => str_repeat('c', 64),
                'status' => 'draft',
            ],
        ]);

        $this->getJson('/api/news?per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('data.0.title', 'Berita terbaru');

        $this->getJson('/api/news?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Berita lama')
            ->assertJsonMissing(['title' => 'Berita draft']);
    }

    public function test_video_api_eager_loads_subject_and_excludes_draft_and_archived_items(): void
    {
        $publishedId = DB::table('videos')->insertGetId([
            'title' => 'Materi Matematika',
            'youtube_title' => 'Judul asli YouTube',
            'youtube_url' => 'https://www.youtube.com/watch?v=video123',
            'youtube_video_id' => 'video123',
            'education_level' => 'SMA',
            'thumbnail_url' => 'https://i.ytimg.com/vi/video123/hqdefault.jpg',
            'status' => 'published',
            'availability_status' => 'available',
            'display_order' => 1,
        ]);

        DB::table('video_subjects')->insert([
            'video_id' => $publishedId,
            'subject' => 'Matematika',
            'subject_normalized' => 'matematika',
        ]);

        foreach (['draft', 'archived'] as $status) {
            DB::table('videos')->insert([
                'title' => 'Video '.$status,
                'youtube_url' => 'https://www.youtube.com/watch?v='.$status.'123',
                'youtube_video_id' => $status.'123',
                'education_level' => 'SMP',
                'thumbnail_url' => null,
                'status' => $status,
                'availability_status' => 'pending',
                'display_order' => 2,
            ]);
        }

        $this->getJson('/api/videos?per_page=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.title', 'Judul asli YouTube')
            ->assertJsonPath('data.0.internal_title', 'Materi Matematika')
            ->assertJsonPath('data.0.youtube_title', 'Judul asli YouTube')
            ->assertJsonPath('data.0.education_level', 'SMA')
            ->assertJsonPath('data.0.subject', 'Matematika')
            ->assertJsonPath('data.0.thumbnail_url', 'https://i.ytimg.com/vi/video123/hqdefault.jpg');
    }

    public function test_video_api_uses_a_non_internal_fallback_when_youtube_title_is_empty(): void
    {
        DB::table('videos')->insert([
            'title' => 'Nama internal',
            'youtube_title' => ' ',
            'youtube_url' => 'https://www.youtube.com/watch?v=empty123456',
            'youtube_video_id' => 'empty123456',
            'education_level' => 'SMA',
            'status' => 'published',
            'availability_status' => 'available',
        ]);

        $this->getJson('/api/videos')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Judul video belum tersedia')
            ->assertJsonPath('data.0.internal_title', 'Nama internal')
            ->assertJsonPath('data.0.youtube_title', ' ');
    }

    public function test_relative_thumbnail_paths_use_the_api_request_host(): void
    {
        DB::table('videos')->insert([
            'title' => 'Video dengan thumbnail lokal',
            'youtube_url' => 'https://www.youtube.com/watch?v=local123',
            'youtube_video_id' => 'local123',
            'education_level' => 'SMA',
            'custom_thumbnail_path' => 'videos/local.jpg',
            'status' => 'published',
            'availability_status' => 'available',
            'display_order' => 1,
        ]);

        $this->getJson('http://10.0.2.2:8000/api/videos')
            ->assertOk()
            ->assertJsonPath('data.0.thumbnail_url', 'http://10.0.2.2:8000/storage/videos/local.jpg');
    }
}
