<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BimbelRegionApiTest extends TestCase
{
    public function test_public_api_returns_the_shared_web_admin_province_catalog(): void
    {
        $this->getJson('/api/bimbel-regions/provinces')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.code', '11')
            ->assertJsonPath('data.0.name', 'Aceh')
            ->assertJsonPath('data.11.code', '32')
            ->assertJsonPath('data.11.name', 'Jawa Barat')
            ->assertJsonCount(38, 'data');
    }

    public function test_public_api_returns_regencies_for_a_valid_province(): void
    {
        Http::fake([
            'wilayah.id/api/regencies/32.json' => Http::response([
                'data' => [
                    ['code' => '32.04', 'name' => 'Kabupaten Bandung'],
                    ['code' => '32.73', 'name' => 'Kota Bandung'],
                ],
            ]),
        ]);

        $this->getJson('/api/bimbel-regions/provinces/32/regencies')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.code', '32.04')
            ->assertJsonPath('data.0.name', 'Kabupaten Bandung')
            ->assertJsonPath('data.1.code', '32.73')
            ->assertJsonPath('data.1.name', 'Kota Bandung');

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'https://wilayah.id/api/regencies/32.json'
        );
    }

    public function test_public_api_rejects_unknown_province_codes(): void
    {
        Http::fake();

        $this->getJson('/api/bimbel-regions/provinces/99/regencies')
            ->assertNotFound()
            ->assertJsonPath('success', false);

        Http::assertNothingSent();
    }

    public function test_public_api_reports_upstream_regency_failures(): void
    {
        Http::fake([
            'wilayah.id/api/regencies/32.json' => Http::response([], 503),
        ]);

        $this->getJson('/api/bimbel-regions/provinces/32/regencies')
            ->assertStatus(502)
            ->assertJsonPath('success', false);
    }
}
