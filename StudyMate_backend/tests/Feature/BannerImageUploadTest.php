<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Bimbel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_jpg_and_png_banner_images(): void
    {
        Storage::fake('public');

        foreach (['jpg', 'png'] as $extension) {
            $response = $this->withSession(['dummy_admin_authenticated' => true])
                ->post('/banners/add', [
                    'judul' => 'Banner '.$extension,
                    'image' => $this->imageFile($extension),
                    'posisi' => 'Home Hero',
                    'status' => 'aktif',
                    'urutan' => 1,
                    'target_type' => 'none',
                ]);

            $response->assertRedirect(route('banners', ['notification' => __('banners.created')]));
            $banner = Banner::where('title', 'Banner '.$extension)->firstOrFail();
            $this->assertDatabaseHas('activity_logs', [
                'description' => 'Banner "Banner '.$extension.'" berhasil ditambahkan.',
            ]);
            $this->assertStringStartsWith('banners/', $banner->image_path);
            Storage::disk('public')->assertExists($banner->image_path);

            $page = $this->withSession(['dummy_admin_authenticated' => true])->get('/banners');
            $page->assertOk()->assertSee('/storage/'.$banner->image_path);
            $this->getJson('/api/banners')
                ->assertOk()
                ->assertJsonFragment(['image_url' => url('/storage/'.$banner->image_path)]);
        }
    }

    public function test_live_banner_search_matches_partial_text_and_keeps_category_filters(): void
    {
        Banner::create([
            'title' => 'Ingin Lolos SNBT 2027?',
            'image_path' => 'banner.png',
            'position' => 'Home Hero',
            'status' => 'published',
            'display_order' => 1,
        ]);
        Banner::create([
            'title' => 'Ingin Lolos Draft',
            'image_path' => 'draft.png',
            'position' => 'Home Hero',
            'status' => 'draft',
            'display_order' => 2,
        ]);
        Banner::create([
            'title' => 'Lolos UTBK',
            'image_path' => 'popup.png',
            'position' => 'Popup',
            'status' => 'published',
            'display_order' => 3,
        ]);

        $this->withSession(['dummy_admin_authenticated' => true])
            ->get('/banners')
            ->assertOk()
            ->assertSee('id="bannerSearchLoading"', false)
            ->assertSee('aria-busy="false"', false);

        $this->withSession(['dummy_admin_authenticated' => true])
            ->getJson('/banners?live=1&search=ING&status=aktif&posisi=Home%20Hero')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('total', 3)
            ->assertSee('Ingin Lolos SNBT 2027?')
            ->assertDontSee('Ingin Lolos Draft')
            ->assertDontSee('Lolos UTBK');
    }

    public function test_banner_destination_lists_and_accepts_published_database_bimbels(): void
    {
        Storage::fake('public');
        $ganesha = $this->createBimbel('Ganesha Operation', '08123456783');
        $lesPakAhmad = $this->createBimbel('Les Pak Ahmad', '08123456787');

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->get('/banners')
            ->assertOk()
            ->assertSee('<option value="'.$ganesha->id.'">Ganesha Operation</option>', false)
            ->assertSee('<option value="'.$lesPakAhmad->id.'">Les Pak Ahmad</option>', false);

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->post('/banners/add', [
            'judul' => 'Bimbel destination banner',
            'image' => $this->imageFile('png'),
            'posisi' => 'Home Hero',
            'status' => 'aktif',
            'urutan' => 1,
            'target_type' => 'bimbel',
            'target_id' => $lesPakAhmad->id,
        ])->assertRedirect(route('banners', ['notification' => __('banners.created')]));

        $banner = Banner::where('title', 'Bimbel destination banner')->firstOrFail();
        $this->assertDatabaseHas('banners', [
            'title' => 'Bimbel destination banner',
            'target_type' => 'bimbel',
            'target_id' => $lesPakAhmad->id,
        ]);

        $this->withSession([
            'dummy_admin_authenticated' => true,
            'bimbel_restore_complete' => true,
        ])->post('/banners/edit', [
            'id' => $banner->id,
            'judul' => 'Edited bimbel destination banner',
            'posisi' => 'Home Hero',
            'status' => 'aktif',
            'urutan' => 1,
            'target_type' => 'bimbel',
            'target_id' => $ganesha->id,
        ])->assertRedirect(route('banners', ['notification' => __('banners.updated')]));

        $this->assertDatabaseHas('banners', [
            'id' => $banner->id,
            'target_type' => 'bimbel',
            'target_id' => $ganesha->id,
        ]);
    }

    private function createBimbel(string $name, string $phone): Bimbel
    {
        return Bimbel::query()->create([
            'name' => $name,
            'name_normalized' => strtolower($name),
            'phone' => $phone,
            'phone_normalized' => $phone,
            'category' => 'offline',
            'description' => 'Description',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'address' => 'Address',
            'status' => 'published',
        ]);
    }

    public function test_invalid_image_is_rejected_without_creating_a_banner(): void
    {
        Storage::fake('public');

        $response = $this->withSession(['dummy_admin_authenticated' => true])
            ->from('/banners')
            ->post('/banners/add', [
                'judul' => 'Invalid Banner',
                'image' => UploadedFile::fake()->create('banner.jpg', 10, 'text/plain'),
                'posisi' => 'Home Hero',
                'status' => 'aktif',
                'urutan' => 1,
            ]);

        $response->assertRedirect('/banners');
        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('banners', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('banners'));
    }

    public function test_edit_without_new_image_preserves_the_existing_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/existing.png', 'existing-image');
        $banner = Banner::create([
            'title' => 'Existing Banner',
            'image_path' => 'banners/existing.png',
            'position' => 'Home Hero',
            'status' => 'published',
            'display_order' => 1,
        ]);

        $response = $this->withSession(['dummy_admin_authenticated' => true])
            ->post('/banners/edit', [
                'id' => $banner->id,
                'judul' => 'Edited Banner',
                'posisi' => 'Popup',
                'status' => 'draft',
                'urutan' => 2,
                'target_type' => 'none',
            ]);

        $response->assertRedirect(route('banners', ['notification' => __('banners.updated')]));
        $this->assertDatabaseHas('activity_logs', [
            'description' => 'Status Banner "Edited Banner" diubah menjadi Draft.',
        ]);
        $this->assertSame('Edited Banner', $banner->fresh()->title);
        $this->assertSame('banners/existing.png', $banner->fresh()->image_path);
        Storage::disk('public')->assertExists('banners/existing.png');
    }

    public function test_replacing_an_image_removes_the_old_stored_file_after_success(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/old.png', 'old-image');
        $banner = Banner::create([
            'title' => 'Banner to replace',
            'image_path' => 'banners/old.png',
            'position' => 'Home Hero',
            'status' => 'published',
            'display_order' => 1,
        ]);

        $response = $this->withSession(['dummy_admin_authenticated' => true])
            ->post('/banners/edit', [
                'id' => $banner->id,
                'judul' => 'Banner replaced',
                'image' => $this->imageFile('png'),
                'posisi' => 'Home Hero',
                'status' => 'aktif',
                'urutan' => 1,
                'target_type' => 'none',
            ]);

        $response->assertRedirect(route('banners', ['notification' => __('banners.updated')]));
        $newImagePath = $banner->fresh()->image_path;
        $this->assertNotSame('banners/old.png', $newImagePath);
        Storage::disk('public')->assertExists($newImagePath);
        Storage::disk('public')->assertMissing('banners/old.png');
    }

    public function test_removing_an_existing_image_clears_its_path_and_deletes_the_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/remove-me.png', 'old-image');
        $banner = Banner::create([
            'title' => 'Banner without image',
            'image_path' => 'banners/remove-me.png',
            'position' => 'Home Hero',
            'status' => 'published',
            'display_order' => 1,
        ]);

        $response = $this->withSession(['dummy_admin_authenticated' => true])
            ->post('/banners/edit', [
                'id' => $banner->id,
                'judul' => 'Banner without image',
                'remove_image' => '1',
                'posisi' => 'Home Hero',
                'status' => 'aktif',
                'urutan' => 1,
                'target_type' => 'none',
            ]);

        $response->assertRedirect(route('banners', ['notification' => __('banners.updated')]));
        $this->assertSame('', $banner->fresh()->image_path);
        Storage::disk('public')->assertMissing('banners/remove-me.png');
        $this->withSession(['dummy_admin_authenticated' => true])
            ->get('/banners')
            ->assertOk()
            ->assertSee(__('common.no_image'));
    }

    private function imageFile(string $extension): UploadedFile
    {
        $contents = $extension === 'jpg'
            ? base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF6/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9k=', true)
            : base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r9sAAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent('banner.'.$extension, $contents);
    }
}
