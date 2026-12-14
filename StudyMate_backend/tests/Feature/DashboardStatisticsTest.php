<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_statistics_use_database_records_and_count_visible_bimbel_cards(): void
    {
        $now = now();

        DB::table('users')->insert([
            ['full_name' => 'Active Admin', 'email' => 'active@example.com', 'role' => 'admin', 'status' => 'active', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['full_name' => 'Inactive User', 'email' => 'inactive@example.com', 'role' => 'user', 'status' => 'inactive', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['full_name' => 'Deleted User', 'email' => 'deleted@example.com', 'role' => 'user', 'status' => 'active', 'deleted_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach ([
            ['title' => 'Published Home Banner', 'status' => 'published', 'position' => 'Home Hero'],
            ['title' => 'Published Popup Banner', 'status' => 'published', 'position' => 'Popup'],
            ['title' => 'Draft Banner', 'status' => 'draft', 'position' => 'Home Hero'],
        ] as $index => $banner) {
            Banner::create($banner + [
                'image_path' => 'banner-'.$index.'.png',
                'display_order' => $index + 1,
            ]);
        }

        DB::table('news')->insert([
            'title' => 'Legacy title',
            'article_title' => 'Published news',
            'summary' => 'Summary',
            'category' => 'Education',
            'thumbnail_url' => 'https://example.test/news.png',
            'source_name' => 'StudyMate',
            'source_url' => 'https://example.test/news',
            'source_url_hash' => str_repeat('a', 64),
            'status' => 'published',
        ]);

        DB::table('videos')->insert([
            'title' => 'Published video',
            'youtube_url' => 'https://youtube.com/watch?v=video123',
            'youtube_video_id' => 'video123',
            'education_level' => 'SMA',
            'status' => 'published',
            'availability_status' => 'available',
        ]);

        DB::table('bimbels')->insert([
            [
                'name' => 'Active Tutoring Center',
                'name_normalized' => 'active tutoring center',
                'phone' => '08123456789',
                'phone_normalized' => '08123456789',
                'category' => 'offline',
                'description' => 'Description',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta',
                'address' => 'Street 1',
                'status' => 'published',
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Deleted Tutoring Center',
                'name_normalized' => 'deleted tutoring center',
                'phone' => '08123456780',
                'phone_normalized' => '08123456780',
                'category' => 'online',
                'description' => 'Description',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta',
                'address' => 'Street 2',
                'status' => 'published',
                'deleted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        ActivityLog::create([
            'description' => 'Monday activity',
            'created_at' => $weekStart->copy()->setTime(9, 0),
        ]);
        ActivityLog::create([
            'description' => 'Another Monday activity',
            'created_at' => $weekStart->copy()->setTime(10, 0),
        ]);
        ActivityLog::create([
            'description' => 'Wednesday activity',
            'created_at' => $weekStart->copy()->addDays(2)->setTime(11, 0),
        ]);
        ActivityLog::create([
            'description' => 'Previous week activity',
            'created_at' => $weekStart->copy()->subSecond(),
        ]);

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbels' => [
                ['id' => 1, 'nama' => 'Ganesha Operation'],
                ['id' => 2, 'nama' => 'Les Pak Ahmad'],
            ],
        ])
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats === [
                    'total_user' => 2,
                    'user_aktif' => 1,
                    'banner' => 2,
                    'berita' => 1,
                    'video' => 1,
                    'tempat_bimbel' => 1,
                ];
            })
            ->assertViewHas('chartData', [2, 0, 1, 0, 0, 0, 0])
            ->assertViewHas('activities', function ($activities): bool {
                return $activities->count() === 4
                    && $activities->first()->description === 'Wednesday activity';
            })
            ->assertSee('Wednesday activity')
            ->assertSee('Previous week activity');
    }

    public function test_dummy_admin_login_and_logout_are_recorded(): void
    {
        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'dummy-password',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Admin berhasil login.',
        ]);

        $this->get('/logout')->assertRedirect('/login');

        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Admin berhasil logout.',
        ]);
    }

    public function test_recent_activity_timestamps_are_displayed_in_wib(): void
    {
        ActivityLog::create([
            'description' => 'Timezone check',
            'created_at' => Carbon::parse('2026-11-23 01:17:00', 'UTC'),
        ]);

        $this->withSession(['dummy_admin_authenticated' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('23 Nov 2026, 08:17');
    }

    public function test_activity_history_is_localized_without_changing_stored_descriptions(): void
    {
        foreach ([
            'Admin berhasil login.',
            'Banner "Home Hero" berhasil ditambahkan.',
            'Berita "Study Tips" berhasil diperbarui.',
            'Materi video "Fractions" berhasil dihapus.',
            'Tempat bimbel "Ganesha Operation" berhasil diperbarui.',
            'Status Banner "Main Banner" diubah menjadi Aktif.',
        ] as $index => $description) {
            ActivityLog::create([
                'description' => $description,
                'created_at' => now()->addSeconds($index),
            ]);
        }

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('News article "Study Tips" was updated successfully.')
            ->assertSee('The status of banner "Main Banner" changed to Active.')
            ->assertDontSee('berhasil diperbarui.');

        $historyResponse = $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/dashboard/activities');
        $historyResponse->assertOk()->assertJsonPath('count', 6);
        $englishHistory = html_entity_decode(strip_tags($historyResponse->json('html')), ENT_QUOTES);
        $this->assertStringContainsString('Tutoring center "Ganesha Operation" was updated successfully.', $englishHistory);
        $this->assertStringContainsString('Admin logged in successfully.', $englishHistory);
        $this->assertStringContainsString('Banner "Home Hero" was added successfully.', $englishHistory);

        $indonesianHistory = $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'id'])
            ->get('/dashboard/activities');
        $indonesianHistory->assertOk();
        $indonesianHistoryText = html_entity_decode(strip_tags($indonesianHistory->json('html')), ENT_QUOTES);
        $this->assertStringContainsString('Admin berhasil login.', $indonesianHistoryText);
        $this->assertStringContainsString('Banner "Home Hero" berhasil ditambahkan.', $indonesianHistoryText);
        $this->assertStringContainsString('Status Banner "Main Banner" diubah menjadi Aktif.', $indonesianHistoryText);

        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Admin berhasil login.',
        ]);
    }

    public function test_dashboard_keeps_activity_cards_compact_and_loads_full_history_on_demand(): void
    {
        foreach (range(1, 7) as $number) {
            ActivityLog::create([
                'description' => 'Admin activity '.$number,
                'created_at' => now()->subMinutes($number),
            ]);
        }

        $this->withSession(['dummy_admin_authenticated' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('activities', fn ($activities): bool => $activities->count() === 4)
            ->assertSee('dashboard-activity-card', false)
            ->assertSee('dashboard-view-all-button', false)
            ->assertSee(__('dashboard.view_all_activity'))
            ->assertSee('id="allActivityModal"', false);

        $response = $this->withSession(['dummy_admin_authenticated' => true])
            ->getJson(route('dashboard.activities'))
            ->assertOk()
            ->assertJsonPath('count', 7);

        $this->assertSame(7, substr_count($response->json('html'), 'dashboard-activity-item'));
        $this->assertStringContainsString('Admin activity 1', $response->json('html'));
        $this->assertStringContainsString('Admin activity 7', $response->json('html'));
    }
}
