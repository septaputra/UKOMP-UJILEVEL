<?php

namespace Tests\Feature;

use App\Models\Bimbel;
use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BimbelSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_session_records_remain_available_for_review_without_becoming_database_cards(): void
    {
        $legacy = [
            [
                'id' => 18,
                'nama' => 'Bimbel Lama',
                'kota' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'jenjang' => 'SMA',
            ],
        ];

        $response = $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbels' => $legacy,
            'bimbel_restore_complete' => true,
        ])->get('/bimbel');

        $response->assertOk()
            ->assertSee('Bimbel Lama')
            ->assertSee('Menampilkan 0 dari 0 tempat bimbel');
        $response->assertSessionHas('bimbels', $legacy);
        $this->assertDatabaseCount('bimbels', 0);
    }

    public function test_live_search_filters_database_bimbels_by_words_and_education_level(): void
    {
        $bimbel = $this->createBimbel([
            'name' => 'Bimbel Prestasi Surabaya',
            'name_normalized' => 'bimbel prestasi surabaya',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
        ]);
        $bimbel->educationLevels()->create(['education_level' => 'SMP']);
        $this->createBimbel([
            'name' => 'Bimbel Prestasi Bandung',
            'name_normalized' => 'bimbel prestasi bandung',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
        ])->educationLevels()->create(['education_level' => 'SMP']);

        $response = $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->get('/bimbel?live=1&search=bimbel%20surabaya&provinsi=Jawa%20Timur&kota=Surabaya&jenjang=SMP');

        $response->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('total', 2);
        $this->assertStringContainsString('Bimbel Prestasi Surabaya', $response->json('html'));
    }

    public function test_admin_form_persists_bimbel_fields_and_maps_kuliah_to_universitas(): void
    {
        $banner = Banner::query()->create([
            'title' => 'Legacy target',
            'image_path' => 'banners/legacy.jpg',
            'position' => 'Home Hero',
            'status' => 'published',
            'display_order' => 0,
            'target_type' => 'bimbel',
            'target_id' => 1,
        ]);

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->post('/bimbel/add', [
            'nama' => 'Bimbel Persisten',
            'alamat' => 'Jalan Uji',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'deskripsi' => 'Deskripsi persisten',
            'kontak' => '0812-3456-7890',
            'category' => 'hybrid',
            'status' => 'published',
            'poster_path' => 'https://example.test/poster.jpg',
            'jenjang' => 'Kuliah',
            'minimum_price' => '',
            'maximum_price' => '250000',
        ])->assertRedirect();

        $bimbel = Bimbel::query()->where('name', 'Bimbel Persisten')->firstOrFail();

        $this->assertSame(2, $bimbel->id);
        $this->assertSame('hybrid', $bimbel->category);
        $this->assertSame('published', $bimbel->status);
        $this->assertSame(['Universitas'], $bimbel->educationLevels()->pluck('education_level')->all());
        $this->assertSame(250000, $bimbel->maximum_price);
        $this->assertSame(1, $banner->fresh()->target_id);
    }

    public function test_admin_education_level_ranges_expand_to_all_included_levels(): void
    {
        $ranges = [
            'SD-SMP' => [['SD', 'SMP'], '081211110000'],
            'SMP-SMA' => [['SMP', 'SMA'], '081222220000'],
            'SD-SMA' => [['SD', 'SMP', 'SMA'], '081233330000'],
        ];

        foreach ($ranges as $selection => [$expected, $phone]) {
            $name = 'Bimbel Rentang '.$selection;

            $this->withSession([
                'dummy_admin_authenticated' => true,
                'bimbel_restore_complete' => true,
            ])->post('/bimbel/add', [
                'nama' => $name,
                'alamat' => 'Jalan Uji Rentang',
                'kota' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'deskripsi' => 'Deskripsi rentang',
                'kontak' => $phone,
                'category' => 'hybrid',
                'status' => 'published',
                'poster_path' => 'https://example.test/poster.jpg',
                'jenjang' => $selection,
                'minimum_price' => '',
                'maximum_price' => '',
            ])->assertRedirect();

            $bimbel = Bimbel::query()->where('name', $name)->firstOrFail();
            $this->assertSame(
                $expected,
                $bimbel->educationLevels()->orderBy('id')->pluck('education_level')->all()
            );
        }

        $sdSma = Bimbel::query()->where('name', 'Bimbel Rentang SD-SMA')->firstOrFail();
        $this->getJson('/api/bimbels?per_page=100')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $sdSma->id,
                'education_levels' => ['SD', 'SMP', 'SMA'],
            ]);

        $filtered = $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->get('/bimbel?live=1&jenjang=SD-SMA')
            ->assertOk()
            ->assertJsonPath('count', 1);
        $this->assertStringContainsString('Bimbel Rentang SD-SMA', $filtered->json('html'));
    }

    public function test_reset_does_not_remove_legacy_bimbel_session_data(): void
    {
        $legacy = [['id' => 7, 'nama' => 'Legacy Center']];

        $response = $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbels' => $legacy,
            'bimbel_restore_complete' => true,
        ])->post('/settings/reset')
            ->assertRedirect();

        $response->assertSessionHas('bimbels', $legacy);
    }

    public function test_legacy_session_removes_only_ganesha_operation_and_les_pak_ahmad(): void
    {
        $legacy = [
            ['id' => 3, 'nama' => 'GANESHA OPERATION', 'poster_path' => 'legacy/ganesha.jpg'],
            ['id' => 7, 'nama' => 'les pak ahmad', 'poster_path' => 'legacy/ahmad.jpg'],
            ['id' => 18, 'nama' => 'Bimbel Tetap Aman', 'poster_path' => 'legacy/safe.jpg'],
        ];

        $response = $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbels' => $legacy,
            'bimbel_restore_complete' => true,
        ])->get('/bimbel');

        $response->assertOk()
            ->assertDontSee('GANESHA OPERATION')
            ->assertDontSee('les pak ahmad')
            ->assertSee('Bimbel Tetap Aman');
        $response->assertSessionHas('bimbels', [['id' => 18, 'nama' => 'Bimbel Tetap Aman', 'poster_path' => 'legacy/safe.jpg']]);
    }

    private function createBimbel(array $overrides = []): Bimbel
    {
        static $nextPhone = 1000000000;
        $phone = (string) $nextPhone++;

        return Bimbel::query()->create(array_merge([
            'name' => 'Bimbel Test',
            'name_normalized' => 'bimbel test',
            'phone' => $phone,
            'phone_normalized' => $phone,
            'category' => 'offline',
            'description' => 'Deskripsi test',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'address' => 'Alamat test',
            'status' => 'published',
        ], $overrides));
    }
}
