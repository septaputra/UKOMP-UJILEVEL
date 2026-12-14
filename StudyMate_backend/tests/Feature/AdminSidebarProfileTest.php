<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_dummy_profile_is_shared_across_admin_pages_and_locales(): void
    {
        $pages = [
            '/dashboard',
            '/users',
            '/banners',
            '/berita',
            '/videos',
            '/bimbel',
            '/settings',
        ];

        foreach (['id', 'en'] as $locale) {
            foreach ($pages as $page) {
                $response = $this->withSession([
                    'dummy_admin_authenticated' => true,
                    'locale' => $locale,
                ])->get($page);

                $response->assertOk()
                    ->assertSee('Admin StudyMate')
                    ->assertSee('admin@studymate.com')
                    ->assertSee('>AS</span>', false)
                    ->assertSee(__('navigation.admin_identity'));
            }
        }
    }

    public function test_profile_photo_has_initials_fallback_for_invalid_urls(): void
    {
        config([
            'admin.identity.photo_url' => 'https://invalid.example.test/admin.png',
        ]);

        $this->withSession(['dummy_admin_authenticated' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('src="https://invalid.example.test/admin.png"', false)
            ->assertSee('admin-profile-avatar-fallback d-none">AS</span>', false)
            ->assertSee('data-admin-profile-image', false)
            ->assertSee('fallback.classList.remove(\'d-none\')', false);
    }
}
