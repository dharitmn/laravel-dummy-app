<?php

namespace Tests\Feature\Marketing;

use App\Models\User;
use App\Modules\Marketing\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.4: banner admin screens and the public banners API.
 */
class BannerTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('catalog.image_disk'));
    }

    private function asStaff(User $user): static
    {
        return $this->actingAs($user, 'web');
    }

    public function test_only_banner_staff_see_the_screens(): void
    {
        $this->asStaff($this->withRole('support'))->get('/admin/banners')->assertForbidden();
        $this->post('/admin/banners', ['title' => 'X'])->assertForbidden();

        $this->asStaff($this->withRole('marketing'))->get('/admin/banners')->assertOk()->assertSee('No banners yet');
        $this->get('/admin/dashboard')->assertSee(route('banners.index'));
    }

    public function test_marketing_creates_replaces_and_deletes_a_banner(): void
    {
        $this->asStaff($this->withRole('marketing'))->post('/admin/banners', [
            'title' => 'Diwali sale',
            'subtitle' => 'Up to 40% off',
            'image' => UploadedFile::fake()->image('diwali.jpg', 1200, 400),
            'link_url' => '/products/blue-shirt',
            'position' => '2',
            'is_active' => '1',
        ])->assertRedirect('/admin/banners')->assertSessionHas('success', 'Banner Diwali sale created.');

        $banner = Banner::query()->sole();
        Storage::disk(config('catalog.image_disk'))->assertExists($banner->image_path);
        $this->get('/admin/banners')->assertSee('Diwali sale')->assertSee('Showing');

        $old = $banner->image_path;
        $this->put("/admin/banners/{$banner->id}", [
            'title' => 'Diwali sale',
            'image' => UploadedFile::fake()->image('new.png', 1200, 400),
            'is_active' => '0',
        ])->assertSessionHas('success');
        $banner->refresh();
        Storage::disk(config('catalog.image_disk'))->assertMissing($old)->assertExists($banner->image_path);
        $this->assertFalse($banner->is_active);

        $this->delete("/admin/banners/{$banner->id}")->assertSessionHas('success', 'Banner Diwali sale deleted.');
        $this->assertModelMissing($banner);
        Storage::disk(config('catalog.image_disk'))->assertMissing($banner->image_path);
    }

    public function test_banner_input_is_validated(): void
    {
        $this->asStaff($this->withRole('marketing'));

        $this->post('/admin/banners', ['title' => 'No image'])->assertSessionHasErrors('image');
        $this->post('/admin/banners', ['title' => 'Bad link', 'image' => UploadedFile::fake()->image('a.jpg'), 'link_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('link_url');
        $this->post('/admin/banners', ['title' => 'Plain http', 'image' => UploadedFile::fake()->image('a.jpg'), 'link_url' => 'http://example.com'])
            ->assertSessionHasErrors('link_url');
        $this->post('/admin/banners', ['title' => 'Not an image', 'image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Banner::query()->count());
    }

    public function test_the_public_api_lists_live_banners_in_order(): void
    {
        $second = Banner::factory()->create(['title' => 'Second', 'position' => 2, 'link_url' => 'https://example.com/sale']);
        $first = Banner::factory()->create(['title' => 'First', 'position' => 1]);
        Banner::factory()->create(['title' => 'Inactive', 'is_active' => false]);
        Banner::factory()->create(['title' => 'Future', 'starts_at' => now()->addDay()]);
        Banner::factory()->create(['title' => 'Ended', 'ends_at' => now()->subMinute()]);

        $this->getJson('/api/v1/banners')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->uuid)
            ->assertJsonPath('data.1.title', 'Second')
            ->assertJsonPath('data.1.link_url', 'https://example.com/sale')
            ->assertJsonPath('data.1.image_url', Storage::disk(config('catalog.image_disk'))->url($second->image_path));

        $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(2, 'data.banners')->assertJsonPath('data.banners.0.title', 'First');
    }
}
