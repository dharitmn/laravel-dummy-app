<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\Support\DemoCatalogPhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoCatalogPhotosTest extends TestCase
{
    use RefreshDatabase;

    private int $nextId = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('catalog.image_disk'));
        Storage::fake('local');
        config(['services.pixabay.key' => 'test-key']);

        $this->seed(DemoCatalogSeeder::class);
    }

    /**
     * Every search returns two fresh photos whose large image is on $photoHost; every
     * download from pixabay.com is a JPEG.
     */
    private function fakePixabay(string $photoHost = 'pixabay.com', array $extra = []): void
    {
        $jpeg = $this->jpeg();

        Http::fake($extra + [
            'pixabay.com/api/*' => function (Request $request) use ($photoHost) {
                $hits = [];
                foreach ([1, 2] as $n) {
                    $id = $this->nextId++;
                    $hits[] = [
                        'id' => $id,
                        'pageURL' => "https://pixabay.com/photos/demo-{$id}/",
                        'user' => "Author {$id}",
                        'largeImageURL' => "https://{$photoHost}/get/photo-{$id}_1280.jpg",
                    ];
                }

                return Http::response(['total' => 2, 'totalHits' => 2, 'hits' => $hits]);
            },
            'pixabay.com/get/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
            'cdn.pixabay.com/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    private function jpeg(): string
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    public function test_it_replaces_each_placeholder_with_a_pixabay_photo_and_records_the_credit(): void
    {
        $this->fakePixabay();

        $result = app(DemoCatalogPhotos::class)->run();

        $count = count(DemoCatalogSeeder::products());
        $this->assertSame(['replaced' => $count, 'skipped' => 0, 'failed' => 0], $result);
        $this->assertSame($count, ProductImage::query()->count());
        $this->assertSame($count, ProductImage::query()->where('path', 'like', '%.jpg')->count());

        $credits = json_decode(Storage::disk('local')->get(DemoCatalogPhotos::CREDITS_FILE), true);
        $this->assertCount($count, $credits);
        $this->assertCount($count, array_unique(array_column($credits, 'pixabay_id')));
        $this->assertStringNotContainsString('test-key', Storage::disk('local')->get(DemoCatalogPhotos::CREDITS_FILE));

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://pixabay.com/api/')
            && $r['key'] === 'test-key' && $r['image_type'] === 'photo' && $r['safesearch'] === 'true');
    }

    public function test_every_demo_product_has_search_terms(): void
    {
        $codes = array_column(DemoCatalogSeeder::products(), 'code');

        $this->assertEqualsCanonicalizing($codes, array_keys(DemoCatalogPhotos::QUERIES));
    }

    public function test_a_second_run_skips_products_that_already_have_a_photo(): void
    {
        $this->fakePixabay();
        app(DemoCatalogPhotos::class)->run();
        $paths = ProductImage::query()->pluck('path')->all();

        $result = app(DemoCatalogPhotos::class)->run();

        $this->assertSame(0, $result['replaced']);
        $this->assertSame(count(DemoCatalogSeeder::products()), $result['skipped']);
        $this->assertSame($paths, ProductImage::query()->pluck('path')->all());
    }

    public function test_photos_from_other_hosts_are_ignored(): void
    {
        $this->fakePixabay('evil.example.com');
        $placeholder = ProductImage::query()->first()->path;

        $result = app(DemoCatalogPhotos::class)->run();

        $this->assertSame(0, $result['replaced']);
        $this->assertSame(count(DemoCatalogSeeder::products()), $result['failed']);
        $this->assertTrue(ProductImage::query()->where('path', $placeholder)->exists());
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example.com'));
    }

    public function test_redirects_are_followed_only_to_pixabay_hosts(): void
    {
        $this->fakePixabay('pixabay.com', [
            'pixabay.com/get/photo-1000*' => Http::response('', 302, ['Location' => 'https://cdn.pixabay.com/photo/1000.jpg']),
            'pixabay.com/get/photo-1002*' => Http::response('', 302, ['Location' => 'https://evil.example.com/x.jpg']),
        ]);

        $result = app(DemoCatalogPhotos::class)->run();

        $this->assertSame(1, $result['failed']);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://cdn.pixabay.com/photo/1000.jpg');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example.com'));
    }

    public function test_a_failed_download_keeps_the_placeholder(): void
    {
        Http::fake([
            'pixabay.com/api/*' => Http::response(['hits' => [[
                'id' => 1, 'pageURL' => 'https://pixabay.com/photos/1/', 'user' => 'A',
                'largeImageURL' => 'https://pixabay.com/get/a_1280.jpg',
            ]]]),
            'pixabay.com/get/*' => Http::response('<html>not an image</html>', 200),
        ]);
        $product = Product::query()->where('name', 'Anti-Slip Yoga Mat 6 mm')->firstOrFail();
        $placeholder = $product->images()->value('path');

        app(DemoCatalogPhotos::class)->run();

        $this->assertSame($placeholder, $product->images()->value('path'));
        Storage::disk(config('catalog.image_disk'))->assertExists($placeholder);
    }

    public function test_a_refused_key_is_reported_without_showing_it(): void
    {
        Http::fake(['pixabay.com/api/*' => Http::response('[ERROR 400] "key" is wrong or missing.', 400)]);

        $this->artisan('catalog:demo-photos')
            ->expectsOutputToContain('refused the API key')
            ->doesntExpectOutputToContain('test-key')
            ->assertExitCode(1);
    }

    public function test_a_connection_failure_does_not_print_the_request_address(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException(
            'cURL error 6: Could not resolve host for https://pixabay.com/api/?key=test-key&q=yoga'
        ));

        $this->artisan('catalog:demo-photos')
            ->expectsOutputToContain('could not reach Pixabay')
            ->doesntExpectOutputToContain('test-key')
            ->assertExitCode(1);
    }

    public function test_the_command_needs_an_api_key(): void
    {
        config(['services.pixabay.key' => null]);
        Http::fake();

        $this->artisan('catalog:demo-photos')
            ->expectsOutputToContain('PIXABAY_API_KEY')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        Http::fake();

        $this->artisan('catalog:demo-photos')
            ->expectsOutputToContain('development only')
            ->assertExitCode(1);

        Http::assertNothingSent();
    }
}
