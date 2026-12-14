<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_indonesian_by_default_and_can_switch_to_english(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke panel manajemen')
            ->assertSee('Kata Sandi');
        $this->get('/login')->assertSee('>Masuk</button>', false);

        $this->withHeader('referer', 'http://localhost/login')
            ->post('/language', ['locale' => 'en'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'en');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to management panel')
            ->assertSee('Password')
            ->assertSee('>Sign In</button>', false)
            ->assertDontSee('Masuk ke panel manajemen');
    }

    public function test_locale_is_preserved_through_login_and_logout(): void
    {
        $bimbels = [[
            'id' => 1,
            'nama' => 'Bimbel Test Lokal',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'jenjang' => 'SMA',
        ]];

        $this->withSession(['bimbels' => $bimbels]);
        $this->withHeader('referer', 'http://localhost/login')
            ->post('/language', ['locale' => 'en'])
            ->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'dummy-password',
        ])->assertRedirect('/dashboard')
            ->assertSessionHas('locale', 'en')
            ->assertSessionHas('bimbels', $bimbels);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Quick Actions')
            ->assertSee('Learning Videos');

        $this->get('/logout')->assertRedirect('/login')->assertSessionHas('bimbels', $bimbels);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to management panel');
    }

    public function test_settings_language_switch_changes_the_locale_for_admin_pages(): void
    {
        $this->withSession([
            'dummy_admin_authenticated' => true,
            'locale' => 'en',
        ])->get('/settings')
            ->assertOk()
            ->assertSee('Choose the language used throughout the StudyMate administration panel.')
            ->assertSee('🇮🇩')
            ->assertSee('English')
            ->assertSee('>Theme</span>', false)
            ->assertSee('>LIGHT</span>', false)
            ->assertSee('>DARK</span>', false)
            ->assertSee('LIGHT MODE')
            ->assertSee('DARK MODE');

        $this->withHeader('referer', 'http://localhost/settings')
            ->post('/language', ['locale' => 'id'])
            ->assertRedirect('/settings')
            ->assertSessionHas('locale', 'id');

        $this->get('/users')
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Pantau profil, status akun, metode masuk, dan tanggal bergabung pengguna.');

        $this->get('/settings')
            ->assertOk()
            ->assertSee('>Tema</span>', false)
            ->assertSee('>TERANG</span>', false)
            ->assertSee('>GELAP</span>', false)
            ->assertSee('MODE TERANG')
            ->assertSee('MODE GELAP')
            ->assertSee('>Konfirmasi Hapus</h5>', false);

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('>Confirm Deletion</h5>', false)
            ->assertSee('This action cannot be undone.');
    }

    public function test_each_admin_page_renders_in_both_supported_locales(): void
    {
        $pages = [
            'id' => [
                '/dashboard' => 'Beranda',
                '/users' => 'Pengguna',
                '/banners' => 'Tambah Banner',
                '/berita' => 'Tambah Berita',
                '/videos' => 'Tambah Video',
                '/bimbel' => 'Tambah Tempat Bimbel',
                '/settings' => 'Pengaturan Umum',
            ],
            'en' => [
                '/dashboard' => 'Dashboard',
                '/users' => 'Users',
                '/banners' => 'Add Banner',
                '/berita' => 'Add News',
                '/videos' => 'Add Video',
                '/bimbel' => 'Add Tutoring Center',
                '/settings' => 'General',
            ],
        ];

        foreach ($pages as $locale => $routes) {
            $this->withSession([
                'dummy_admin_authenticated' => true,
                'locale' => $locale,
            ]);

            foreach ($routes as $uri => $translatedText) {
                $this->get($uri)
                    ->assertOk()
                    ->assertSee($translatedText);
            }
        }
    }

    public function test_module_controls_forms_and_bimbel_cards_follow_the_selected_locale(): void
    {
        $bimbel = [
            'id' => 17,
            'nama' => 'Bimbel Test Bahasa',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'jenjang' => 'SMA',
            'maps' => 'https://maps.google.com',
            'website' => null,
        ];

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'locale' => 'en',
            'bimbels' => [$bimbel],
        ])->get('/bimbel')
            ->assertOk()
            ->assertSee('Search tutoring centers')
            ->assertSee('Filter Tutoring Center Categories')
            ->assertSee('Bimbel Test Bahasa')
            ->assertSee('Minimum Price (thousands of Rupiah, optional)')
            ->assertDontSee('Cari nama, alamat, atau deskripsi');

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'id'])
            ->get('/bimbel')
            ->assertOk()
            ->assertSee('Biaya Minimum (ribuan Rupiah, opsional)')
            ->assertSee('Biaya Maksimum (ribuan Rupiah, opsional)');

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/banners')
            ->assertOk()
            ->assertSee('Search banners')
            ->assertSee('Destination Type')
            ->assertSee('Tutoring Centers')
            ->assertDontSee('Cari judul banner');

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/berita')
            ->assertOk()
            ->assertSee('Search news')
            ->assertSee('Original article title')
            ->assertSee('Try again')
            ->assertDontSee('Cari judul asli artikel');

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'en'])
            ->get('/videos')
            ->assertOk()
            ->assertSee('Search videos')
            ->assertSee('Original YouTube title')
            ->assertSee('Internal Label')
            ->assertSee('id="video_mapel_select"', false)
            ->assertSee('value="Bahasa Indonesia">Indonesian Language</option>', false)
            ->assertSee('value="Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)">Physical Education, Sports, and Health (PJOK)</option>', false)
            ->assertSee('id="video_mapel_manual"', false)
            ->assertSee('Enter the subject manually for vocational school or college.')
            ->assertDontSee('Cari penanda internal atau judul YouTube');

        $this->withSession(['dummy_admin_authenticated' => true, 'locale' => 'id'])
            ->get('/videos')
            ->assertOk()
            ->assertSee('Pilih mata pelajaran')
            ->assertSee('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)')
            ->assertSee('Ketik mata pelajaran secara manual untuk jenjang SMK atau Kuliah.');
    }

    public function test_language_route_rejects_unsupported_locales(): void
    {
        $this->from('/login')
            ->post('/language', ['locale' => 'fr'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('locale');

        $this->withHeader('referer', 'https://example.com/redirect')
            ->post('/language', ['locale' => 'en'])
            ->assertRedirect('/');
    }

    public function test_login_validation_messages_follow_the_selected_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->from('/login')
            ->post('/login', [
                'email' => 'not-an-email',
                'password' => 'dummy-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->get('/login')
            ->assertSee('Please enter a valid email address.')
            ->assertDontSee('Format email tidak valid.');
    }
}
